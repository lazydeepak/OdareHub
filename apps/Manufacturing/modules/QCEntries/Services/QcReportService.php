<?php
declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

/**
 * QCEntries operational report data (OH-MFG-QC-REPORT-01).
 *
 * Owns organization admission inputs for filtering, exact-linked
 * inspection selection, quality-state interpretation (via the one
 * QcTraceabilityService SQL expression), exact-decimal quantity
 * aggregation, bounded preview, and the CSV export dataset. Views render
 * prepared evidence only; no SQL lives in templates. Query failures
 * propagate to the caller: unavailable evidence is never presented as
 * an empty or zero report.
 *
 * Dataset scope is exact-linked inspection evidence only: persisted
 * QCEntry -> ProductionEntry -> ProductionPlan chain with organization,
 * Product, and plan parity. Legacy/contextual inspections are excluded
 * here and remain available through their existing operational paths.
 * Quantities are inspection-event quantities: repeated inspections of
 * the same output are legitimate rows, so sums may recount physical
 * output and must never be presented as unique or dispatchable totals.
 */
final class QcReportService
{
    public const PREVIEW_LIMIT = 25;
    public const MAX_EXPORT_ROWS = 5000;
    private const MAX_PERIOD_DAYS = 366;

    /**
     * Normalize report filters. The principal period is the inspection
     * recording date (qc_entries.created_at), inclusive on both ends,
     * defaulting to the most recent fourteen days including today.
     *
     * @param array<string,mixed> $input
     * @return array{from_date:string,to_date:string,qc_type:string,quality_state:string,product_id:int,production_entry_id:int}
     * @throws \InvalidArgumentException with message 'invalid_filters'
     */
    public static function normalizeFilters(array $input, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $toDate = self::filterDate($input['to_date'] ?? null, $today);
        $fromDate = self::filterDate($input['from_date'] ?? null, null);
        if ($fromDate === null) {
            $fromDate = date('Y-m-d', strtotime($toDate . ' -13 days'));
        }
        if ($fromDate > $toDate) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        $spanDays = (int)((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1;
        if ($spanDays > self::MAX_PERIOD_DAYS) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        $qcTypeRaw = $input['qc_type'] ?? '';
        if ($qcTypeRaw !== null && !is_scalar($qcTypeRaw)) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        $qcType = trim((string)($qcTypeRaw ?? ''));
        if (mb_strlen($qcType) > 60) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        $qualityStateRaw = $input['quality_state'] ?? '';
        if ($qualityStateRaw !== null && !is_scalar($qualityStateRaw)) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        $qualityState = strtolower(trim((string)($qualityStateRaw ?? '')));
        if (!in_array($qualityState, ['', 'approved', 'not_final'], true)) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        try {
            $productId = QcTraceabilityService::optionalPositiveId($input['product_id'] ?? null);
            $productionEntryId = QcTraceabilityService::optionalPositiveId($input['production_entry_id'] ?? null);
        } catch (\Throwable) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'qc_type' => $qcType,
            'quality_state' => $qualityState,
            'product_id' => $productId,
            'production_entry_id' => $productionEntryId,
        ];
    }

    private static function filterDate(mixed $value, ?string $default): ?string
    {
        if ($value === null || $value === '') {
            return $default;
        }
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        if (!checkdate($month, $day, $year)) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        return $value;
    }

    /**
     * Exact admitted dataset for one bounded inspection-recording period.
     * Fetches limit+1 rows internally when $limit > 0 so callers can
     * disclose truncation honestly.
     *
     * @param array{from_date:string,to_date:string,qc_type:string,quality_state:string,product_id:int,production_entry_id:int} $filters
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function dataset(OrganizationMembershipContext $context, array $filters, int $limit): array
    {
        $conditions = [
            'q.production_entry_id IS NOT NULL',
            'pe.organization_id = ?',
            'pp.organization_id = pe.organization_id',
            'q.product_id = pe.product_id',
            'pp.product_id = pe.product_id',
            'q.production_plan_id = pe.production_plan_id',
            'q.created_at >= ?',
            'q.created_at < DATE_ADD(?, INTERVAL 1 DAY)',
        ];
        $params = [
            $context->organizationId(),
            $filters['from_date'] . ' 00:00:00',
            $filters['to_date'],
        ];
        if (($filters['qc_type'] ?? '') !== '') {
            $conditions[] = 'q.qc_type = ?';
            $params[] = $filters['qc_type'];
        }
        if (($filters['quality_state'] ?? '') !== '') {
            $conditions[] = '(' . QcTraceabilityService::qualityStateCaseSql() . ') = ?';
            $params[] = $filters['quality_state'];
        }
        if ((int)($filters['product_id'] ?? 0) > 0) {
            $conditions[] = 'q.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }
        if ((int)($filters['production_entry_id'] ?? 0) > 0) {
            $conditions[] = 'q.production_entry_id = ?';
            $params[] = (int)$filters['production_entry_id'];
        }

        $fetchLimit = $limit + 1;
        $rows = DB::fetchAll(
            'SELECT q.id AS qc_entry_id, q.production_entry_id, q.production_plan_id,
                    q.product_id, p.parts_number, p.parts_name,
                    q.qc_type, q.created_at AS inspection_at, pe.production_date,
                    q.checked_qty, q.pass_qty, q.fail_qty,
                    q.status AS qc_status, q.workflow_state, q.approval_status,
                    ' . QcTraceabilityService::qualityStateCaseSql() . ' AS quality_state,
                    ' . QcTraceabilityService::attributionCaseSql() . ' AS historical_ipm_state
             FROM qc_entries q
             INNER JOIN production_entries pe ON pe.id = q.production_entry_id
             INNER JOIN production_plans pp ON pp.id = pe.production_plan_id
             INNER JOIN products p ON p.id = q.product_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY q.created_at DESC, q.id DESC
             LIMIT ' . $fetchLimit,
            $params
        ) ?: [];

        $truncated = count($rows) > $limit;
        if ($truncated) {
            $rows = array_slice($rows, 0, $limit);
        }
        foreach ($rows as &$row) {
            $row['unclassified_qty'] = self::unclassifiedQtyText($row);
        }
        unset($row);

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    /**
     * Bounded recent preview for the report page.
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array<int,array<string,mixed>>
     */
    public static function preview(OrganizationMembershipContext $context, array $filters): array
    {
        return self::dataset($context, $filters, self::PREVIEW_LIMIT)['rows'];
    }

    /**
     * Summary over the complete admitted set for the selected period
     * (bounded by MAX_EXPORT_ROWS with truncation disclosed by caller
     * via summaryTruncated()).
     *
     * @param array<string,mixed> $filters Normalized filters.
     */
    public static function summary(OrganizationMembershipContext $context, array $filters): array
    {
        return self::summarizeRows(self::dataset($context, $filters, self::MAX_EXPORT_ROWS)['rows']);
    }

    /**
     * Complete admitted export dataset (bounded, truncation disclosed).
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function exportDataset(OrganizationMembershipContext $context, array $filters): array
    {
        return self::dataset($context, $filters, self::MAX_EXPORT_ROWS);
    }

    /**
     * Exact-decimal summary over prepared rows. Quantities that cannot
     * be parsed exactly are excluded from sums and counted as incomplete
     * evidence rows — never silently treated as zero. Unclassified
     * quantity (checked − pass − fail) is summed only for rows whose
     * stored quantities are mutually consistent; contradictory rows are
     * counted separately. Sums are inspection-event quantities and may
     * recount the same physical output across repeated inspections.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>
     */
    public static function summarizeRows(array $rows): array
    {
        $checkedCents = 0;
        $passCents = 0;
        $failCents = 0;
        $unclassifiedCents = 0;
        $approvedCheckedCents = 0;
        $approvedPassCents = 0;
        $approvedFailCents = 0;
        $approvedCount = 0;
        $notFinalCount = 0;
        $incompleteRows = 0;
        $contradictoryRows = 0;
        $byType = [];
        $byQualityState = ['approved' => 0, 'not_final' => 0];

        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $qualityState = (string)($row['quality_state'] ?? '');
            if ($qualityState === 'approved') {
                $approvedCount++;
                $byQualityState['approved']++;
            } else {
                $notFinalCount++;
                $byQualityState['not_final']++;
            }
            $type = trim((string)($row['qc_type'] ?? ''));
            $typeKey = $type !== '' ? $type : '(none)';
            $byType[$typeKey] = ($byType[$typeKey] ?? 0) + 1;

            $checked = self::decimalCents($row['checked_qty'] ?? null);
            $pass = self::decimalCents($row['pass_qty'] ?? null);
            $fail = self::decimalCents($row['fail_qty'] ?? null);
            if ($checked === null || $pass === null || $fail === null) {
                $incompleteRows++;
                if ($checked !== null) {
                    $checkedCents += $checked;
                }
                if ($pass !== null) {
                    $passCents += $pass;
                }
                if ($fail !== null) {
                    $failCents += $fail;
                }
                if ($qualityState === 'approved') {
                    if ($checked !== null) {
                        $approvedCheckedCents += $checked;
                    }
                    if ($pass !== null) {
                        $approvedPassCents += $pass;
                    }
                    if ($fail !== null) {
                        $approvedFailCents += $fail;
                    }
                }
                continue;
            }
            $checkedCents += $checked;
            $passCents += $pass;
            $failCents += $fail;
            if ($qualityState === 'approved') {
                $approvedCheckedCents += $checked;
                $approvedPassCents += $pass;
                $approvedFailCents += $fail;
            }
            $unclassified = $checked - $pass - $fail;
            if ($unclassified < 0) {
                $contradictoryRows++;
            } else {
                $unclassifiedCents += $unclassified;
            }
        }
        ksort($byType);

        return [
            'total_records' => count($rows),
            'approved_records' => $approvedCount,
            'not_final_records' => $notFinalCount,
            'checked_qty' => self::centsToText($checkedCents),
            'passed_qty' => self::centsToText($passCents),
            'failed_qty' => self::centsToText($failCents),
            'unclassified_qty' => self::centsToText($unclassifiedCents),
            'approved_checked_qty' => self::centsToText($approvedCheckedCents),
            'approved_passed_qty' => self::centsToText($approvedPassCents),
            'approved_failed_qty' => self::centsToText($approvedFailCents),
            'recorded_pass_share_percent' => $checkedCents > 0
                ? round($passCents / $checkedCents * 100.0, 1)
                : null,
            'incomplete_quantity_rows' => $incompleteRows,
            'contradictory_quantity_rows' => $contradictoryRows,
            'by_type' => $byType,
            'by_quality_state' => $byQualityState,
        ];
    }

