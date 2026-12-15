<?php
declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\DB;

/**
 * ProductionPlans two-week schedule report data (OH-MFG-PLAN-REPORT-01).
 *
 * The single authoritative definition shared by the screen report, the
 * HTML print page, the PDF and the CSV export: persisted
 * production_plans.organization_id admission, window today through
 * today + 13 days inclusive (14 calendar dates — deliberately distinct
 * from ProductionQueue's today + 14), ALL plan statuses (no open-plan
 * filter), grouped by recorded machine in the established ordering.
 * Legacy NULL-owned plans are excluded by the organization predicate.
 * Explicit field selection only — no engineering snapshots or raw records.
 * LEFT JOINs preserve plan evidence when machine/Product reference rows
 * are missing (rendered honestly as empty references).
 *
 * Query failures propagate: unavailable evidence must never render as an
 * empty schedule.
 */
final class ProductionPlanScheduleReportService
{
    public const END_OFFSET_DAYS = 13;

    /**
     * @return array{0:string,1:string} exact inclusive start/end dates
     */
    public static function windowBounds(): array
    {
        $start = date('Y-m-d');

        return [$start, date('Y-m-d', strtotime('+' . self::END_OFFSET_DAYS . ' days'))];
    }

    /**
     * @return array{start_date:string,end_date:string,total_rows:int,groups:array<int,array<string,mixed>>}
     */
    public static function reportData(int $organizationId): array
    {
        [$startDate, $endDate] = self::windowBounds();

        $rows = DB::fetchAll(
            'SELECT pp.id, pp.plan_date, pp.sequence_no, pp.machine_id, pp.product_id,
                    pp.planned_qty, pp.status, pp.approval_status, pp.added_by,
                    pp.reference_doctype, pp.reference_name,
                    m.machine_no, m.machine_name, p.parts_name, p.parts_number
             FROM production_plans pp
             LEFT JOIN machines m ON m.id = pp.machine_id
             LEFT JOIN products p ON p.id = pp.product_id
             WHERE pp.organization_id = ?
               AND pp.plan_date >= ? AND pp.plan_date <= ?
             ORDER BY m.machine_no ASC, m.machine_name ASC, pp.plan_date ASC, pp.sequence_no ASC, pp.id ASC',
            [$organizationId, $startDate, $endDate]
        ) ?: [];

        $groups = [];
        foreach ($rows as $row) {
            $machineId = (int)($row['machine_id'] ?? 0);
            if (!isset($groups[$machineId])) {
                $machineNo = trim((string)($row['machine_no'] ?? ''));
                $machineName = trim((string)($row['machine_name'] ?? ''));
                $label = trim($machineNo . ' - ' . $machineName, ' -');

                $groups[$machineId] = [
                    'machine_id' => $machineId,
                    'machine_no' => $machineNo,
                    'machine_name' => $machineName,
                    // Empty when the machine reference is missing; views render
                    // the localized fallback instead of a fabricated label here.
                    'machine_label' => $label,
                    'rows' => [],
                ];
            }

            $groups[$machineId]['rows'][] = $row;
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_rows' => count($rows),
            'groups' => array_values($groups),
        ];
    }

    /**
     * Flatten grouped report data into the established schedule ordering
     * (machine groups in report order, rows in report order within group).
     *
     * @param array<int,array<string,mixed>> $groups
     * @return array<int,array<string,mixed>>
     */
    public static function flattenGroups(array $groups): array
    {
        $rows = [];
        foreach ($groups as $group) {
            foreach ((array)($group['rows'] ?? []) as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public static function csvHeaders(): array
    {
        return [
            'organization_id',
            'production_plan_id',
            'plan_date',
            'sequence_no',
            'machine_id',
            'machine_no',
            'machine_name',
            'parts_number',
            'parts_name',
            'planned_qty',
            'status',
            'approval_status',
            'added_by',
            'reference_doctype',
            'reference_name',
        ];
    }

    /**
     * One spreadsheet-safe CSV row for a scheduled plan.
     *
     * @return list<int|string>
     */
    public static function csvRow(array $plan, int $organizationId): array
    {
        return [
            $organizationId,
            (int)($plan['id'] ?? 0),
            (string)($plan['plan_date'] ?? ''),
            self::csvNumericText($plan['sequence_no'] ?? ''),
            self::csvNumericText($plan['machine_id'] ?? ''),
            self::csvSafeText($plan['machine_no'] ?? ''),
            self::csvSafeText($plan['machine_name'] ?? ''),
            self::csvSafeText($plan['parts_number'] ?? ''),
            self::csvSafeText($plan['parts_name'] ?? ''),
            self::csvNumericText($plan['planned_qty'] ?? ''),
            self::csvSafeText($plan['status'] ?? ''),
            self::csvSafeText($plan['approval_status'] ?? ''),
            self::csvSafeText($plan['added_by'] ?? ''),
            self::csvSafeText($plan['reference_doctype'] ?? ''),
            self::csvSafeText($plan['reference_name'] ?? ''),
        ];
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text.
     * Leading whitespace/control characters are ignored when detecting a
     * formula trigger (=, +, -, @); affected values are apostrophe-prefixed
     * so spreadsheets treat them as text. Numeric text is unchanged.
     */
    public static function csvSafeText(mixed $value): string
    {
        $text = (string)$value;
        if ($text === '' || is_numeric($text)) {
            return $text;
        }
        $stripped = ltrim($text, " \t\r\n\x0B\x00\x01\x02\x03\x04\x05\x06\x07\x08\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F");
        if ($stripped !== '' && str_contains('=+-@', $stripped[0])) {
            return "'" . $text;
        }

        return $text;
    }

    private static function csvNumericText(mixed $value): string
    {
        $text = (string)$value;

        return is_numeric($text) ? $text : self::csvSafeText($text);
    }
}
