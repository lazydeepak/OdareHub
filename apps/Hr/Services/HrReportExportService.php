<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

use App\Core\DB;

/**
 * HR-owned report CSV export (Pass 229; replaces the SBAIO
 * ModuleReportRegistryService streaming for the four migrated HR
 * modules). Read-only and bounded; the same formula-injection-safe
 * cell serialization the SBAIO registry applied. Physical table
 * names remain sbaio_* until a separate rename decision.
 */
final class HrReportExportService
{
    private const MAX_ROWS = 5000;

    /**
     * @var array<string,array{table:string,filename_prefix:string,columns:list<string>}>
     */
    private const SOURCES = [
        'staff' => [
            'table' => 'sbaio_staff',
            'filename_prefix' => 'hr-staff',
            'columns' => ['id', 'legacy_sn', 'employee_code', 'full_name', 'name_ref', 'email', 'role_label', 'staff_type', 'salary_type', 'salary_rate', 'helper_classification', 'nationality', 'gender', 'date_of_birth', 'employment_status', 'department_name', 'branch_name', 'hire_date', 'join_date', 'exit_date', 'legacy_job_details', 'residence_card_front', 'residence_card_back', 'status', 'created_at', 'updated_at'],
        ],
        'attendance' => [
            'table' => 'sbaio_attendance_daily',
            'filename_prefix' => 'hr-attendance',
            'columns' => ['id', 'staff_id', 'attendance_date', 'work_start_at', 'work_end_at', 'break_start_at', 'break_end_at', 'day_marker', 'source_label', 'is_manual_correction', 'correction_note', 'created_at', 'updated_at'],
        ],
        'leave' => [
            'table' => 'sbaio_leave_requests',
            'filename_prefix' => 'hr-leave',
            'columns' => ['id', 'staff_id', 'legacy_name_ref', 'leave_code', 'leave_type', 'start_date', 'end_date', 'partial_day_unit', 'leave_status', 'notes', 'approved_by', 'approved_at', 'created_at', 'updated_at'],
        ],
        'schedules' => [
            'table' => 'sbaio_schedule_assignments',
            'filename_prefix' => 'hr-schedules',
            'columns' => ['id', 'staff_id', 'legacy_name_ref', 'schedule_date', 'template_id', 'expected_start_time', 'expected_end_time', 'break_start_time', 'break_end_time', 'expected_break_minutes', 'day_of_week', 'range_start_date', 'range_end_date', 'job_label', 'scheduled_minutes', 'assignment_status', 'organization_id', 'machine_id', 'assignment_role', 'created_at', 'updated_at'],
        ],
    ];

    /**
     * Stream one HR module's CSV export (bounded read of MAX_ROWS + 1 probe row).
     *
     * Unknown module keys and read failures return false with no output.
     * Callers must already have enforced export permission (exports are
     * salary-bearing); this service performs no authorization itself.
     */
    public static function streamCsv(string $moduleKey): bool
    {
        $source = self::SOURCES[strtolower(trim($moduleKey))] ?? null;
        if ($source === null) {
            return false;
        }
        try {
            $rows = DB::fetchAll(
                'SELECT ' . implode(', ', $source['columns']) . ' FROM ' . $source['table'] . ' ORDER BY id DESC LIMIT ' . (self::MAX_ROWS + 1)
            ) ?: [];
        } catch (\Throwable) {
            return false;
        }
        $truncated = count($rows) > self::MAX_ROWS;
        if ($truncated) {
            $rows = array_slice($rows, 0, self::MAX_ROWS);
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $source['filename_prefix'] . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            return false;
        }
        fputcsv($out, $source['columns']);
        foreach ($rows as $row) {
            $cells = [];
            foreach ($source['columns'] as $column) {
                $cells[] = self::serializeCell(is_array($row) ? ($row[$column] ?? null) : null);
            }
            fputcsv($out, $cells);
        }
        fclose($out);
        return true;
    }

    /**
     * Serialize one CSV cell with spreadsheet formula-injection neutralization.
     *
     * Null -> '', bools -> 1/0, numbers/numeric strings pass through, text
     * starting with = + @ - tab or CR is apostrophe-prefixed, and
     * non-scalars JSON-encode instead of leaking raw structures.
     */
    private static function serializeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }
        if (is_scalar($value)) {
            $cell = (string)$value;
            if (is_numeric($cell)) {
                return $cell;
            }
            if (preg_match('/^[=+@\-\t\r]/', $cell) === 1) {
                return "'" . $cell;
            }
            return $cell;
        }
        return (string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
