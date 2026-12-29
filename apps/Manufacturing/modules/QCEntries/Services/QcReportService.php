<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use App\Core\Auth;
use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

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

    /**
     * Validate a report date filter as a strict calendar date.
     *
     * Null/empty use the caller's default; malformed or non-calendar
     * values throw `invalid_filters` instead of being coerced.
     */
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
     * Enumerate the authenticated user's eligible organizations through
     * the existing membership repository/resolver contract (same
     * mechanism as the established operational reports). Malformed and
     * unavailable evidence are distinguished from a legitimate empty
     * membership set; all fail closed at the admission boundary.
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleMembershipsForCurrentUser(): array
    {
        $user = Auth::user();
        $userId = self::strictPositiveId(is_array($user) ? ($user['id'] ?? null) : null);
        if ($userId === null) {
            return ['state' => 'malformed', 'ids' => []];
        }

        try {
            $evidence = (new OrganizationMembershipRepository())
                ->listEvidenceForUser($userId, new \DateTimeImmutable('now'));
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'ids' => []];
        }

        $resolved = \Apps\Platform\Services\OrganizationMembershipResolver::resolve(
            $userId,
            is_array($evidence) ? $evidence : [],
            null
        );
        $reasonCode = (string)($resolved['reason_code'] ?? '');
        $malformedReasons = [
            'malformed_evidence',
            'organization_evidence_malformed',
            'organization_evidence_contradictory',
            'duplicate_active_membership',
            'invalid_identity',
        ];
        if (in_array($reasonCode, $malformedReasons, true)) {
            return ['state' => 'malformed', 'ids' => []];
        }

        $ids = [];
        foreach ((array)($resolved['eligible_organization_ids'] ?? []) as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        sort($ids, SORT_NUMERIC);

        return ['state' => 'ok', 'ids' => $ids];
    }

    /**
     * Pure absent-selection decision: a single eligible organization is
     * auto-admitted (membership is still proven by the caller), multiple
     * eligible organizations require an explicit choice, none means
     * required, and malformed/unavailable enumeration fails closed.
     *
     * @param array<int,mixed> $ids
     * @return array{action:string,organization_id:int}
     */
    public static function absentSelectionDecision(string $enumerationState, array $ids): array
    {
        if ($enumerationState !== 'ok') {
            return ['action' => 'denied', 'organization_id' => 0];
        }
        $clean = [];
        foreach ($ids as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $clean[$id] = $id;
            }
        }
        $clean = array_values($clean);
        if ($clean === []) {
            return ['action' => 'required', 'organization_id' => 0];
        }
        if (count($clean) === 1) {
            return ['action' => 'auto', 'organization_id' => $clean[0]];
        }

        return ['action' => 'required', 'organization_id' => 0];
    }

    /**
     * Pure assignment-scope decision mirroring the QC leader workboard
     * contract: task types, when present, must include a QC task;
     * part_ids must be strictly valid (empty = unrestricted, sole -1 =
     * denied, mixed/malformed = unavailable). Returns null when the
     * scope evidence cannot establish read authority.
     *
     * @return array{part_ids:array<int,int>}|null
     */
    public static function assignmentScopeDecision(mixed $partIdsRaw, mixed $taskTypesRaw): ?array
    {
        $taskTypes = [];
        if ($taskTypesRaw !== null) {
            if (!is_array($taskTypesRaw)) {
                return null;
            }
            foreach ($taskTypesRaw as $taskType) {
                if (!is_scalar($taskType)) {
                    return null;
                }
                $taskTypes[] = strtolower(trim((string)$taskType));
            }
            $taskTypes = array_values(array_filter($taskTypes, static fn (string $v): bool => $v !== ''));
            if ($taskTypes !== [] && array_intersect(['qc', 'qc_check', 'quality'], $taskTypes) === []) {
                return null;
            }
        }

        if (!is_array($partIdsRaw)) {
            return null;
        }
        if (count($partIdsRaw) === 1) {
            $only = reset($partIdsRaw);
            if ($only === -1 || $only === '-1') {
                return null;
            }
        }
        $partIds = [];
        foreach ($partIdsRaw as $rawPartId) {
            if ($rawPartId === -1 || $rawPartId === '-1') {
                return null;
            }
            $partId = self::strictPositiveId($rawPartId);
            if ($partId === null) {
                return null;
            }
            $partIds[] = $partId;
        }

        return ['part_ids' => array_values(array_unique($partIds))];
    }

    /**
     * Resolve the current user's assignment scope through the existing
     * platform user-context contract. No operator mutation profile is
     * required for this administrative report; missing or malformed
     * scope evidence fails closed.
     *
     * @return array{part_ids:array<int,int>}|null
     */
    public static function assignmentScopeForUser(?array $user): ?array
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0
            || !function_exists('platform_user_context_contract')) {
            return null;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($context) || !array_key_exists('scope', $context) || !is_array($context['scope'])) {
            return null;
        }

        return self::assignmentScopeDecision(
            $context['scope']['part_ids'] ?? null,
            $context['scope']['task_types'] ?? null
        );
    }

    /**
     * Independent QC module access through the established platform
     * module-eligibility contract (no new permission key).
     */
    public static function qcModuleAccessible(?array $user): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0
            || !function_exists('platform_user_context_contract')
            || !function_exists('platform_user_access_policy_contract')) {
            return false;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $apps = array_map(
                static fn ($value): string => strtolower(trim((string)$value)),
                (array)($context['active_assigned_apps'] ?? $context['assigned_apps'] ?? [])
            );
            $policy = platform_user_access_policy_contract();

            return in_array('manufacturing', $apps, true)
                && $policy->isAppEnabled('manufacturing')
                && $policy->canAccessModule($user, 'qc');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Parse a required positive id, returning null for malformed values.
     *
     * Unlike QcTraceabilityService::optionalPositiveId, absence/malformed
     * here is classified by the caller (e.g. membership state) rather than
     * throwing.
     */
    private static function strictPositiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : (int)$id;
    }

    /**
     * Exact admitted dataset for one bounded inspection-recording period.
     * Fetches limit+1 rows internally when $limit > 0 so callers can
     * disclose truncation honestly.
     *
     * @param array{from_date:string,to_date:string,qc_type:string,quality_state:string,product_id:int,production_entry_id:int} $filters
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function dataset(OrganizationMembershipContext $context, array $filters, int $limit, array $allowedProductIds = []): array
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
        $allowedProductIds = array_values(array_unique(array_filter(array_map('intval', $allowedProductIds), static fn (int $id): bool => $id > 0)));
        if ($allowedProductIds !== []) {
            $conditions[] = 'q.product_id IN (' . implode(',', array_fill(0, count($allowedProductIds), '?')) . ')';
            array_push($params, ...$allowedProductIds);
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
    public static function preview(OrganizationMembershipContext $context, array $filters, array $allowedProductIds = []): array
    {
        return self::dataset($context, $filters, self::PREVIEW_LIMIT, $allowedProductIds)['rows'];
    }

    /**
     * Summary over the complete admitted set for the selected period
     * (bounded by MAX_EXPORT_ROWS with truncation disclosed by caller
     * via summaryTruncated()).
     *
     * @param array<string,mixed> $filters Normalized filters.
     */
    public static function summary(OrganizationMembershipContext $context, array $filters, array $allowedProductIds = []): array
    {
        return self::summarizeRows(self::dataset($context, $filters, self::MAX_EXPORT_ROWS, $allowedProductIds)['rows']);
    }

    /**
     * Complete admitted export dataset (bounded, truncation disclosed).
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function exportDataset(OrganizationMembershipContext $context, array $filters, array $allowedProductIds = []): array
    {
        return self::dataset($context, $filters, self::MAX_EXPORT_ROWS, $allowedProductIds);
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
        $checkedParseable = 0;
        $passParseable = 0;
        $failParseable = 0;
        $approvedCheckedParseable = 0;
        $approvedPassParseable = 0;
        $approvedFailParseable = 0;
        $consistentRows = 0;
        $consistentCheckedCents = 0;
        $consistentPassCents = 0;
        $totalsOverflow = false;
        $addCents = static function (int $sum, int $add) use (&$totalsOverflow): int {
            if ($add > 0 && $sum > PHP_INT_MAX - $add) {
                $totalsOverflow = true;

                return $sum;
            }

            return $sum + $add;
        };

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
                    $checkedParseable++;
                    $checkedCents = $addCents($checkedCents, $checked);
                }
                if ($pass !== null) {
                    $passParseable++;
                    $passCents = $addCents($passCents, $pass);
                }
                if ($fail !== null) {
                    $failParseable++;
                    $failCents = $addCents($failCents, $fail);
                }
                if ($qualityState === 'approved') {
                    if ($checked !== null) {
                        $approvedCheckedParseable++;
                        $approvedCheckedCents = $addCents($approvedCheckedCents, $checked);
                    }
                    if ($pass !== null) {
                        $approvedPassParseable++;
                        $approvedPassCents = $addCents($approvedPassCents, $pass);
                    }
                    if ($fail !== null) {
                        $approvedFailParseable++;
                        $approvedFailCents = $addCents($approvedFailCents, $fail);
                    }
                }
                continue;
            }
            $checkedParseable++;
            $passParseable++;
            $failParseable++;
            $checkedCents = $addCents($checkedCents, $checked);
            $passCents = $addCents($passCents, $pass);
            $failCents = $addCents($failCents, $fail);
            if ($qualityState === 'approved') {
                $approvedCheckedParseable++;
                $approvedPassParseable++;
                $approvedFailParseable++;
                $approvedCheckedCents = $addCents($approvedCheckedCents, $checked);
                $approvedPassCents = $addCents($approvedPassCents, $pass);
                $approvedFailCents = $addCents($approvedFailCents, $fail);
            }
            $unclassified = $checked - $pass - $fail;
            if ($unclassified < 0) {
                $contradictoryRows++;
            } else {
                $consistentRows++;
                $unclassifiedCents = $addCents($unclassifiedCents, $unclassified);
                $consistentCheckedCents = $addCents($consistentCheckedCents, $checked);
                $consistentPassCents = $addCents($consistentPassCents, $pass);
            }
        }
        ksort($byType);

        $quantityOrNull = static function (int $cents, int $parseable) use ($totalsOverflow): ?string {
            if ($totalsOverflow || $parseable === 0) {
                return null;
            }

            return self::centsToText($cents);
        };

        return [
            'total_records' => count($rows),
            'approved_records' => $approvedCount,
            'not_final_records' => $notFinalCount,
            'checked_qty' => $quantityOrNull($checkedCents, $checkedParseable),
            'passed_qty' => $quantityOrNull($passCents, $passParseable),
            'failed_qty' => $quantityOrNull($failCents, $failParseable),
            'unclassified_qty' => $totalsOverflow ? null : ($consistentRows > 0 ? self::centsToText($unclassifiedCents) : null),
            'approved_checked_qty' => $quantityOrNull($approvedCheckedCents, $approvedCheckedParseable),
            'approved_passed_qty' => $quantityOrNull($approvedPassCents, $approvedPassParseable),
            'approved_failed_qty' => $quantityOrNull($approvedFailCents, $approvedFailParseable),
            // Share is computed only over the complete, mutually
            // consistent population — never across mismatched evidence
            // populations — and is null when that population is empty.
            'recorded_pass_share_percent' => (!$totalsOverflow && $consistentCheckedCents > 0)
                ? round($consistentPassCents / $consistentCheckedCents * 100.0, 1)
                : null,
            'complete_consistent_rows' => $consistentRows,
            'totals_overflow' => $totalsOverflow,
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
        // Inspection quantities are non-negative DECIMAL(14,2) values:
        // negative, malformed, or nonrepresentable input is never a
        // valid quantity (null), and integer conversion is bounds-checked
        // before any multiplication.
        $maxCents = 99999999999999;
        if (is_int($value)) {
            if ($value < 0 || $value > intdiv($maxCents, 100)) {
                return null;
            }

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
        if ($text === '' || preg_match('/^\d+(\.\d{1,2})?$/D', $text) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        if (strlen(ltrim($whole, '0')) > 12) {
            return null;
        }
        $cents = (int)$whole * 100 + (int)str_pad($fraction, 2, '0');

        return $cents <= $maxCents ? $cents : null;
    }

    /** Format integer cents as a signed two-decimal string without float rounding. */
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

    /**
     * Render a quantity for CSV as canonical cents text when parseable.
     *
     * Unparseable scalars fall back to spreadsheet-safe text; non-scalars
     * and empty values render empty rather than leaking raw structures.
     */
    private static function csvNumericText(mixed $value): string
    {
        $cents = self::decimalCents($value);
        if ($cents !== null) {
            return self::centsToText($cents);
        }

        return is_scalar($value) && (string)$value !== '' ? self::csvSafeText($value) : '';
    }
}