    /**
     * Checked − pass − fail as canonical decimal text, or null when the
     * stored quantities are missing or mutually contradictory.
     *
     * @param array<string,mixed> $row
     */
    public static function unclassifiedQtyText(array $row): ?string
    {
        $checked = self::decimalCents($row['checked_qty'] ?? null);
        $pass = self::decimalCents($row['pass_qty'] ?? null);
        $fail = self::decimalCents($row['fail_qty'] ?? null);
        if ($checked === null || $pass === null || $fail === null) {
            return null;
        }
        $unclassified = $checked - $pass - $fail;

        return $unclassified >= 0 ? self::centsToText($unclassified) : null;
    }

    /**
     * Strict DECIMAL(14,2)-style text to integer hundredths without
     * float round-tripping. Returns null for missing/malformed values.
     */
    public static function decimalCents(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value * 100;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                return null;
            }
            $value = number_format($value, 2, '.', '');
        }
        if (!is_string($value)) {
            return null;
        }
        $text = trim($value);
        if ($text === '' || preg_match('/^-?\d+(\.\d{1,2})?$/D', $text) !== 1) {
            return null;
        }
        $negative = str_starts_with($text, '-');
        $unsigned = $negative ? substr($text, 1) : $text;
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        if (strlen($whole) > 15) {
            return null;
        }
        $cents = (int)$whole * 100 + (int)str_pad($fraction, 2, '0');

        return $negative ? -$cents : $cents;
    }

    public static function centsToText(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign . intdiv($absolute, 100) . '.' . str_pad((string)($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @return list<string>
     */
    public static function csvHeaders(): array
    {
        return [
            'organization_id',
            'qc_entry_id',
            'production_entry_id',
            'production_plan_id',
            'product_id',
            'parts_number',
            'parts_name',
            'qc_type',
            'inspection_at',
            'production_date',
            'checked_qty',
            'passed_qty',
            'failed_qty',
            'unclassified_qty',
            'entity_status',
            'workflow_state',
            'approval_status',
            'quality_state',
            'historical_attribution_state',
        ];
    }

    /**
     * One spreadsheet-safe CSV row for an admitted inspection.
     *
     * @return list<int|string>
     */
    public static function csvRow(array $row, int $organizationId): array
    {
        return [
            $organizationId,
            (int)($row['qc_entry_id'] ?? 0),
            (int)($row['production_entry_id'] ?? 0),
            (int)($row['production_plan_id'] ?? 0),
            (int)($row['product_id'] ?? 0),
            self::csvSafeText($row['parts_number'] ?? ''),
            self::csvSafeText($row['parts_name'] ?? ''),
            self::csvSafeText($row['qc_type'] ?? ''),
            self::csvSafeText($row['inspection_at'] ?? ''),
            self::csvSafeText($row['production_date'] ?? ''),
            self::csvNumericText($row['checked_qty'] ?? null),
            self::csvNumericText($row['pass_qty'] ?? null),
            self::csvNumericText($row['fail_qty'] ?? null),
            self::csvNumericText($row['unclassified_qty'] ?? null),
            self::csvSafeText($row['qc_status'] ?? ''),
            self::csvSafeText($row['workflow_state'] ?? ''),
            self::csvSafeText($row['approval_status'] ?? ''),
            self::csvSafeText($row['quality_state'] ?? ''),
            self::csvSafeText($row['historical_ipm_state'] ?? ''),
        ];
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text
     * (same contract as the established operational reports).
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
        $cents = self::decimalCents($value);
        if ($cents !== null) {
            return self::centsToText($cents);
        }

        return is_scalar($value) && (string)$value !== '' ? self::csvSafeText($value) : '';
    }
}
