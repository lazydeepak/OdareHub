<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\DB;
use App\Core\EntityContext;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReferenceService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionDispositionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowPolicy.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowRegistry.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowTransitionEngine.php';

use Plugins\Products\Services\ProductOrganizationScope;

final class ProductionOperationService
{
    /**
     * Normalize an operator-supplied optional decimal duration without
     * coercing malformed input. Blank/absent means unrecorded (null).
     * Negative, non-numeric and array values are rejected.
     */
    private static function nullableOperatorDecimal(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value) || is_object($value) || is_bool($value)) {
            throw new \RuntimeException('operator_recording_invalid_duration');
        }
        if (!is_scalar($value)) {
            throw new \RuntimeException('operator_recording_invalid_duration');
        }
        $trimmed = trim((string)$value);
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $trimmed) !== 1) {
            throw new \RuntimeException('operator_recording_invalid_duration');
        }
        return $trimmed;
    }

    /**
     * Normalize an operator-supplied positive identifier without coercing
     * malformed input into another record ID.
     */
    public static function normalizeOperatorId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }

        $normalized = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        return $normalized === false ? null : (int)$normalized;
    }

    /**
     * Normalize the existing DECIMAL(14,2) Production quantity contract.
     * Numeric scientific notation remains compatible with the prior float
     * boundary, while partial, non-finite, negative, and overflowing values
     * fail closed before route authorization or mutation.
     */
    public static function normalizeOperatorQuantity(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        } elseif (!is_int($value) && !is_float($value)) {
            return null;
        }

        if (!is_numeric($value)) {
            return null;
        }
        $quantity = (float)$value;
        $maximum = 999999999999.99;
        if (!is_finite($quantity) || $quantity < 0 || $quantity > $maximum) {
            return null;
        }

        $normalized = round($quantity, 2);
        return is_finite($normalized) && $normalized <= $maximum ? $normalized : null;
    }

    /**
     * Organization-scoped mold and released-revision choices for the operator
     * plan intake. Read-only and bounded; a resolution failure yields no
     * choices because server-side admission remains authoritative.
     *
     * @param array<int,array<string,mixed>> $products
     * @return array{0:array<int,array<string,string>>,1:array<int,array<string,string>>}
     */
    private static function revisionSelectionOptions(array $products, ?array $user): array
    {
        $moldOptions = [];
        $revisionOptions = [];
        $contexts = [];
        $moldsByOrganization = [];
        $seenProducts = [];
        foreach ($products as $product) {
            $productId = (int)($product['id'] ?? 0);
            $organizationId = (int)($product['organization_id'] ?? 0);
            if ($productId <= 0 || $organizationId <= 0 || isset($seenProducts[$productId])) {
                continue;
            }
            $seenProducts[$productId] = true;
            if (!array_key_exists($organizationId, $contexts)) {
                try {
                    $resolved = ProductOrganizationScope::resolve($organizationId, static fn (): ?array => $user);
                    $resolvedContext = $resolved['context'] ?? null;
                    $contexts[$organizationId] = (($resolved['allowed'] ?? false) === true
                        && $resolvedContext instanceof \Apps\Platform\Services\OrganizationMembershipContext)
                        ? $resolvedContext
                        : null;
                } catch (\Throwable) {
                    $contexts[$organizationId] = null;
                }
            }
            $context = $contexts[$organizationId];
            if (!$context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
                continue;
            }
            if (!array_key_exists($organizationId, $moldsByOrganization)) {
                $moldsByOrganization[$organizationId] = [];
                try {
                    foreach (\Plugins\InjectionMolding\Services\MoldRevisionReadService::listMoldPage($context, '', 500, 0)['rows'] ?? [] as $moldRow) {
                        $moldProductId = (int)($moldRow['product_id'] ?? 0);
                        if ($moldProductId > 0) {
                            $moldsByOrganization[$organizationId][$moldProductId][] = $moldRow;
                        }
                    }
                } catch (\Throwable) {
                    $moldsByOrganization[$organizationId] = [];
                }
            }
            $productLabel = trim((string)($product['parts_name'] ?? ''))
                . ' (' . trim((string)($product['parts_number'] ?? '-')) . ')';
            foreach ($moldsByOrganization[$organizationId][$productId] ?? [] as $mold) {
                $moldId = (int)($mold['id'] ?? 0);
                if ($moldId <= 0) {
                    continue;
                }
                $moldLabel = trim((string)($mold['mold_code'] ?? ''))
                    . ' - ' . trim((string)($mold['mold_name'] ?? ''));
                $moldOptions[] = [
                    'mold_id' => (string)$moldId,
                    'id' => (string)$moldId,
                    'mold_code' => (string)($mold['mold_code'] ?? ''),
                    'mold_name' => (string)($mold['mold_name'] ?? ''),
                    'product_id' => (string)$productId,
                    'product_label' => $productLabel,
                    'mold_label' => $moldLabel,
                ];
                try {
                    $revisions = \Plugins\InjectionMolding\Services\MoldRevisionReadService::listForMold($moldId, $context, 100, 0, 'released')['rows'] ?? [];
                } catch (\Throwable) {
                    $revisions = [];
                }
                foreach ($revisions as $revisionRow) {
                    $revisionOptions[] = [
                        'revision_id' => (string)(int)($revisionRow['revision_id'] ?? 0),
                        'mold_id' => (string)$moldId,
                        'product_id' => (string)$productId,
                        'product_label' => $productLabel,
                        'mold_label' => $moldLabel,
                        'revision_no' => (string)(int)($revisionRow['revision_no'] ?? 0),
                        'released_at' => (string)($revisionRow['released_at'] ?? ''),
                    ];
                    if (count($revisionOptions) >= 500) {
                        return [$moldOptions, $revisionOptions];
                    }
                }
            }
        }

        return [$moldOptions, $revisionOptions];
    }

    /**
     * Manufacturing-owned Production operator projection. Scope and module
     * authority are resolved before any Production query is issued.
     *
     * @return array<string,mixed>
     */
    public static function operatorFocus(string $date, ?array $user, int $productionPlanId = 0, bool $planFilterInvalid = false, string $planStatusFilter = '', int $moldId = 0): array
    {
        $today = date('Y-m-d');
        // Optional queue status filter (Pass 57): canonicalized here so
        // every caller shares one allowlist; unknown values mean no filter.
        $planStatusFilter = strtolower(trim($planStatusFilter));
        if ($planStatusFilter === 'in progress') {
            $planStatusFilter = 'inprogress';
        }
        if (!in_array($planStatusFilter, ['draft', 'planned', 'inprogress'], true)) {
            $planStatusFilter = '';
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $today;
        $scope = self::operatorScope($user);
        $empty = [
            'authorized' => false,
            'can_mutate' => false,
            'summary' => ['low_coverage' => 0, 'shortage_parts' => 0, 'at_risk_today' => 0, 'overstock_parts' => 0, 'posted_good_today' => 0.0, 'scrap_rate_pct' => null, 'first_pass_yield_pct' => null, 'downtime_minutes_today' => 0.0, 'open_interventions' => 0, 'plans_in_progress' => 0],
            'coverage_rows' => [],
            'queue_rows' => [],
            'products' => [],
            'machines' => [],
            'production_plan_id' => $planFilterInvalid ? 0 : max(0, $productionPlanId),
            'plan_filter_invalid' => $planFilterInvalid,
            'plan_status_filter' => $planStatusFilter,
            'recorded_entries' => [],
            'recorded_status_summary' => [],
            'recorded_entries_state' => 'not_selected',
            'planning' => [],
        ];
        if ($scope === null || $scope['denied']) {
            return $empty;
        }

        try {
            [$productFilter, $productParams] = self::scopeFilter('d', 'product_id', $scope['part_ids']);

            // Membership admission comes from the authoritative Platform
            // membership evidence, independently of the limited selector list.
            $membershipOrganizationIds = [];
            try {
                $membershipUserId = (int)($user['id'] ?? 0);
                if ($membershipUserId > 0) {
                    $membershipEvidence = (new \Plugins\Organization\Services\OrganizationMembershipRepository())
                        ->listEvidenceForUser($membershipUserId, new \DateTimeImmutable('now'));
                    $membershipResolution = \Apps\Platform\Services\OrganizationMembershipResolver::resolve(
                        $membershipUserId,
                        $membershipEvidence,
                        null
                    );
                    foreach ((array)($membershipResolution['eligible_organization_ids'] ?? []) as $membershipOrganizationId) {
                        $candidate = (int)$membershipOrganizationId;
                        if ($candidate > 0) {
                            $membershipOrganizationIds[$candidate] = $candidate;
                        }
                    }
                    $membershipOrganizationIds = array_values($membershipOrganizationIds);
                }
            } catch (\Throwable) {
                $membershipOrganizationIds = [];
            }
            // Organization predicate for today-basis aggregates (Pass 85):
            // summary tiles and coverage rows are membership-filtered like
            // every other focus dataset; legacy NULL-owned orders keep the
            // established interim visibility.
            $orgPredicateSql = ' AND (p.organization_id IS NULL)';
            $orgPredicateParams = [];
            if ($membershipOrganizationIds !== []) {
                $orgPlaceholders = implode(',', array_fill(0, count($membershipOrganizationIds), '?'));
                $orgPredicateSql = " AND (p.organization_id IS NULL OR p.organization_id IN ({$orgPlaceholders}))";
                $orgPredicateParams = $membershipOrganizationIds;
            }
            [$planFilter, $planParams] = self::scopeFilter('pp', 'product_id', $scope['part_ids']);
            [$machineFilter, $machineParams] = self::scopeFilter('pp', 'machine_id', $scope['machine_ids']);

            $summaryRow = DB::fetchOne(
                "SELECT
                    SUM(CASE WHEN LOWER(COALESCE(coverage_status, '')) = 'low' THEN 1 ELSE 0 END) AS low_coverage,
                    SUM(CASE WHEN COALESCE(shortage_qty, 0) > 0 THEN 1 ELSE 0 END) AS shortage_parts,
                    SUM(CASE WHEN LOWER(COALESCE(coverage_status, '')) = 'low' OR COALESCE(shortage_qty, 0) > 0 THEN 1 ELSE 0 END) AS at_risk_today
                 FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ? AND {$productFilter}{$orgPredicateSql}",
                array_merge([$today], $productParams, $orgPredicateParams)
            ) ?: [];

            $overstockRow = DB::fetchOne(
                "SELECT COUNT(*) AS c FROM (
                    SELECT d.product_id FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id
                    WHERE d.order_date = ? AND {$productFilter}{$orgPredicateSql}
                    GROUP BY d.product_id
                    HAVING COALESCE(MAX(d.usable_stock_qty), 0) > COALESCE(SUM(d.qty), 0)
                 ) overstock_sub",
                array_merge([$today], $productParams, $orgPredicateParams)
            ) ?: [];

            // Plant performance aggregates (Pass 223): same assignment +
            // membership admission as the summary tiles above. Each query
            // is independently failure-tolerant (null rates stay null).
            $plantPerformance = [
                'posted_good_today' => 0.0,
                'scrap_rate_pct' => null,
                'first_pass_yield_pct' => null,
                'downtime_minutes_today' => 0.0,
                'downtime_by_reason' => [],
                'open_interventions' => 0,
                'plans_in_progress' => 0,
            ];
            try {
                [$entryFilter, $entryParams] = self::scopeFilter('pe', 'product_id', $scope['part_ids']);
                $entryOrgSql = ' AND (p.organization_id IS NULL)';
                $entryOrgParams = [];
                if ($membershipOrganizationIds !== []) {
                    $entryOrgSql = ' AND (p.organization_id IS NULL OR p.organization_id IN ('
                        . implode(',', array_fill(0, count($membershipOrganizationIds), '?')) . '))';
                    $entryOrgParams = $membershipOrganizationIds;
                }
                $productionRow = DB::fetchOne(
                    "SELECT COALESCE(SUM(pe.good_qty), 0) AS posted_good,
                            COALESCE(SUM(pe.produced_qty), 0) AS produced,
                            COALESCE(SUM(pe.rejected_qty), 0) AS rejected,
                            COALESCE(SUM(COALESCE(pe.setup_minutes, 0) + COALESCE(pe.changeover_minutes, 0) + COALESCE(pe.downtime_minutes, 0)), 0) AS loss_minutes
                     FROM production_entries pe
                     LEFT JOIN products p ON p.id = pe.product_id
                     WHERE pe.production_date = ? AND pe.status = 'Posted' AND {$entryFilter}{$entryOrgSql}",
                    array_merge([$today], $entryParams, $entryOrgParams)
                ) ?: [];
                $producedToday = (float)($productionRow['produced'] ?? 0);
                $plantPerformance['posted_good_today'] = round((float)($productionRow['posted_good'] ?? 0), 2);
                $plantPerformance['scrap_rate_pct'] = $producedToday > 0
                    ? round(((float)($productionRow['rejected'] ?? 0) / $producedToday) * 100, 2)
                    : null;
                $plantPerformance['entry_loss_minutes'] = round((float)($productionRow['loss_minutes'] ?? 0), 2);
            } catch (\Throwable) {
                $plantPerformance['entry_loss_minutes'] = 0.0;
            }
            try {
                [$qcFilter, $qcParams] = self::scopeFilter('q', 'product_id', $scope['part_ids']);
                $qcOrgSql = ' AND (p.organization_id IS NULL)';
                $qcOrgParams = [];
                if ($membershipOrganizationIds !== []) {
                    $qcOrgSql = ' AND (p.organization_id IS NULL OR p.organization_id IN ('
                        . implode(',', array_fill(0, count($membershipOrganizationIds), '?')) . '))';
                    $qcOrgParams = $membershipOrganizationIds;
                }
                $qualityRow = DB::fetchOne(
                    "SELECT COALESCE(SUM(q.pass_qty), 0) AS passed, COALESCE(SUM(q.fail_qty), 0) AS failed
                     FROM qc_entries q
                     LEFT JOIN products p ON p.id = q.product_id
                     WHERE DATE(q.created_at) = ? AND {$qcFilter}{$qcOrgSql}",
                    array_merge([$today], $qcParams, $qcOrgParams)
                ) ?: [];
                $decided = (float)($qualityRow['passed'] ?? 0) + (float)($qualityRow['failed'] ?? 0);
                $plantPerformance['first_pass_yield_pct'] = $decided > 0
                    ? round(((float)($qualityRow['passed'] ?? 0) / $decided) * 100, 2)
                    : null;
            } catch (\Throwable) {
                $plantPerformance['first_pass_yield_pct'] = null;
            }
            try {
                if ($membershipOrganizationIds !== []) {
                    $interventionOrgPlaceholders = implode(',', array_fill(0, count($membershipOrganizationIds), '?'));
                    $downtimeRows = DB::fetchAll(
                        "SELECT reason_code AS reason, COALESCE(SUM(TIMESTAMPDIFF(MINUTE, opened_at, closed_at)), 0) AS minutes
                         FROM machine_interventions
                         WHERE intervention_state = 'closed' AND DATE(closed_at) = ?
                           AND organization_id IN ({$interventionOrgPlaceholders})
                         GROUP BY reason_code",
                        array_merge([$today], $membershipOrganizationIds)
                    ) ?: [];
                    $downtimeByReason = [];
                    $downtimeTotal = 0.0;
                    foreach ($downtimeRows as $downtimeRow) {
                        if (is_array($downtimeRow)) {
                            $minutes = round((float)($downtimeRow['minutes'] ?? 0), 2);
                            $downtimeByReason[(string)($downtimeRow['reason'] ?? 'other')] = $minutes;
                            $downtimeTotal += $minutes;
                        }
                    }
                    $plantPerformance['downtime_by_reason'] = $downtimeByReason;
                    $plantPerformance['downtime_minutes_today'] = round($downtimeTotal + (float)$plantPerformance['entry_loss_minutes'], 2);
                    $openRow = DB::fetchOne(
                        "SELECT COUNT(*) AS c FROM machine_interventions
                         WHERE intervention_state = 'open' AND organization_id IN ({$interventionOrgPlaceholders})",
                        $membershipOrganizationIds
                    ) ?: [];
                    $plantPerformance['open_interventions'] = (int)($openRow['c'] ?? 0);
                }
            } catch (\Throwable) {
                $plantPerformance['downtime_minutes_today'] = round((float)$plantPerformance['entry_loss_minutes'], 2);
            }
            $coverageRows = DB::fetchAll(
                "SELECT d.product_id AS part_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                        COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                        MIN(COALESCE(d.coverage_pct, 100)) AS coverage_pct,
                        SUM(COALESCE(d.shortage_qty, 0)) AS shortage_qty
                 FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ? AND {$productFilter}
                   AND (LOWER(COALESCE(d.coverage_status, '')) = 'low' OR COALESCE(d.shortage_qty, 0) > 0){$orgPredicateSql}
                 GROUP BY d.product_id, part_name, part_number
                 ORDER BY shortage_qty DESC, coverage_pct ASC, part_name ASC LIMIT 8",
                array_merge([$today], $productParams, $orgPredicateParams)
            );


            [$productWhere, $productListParams] = self::scopeFilter('', 'id', $scope['part_ids']);
            [$machineWhere, $machineListParams] = self::scopeFilter('', 'id', $scope['machine_ids']);
            $products = DB::fetchAll(
                "SELECT id, parts_name, parts_number, organization_id
                 FROM products
                 WHERE {$productWhere} AND is_active = 1 AND organization_id IS NOT NULL
                 ORDER BY parts_name ASC, id ASC LIMIT 200",
                $productListParams
            );
            $products = array_values(array_filter(
                $products,
                static fn (array $row): bool => in_array((int)($row['organization_id'] ?? 0), $membershipOrganizationIds, true)
            ));
            $machines = DB::fetchAll(
                "SELECT id, machine_no, machine_name, organization_id
                 FROM machines
                 WHERE is_active = 1 AND {$machineWhere}
                 ORDER BY machine_no ASC, machine_name ASC, id ASC",
                $machineListParams
            );
            $machines = array_values(array_filter(
                $machines,
                static fn (array $row): bool => in_array((int)($row['organization_id'] ?? 0), $membershipOrganizationIds, true)
            ));
            [$moldOptions, $revisionOptions] = self::revisionSelectionOptions($products, $user);
            $moldsByProduct = [];
            foreach ($moldOptions as $moldOption) {
                $moldsByProduct[(int)($moldOption['product_id'] ?? 0)][] = $moldOption;
            }
            $revisionsByProduct = [];
            foreach ($revisionOptions as $revisionOption) {
                $revisionsByProduct[(int)($revisionOption['product_id'] ?? 0)][] = $revisionOption;
            }
            foreach ($products as &$productRow) {
                $productRow['mold_options'] = $moldsByProduct[(int)($productRow['id'] ?? 0)] ?? [];
                $productRow['revision_options'] = $revisionsByProduct[(int)($productRow['id'] ?? 0)] ?? [];
            }
            unset($productRow);

            $organizationFilter = 'pp.organization_id IS NULL';
            $organizationParams = [];
            if ($membershipOrganizationIds !== []) {
                $organizationFilter = '(pp.organization_id IS NULL OR pp.organization_id IN ('
                    . implode(',', array_fill(0, count($membershipOrganizationIds), '?')) . '))';
                $organizationParams = $membershipOrganizationIds;
            }

            // OH-MFG-OPERATOR-EXECUTION-01: exact-plan filter. A malformed
            // explicit filter fails closed (empty queue); a valid filter is
            // applied inside the assignment scope filters below, so a plan
            // outside the operator's machine/Product assignment never lists.
            try {
                [$planFilter2, $planParams2] = self::scopeFilter('pp', 'product_id', $scope['part_ids']);
                $inProgressRow = DB::fetchOne(
                    "SELECT COUNT(*) AS c FROM production_plans pp
                     WHERE LOWER(COALESCE(pp.status, '')) IN ('inprogress', 'in progress') AND {$planFilter2} AND {$organizationFilter}",
                    array_merge($planParams2, $organizationParams)
                ) ?: [];
                $plantPerformance['plans_in_progress'] = (int)($inProgressRow['c'] ?? 0);
            } catch (\Throwable) {
                $plantPerformance['plans_in_progress'] = 0;
            }

            $queueRows = [];
            $queueStatusSql = '';
            $queueStatusParams = [];
            if ($planStatusFilter !== '' && $productionPlanId <= 0) {
                $statusValues = $planStatusFilter === 'inprogress' ? ['inprogress', 'in progress'] : [$planStatusFilter];
                $queueStatusSql = ' AND LOWER(pp.status) IN (' . implode(',', array_fill(0, count($statusValues), '?')) . ')';
                $queueStatusParams = $statusValues;
            }
            if (!$planFilterInvalid) {
                $queueSelect = "SELECT pp.id, pp.plan_date, pp.planned_qty, pp.status, pp.approval_status, pp.locked_at, pp.organization_id, pp.product_id,
                        pp.machine_id, pp.mold_id, pp.mold_revision_id, pp.mold_revision_no, pp.notes,
                        pp.ipm_contract_version, pp.ipm_engineering_snapshot,
                        pp.ipm_assumptions_snapshot, pp.ipm_calculation_snapshot,
                            COALESCE(pp.coverage_pct, 0) AS coverage_pct,
                            COALESCE(pp.shortage_qty, 0) AS shortage_qty,
                            COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', pp.product_id)) AS part_name,
                            COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                            COALESCE(NULLIF(TRIM(m.machine_name), ''), COALESCE(NULLIF(TRIM(m.machine_no), ''), '-')) AS machine_label,
                            COALESCE(pe_agg.posted_good_qty, 0) AS posted_good_qty
                     FROM production_plans pp
                     LEFT JOIN products p ON p.id = pp.product_id
                     LEFT JOIN machines m ON m.id = pp.machine_id
                     LEFT JOIN (
                        SELECT production_plan_id,
                               COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) = 'posted' THEN good_qty END), 0) AS posted_good_qty
                        FROM production_entries
                        GROUP BY production_plan_id
                     ) pe_agg ON pe_agg.production_plan_id = pp.id
                     WHERE 1=1 AND {$planFilter} AND {$machineFilter} AND {$organizationFilter}{$queueStatusSql}";
                if ($productionPlanId > 0) {
                    // Exact-plan context: unchanged single-record reachability.
                    $queueRows = DB::fetchAll(
                        $queueSelect . " AND pp.id = ? ORDER BY pp.plan_date ASC, pp.id DESC LIMIT 30",
                        array_merge($planParams, $machineParams, $organizationParams, [$productionPlanId])
                    );
                } else {
                    // Planning queue visibility with bounded partitions so a
                    // large Draft/overdue backlog cannot starve upcoming work
                    // (single LIMIT 30 over ascending dates had that failure
                    // mode). Disjoint branches: Drafts (any date), past-due
                    // Planned/InProgress, upcoming non-terminal/non-Draft.
                    // Terminal records stay out; exact-plan context above
                    // remains reachable by id. Per-branch LIMIT 20 reuses the
                    // established bounded-render pattern (max 60 rows).
                    $queueBranches = [
                        ["LOWER(pp.status) = 'draft'", 	[]],
                        ["pp.plan_date < ? AND LOWER(pp.status) IN ('planned', 'inprogress')", [$today]],
                        ["pp.plan_date >= ? AND LOWER(COALESCE(pp.status, '')) NOT IN ('draft', 'completed', 'cancelled', 'canceled')", [$today]],
                    ];
                    $queueSqlParts = [];
                    $queueParams = [];
                    foreach ($queueBranches as [$branchCondition, $branchParams]) {
                        $queueSqlParts[] = 'SELECT * FROM (' . $queueSelect . " AND ({$branchCondition}) ORDER BY pp.plan_date ASC, pp.id DESC LIMIT 20) q";
                        $queueParams = array_merge($queueParams, $planParams, $machineParams, $organizationParams, $queueStatusParams, $branchParams);
                    }
                    $queueRows = DB::fetchAll(implode(' UNION ALL ', $queueSqlParts), $queueParams);
                }
            }

            // Recording presentation eligibility: mutation authority +
            // recordable pinned plan + organization membership (resolved
            // once per distinct organization). Assignment scope already
            // constrained the rows above; submit-time locked guard remains
            // authoritative regardless of presentation state.
            $membershipByOrganization = [];
            $membershipContexts = [];
            $canSubmitPermission = self::canSubmitProductionPlan($user);
            $canCancelPermission = self::canCancelProductionPlan($user);
            $entryCountsByPlan = [];
            $queuePlanIds = [];
            foreach ($queueRows as $queueRow) {
                $queuePlanId = (int)($queueRow['id'] ?? 0);
                if ($queuePlanId > 0) {
                    $queuePlanIds[] = $queuePlanId;
                }
            }
            if ($queuePlanIds !== []) {
                try {
                    $entryPlaceholders = implode(',', array_fill(0, count($queuePlanIds), '?'));
                    foreach (DB::fetchAll(
                        "SELECT production_plan_id, COUNT(*) AS c FROM production_entries WHERE production_plan_id IN ({$entryPlaceholders}) GROUP BY production_plan_id",
                        $queuePlanIds
                    ) ?: [] as $entryCountRow) {
                        $entryCountsByPlan[(int)($entryCountRow['production_plan_id'] ?? 0)] = (int)($entryCountRow['c'] ?? 0);
                    }
                } catch (\Throwable) {
                    $entryCountsByPlan = [];
                }
            }
            foreach ($queueRows as &$row) {
                $status = strtolower(trim((string)($row['status'] ?? '')));
                $row['can_start'] = $scope['can_mutate'] && $status === 'planned';
                $row['can_complete'] = $scope['can_mutate'] && $status === 'inprogress';
                $row['can_cancel'] = $scope['can_mutate']
                    && $canCancelPermission
                    && (($status === 'hold')
                        || (in_array($status, ['draft', 'planned'], true)
                            && ($entryCountsByPlan[(int)($row['id'] ?? 0)] ?? 0) === 0));
                $row['can_hold'] = $scope['can_mutate'] && $status === 'inprogress' && self::canHoldProductionPlan($user);
                $row['can_resume'] = $scope['can_mutate'] && $status === 'hold' && self::canResumeProductionPlan($user);
                $rowOrganizationId = (int)($row['organization_id'] ?? 0);
                if ($rowOrganizationId > 0 && !array_key_exists($rowOrganizationId, $membershipByOrganization)) {
                    try {
                        $membershipScope = ProductOrganizationScope::resolve(
                            $rowOrganizationId,
                            static fn (): ?array => $user
                        );
                        $membershipContext = $membershipScope['context'] ?? null;
                        $membershipByOrganization[$rowOrganizationId] = ($membershipScope['allowed'] ?? false) === true
                            && $membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                            && $membershipContext->organizationId() === $rowOrganizationId;
                        $membershipContexts[$rowOrganizationId] = $membershipByOrganization[$rowOrganizationId] ? $membershipContext : null;
                    } catch (\Throwable) {
                        $membershipByOrganization[$rowOrganizationId] = false;
                    }
                }
                $row['can_record'] = $scope['can_mutate']
                    && $status === 'inprogress'
                    && ($membershipByOrganization[$rowOrganizationId] ?? false)
                    && \Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService::isRecordablePlan($row);
                $row['workflow_state'] = self::productionWorkflowState($row);
                $row['can_submit'] = $scope['can_mutate']
                    && $status === 'draft'
                    && $row['workflow_state'] === 'draft'
                    && trim((string)($row['locked_at'] ?? '')) === ''
                    && ($rowOrganizationId <= 0 || $membershipByOrganization[$rowOrganizationId])
                    && $canSubmitPermission;
                // Planning adjustment slice: unsubmitted Drafts and
                // Planned plans (draft/approved workflow) that are
                // unlocked and unpinned. InProgress, submitted, rejected,
                // locked, and pinned plans are never edited through this
                // path; the POST handler revalidates under lock.
                $row['can_edit'] = $scope['can_mutate']
                    && (($status === 'draft' && $row['workflow_state'] === 'draft')
                        || ($status === 'planned' && in_array($row['workflow_state'], ['draft', 'approved'], true)))
                    && trim((string)($row['locked_at'] ?? '')) === ''
                    && (int)($row['mold_revision_id'] ?? 0) <= 0
                    && ($rowOrganizationId <= 0 || $membershipByOrganization[$rowOrganizationId]);
            }
            unset($row);

            // OH-IPM-SETUP-EVIDENCE-01: prepare confined setup evidence display.
            // Manufacturing-owned projection; Shell consumes prepared values only.
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';
            foreach ($queueRows as &$qRow) {
                $rowOrganizationId = (int)($qRow['organization_id'] ?? 0);
                $membershipProven = false;
                if ($rowOrganizationId > 0) {
                    if (!array_key_exists($rowOrganizationId, $membershipByOrganization)) {
                        try {
                            $membershipScope = ProductOrganizationScope::resolve(
                                $rowOrganizationId,
                                static fn (): ?array => $user
                            );
                            $membershipContext = $membershipScope['context'] ?? null;
                            $membershipByOrganization[$rowOrganizationId] = ($membershipScope['allowed'] ?? false) === true
                                && $membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                                && $membershipContext->organizationId() === $rowOrganizationId;
                            $membershipContexts[$rowOrganizationId] = $membershipByOrganization[$rowOrganizationId] ? $membershipContext : null;
                        } catch (\Throwable) {
                            $membershipByOrganization[$rowOrganizationId] = false;
                        }
                    }
                    $membershipProven = $membershipByOrganization[$rowOrganizationId] ?? false;
                }

                $planRow = [
                    'id' => $qRow['id'] ?? 0,
                    'mold_revision_id' => $qRow['mold_revision_id'] ?? 0,
                    'mold_id' => $qRow['mold_id'] ?? 0,
                    'product_id' => $qRow['product_id'] ?? 0,
                    'organization_id' => $qRow['organization_id'] ?? 0,
                    'ipm_engineering_snapshot' => $qRow['ipm_engineering_snapshot'] ?? '',
                    'ipm_contract_version' => $qRow['ipm_contract_version'] ?? '',
                ];
                if (!$membershipProven) {
                    $qRow['setup_evidence'] = null;
                    $qRow['setup_evidence_reason'] = 'unauthorized';
                } else {
                    $evidence = \Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection::fromPlan($planRow);
                    $qRow['setup_evidence'] = $evidence['available'] ? $evidence : null;
                    $qRow['setup_evidence_reason'] = $evidence['available'] ? 'ok' : ($evidence['reason'] ?? 'unavailable');
                }
            }
            unset($qRow);


            // OH-MFG-EXECUTION-QC-01: recorded entries for the exact selected
            // plan. Visibility requires assignment scope (machine/Product)
            // AND persisted-organization membership; neither alone suffices.
            // A plan outside today's queue window is resolved directly by id
            // under the same two boundaries. QC evidence is attached only
            // under its independent leader-view authorization, through the
            // exact-link read model — never inferred contextually.
            $recordedEntries = [];
            $recordedStatusSummary = [];
            $recordedState = 'not_selected';
            $qcReadScope = \Apps\Manufacturing\Services\ProcessingOperationService::operatorReadScope($user);
            $dispositionCapability = false;
            try {
                $dispositionCapability = \App\Core\AclPolicy::can('manufacturing.disposition.record', $user);
            } catch (\Throwable) {
                $dispositionCapability = false;
            }
            $planning = [];
            if ($productionPlanId > 0 && !$planFilterInvalid) {
                $recordedState = 'unavailable';
                try {
                    $selectedPlan = DB::fetchOne(
                        'SELECT pp.id, pp.organization_id, pp.product_id, pp.machine_id
                         FROM production_plans pp WHERE pp.id = ? LIMIT 1',
                        [$productionPlanId]
                    );
                    $selectedOrganizationId = is_array($selectedPlan)
                        ? self::normalizeOperatorId($selectedPlan['organization_id'] ?? null)
                        : null;
                    $memberContext = null;
                    if ($selectedOrganizationId !== null) {
                        if (array_key_exists($selectedOrganizationId, $membershipContexts)) {
                            $memberContext = $membershipContexts[$selectedOrganizationId];
                        } else {
                            $selectedScope = ProductOrganizationScope::resolve(
                                $selectedOrganizationId,
                                static fn (): ?array => $user
                            );
                            $selectedContext = $selectedScope['context'] ?? null;
                            if (($selectedScope['allowed'] ?? false) === true
                                && $selectedContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                                && $selectedContext->organizationId() === $selectedOrganizationId) {
                                $memberContext = $selectedContext;
                            }
                            $membershipContexts[$selectedOrganizationId] = $memberContext;
                            $membershipByOrganization[$selectedOrganizationId] = $memberContext !== null;
                        }
                    }
                    $machineInScope = is_array($selectedPlan)
                        && ($scope['machine_ids'] === [] || in_array((int)($selectedPlan['machine_id'] ?? 0), $scope['machine_ids'], true));
                    $productInScope = is_array($selectedPlan)
                        && ($scope['part_ids'] === [] || in_array((int)($selectedPlan['product_id'] ?? 0), $scope['part_ids'], true));

                    // Demand/stock comparison is assignment-scoped by the
                    // comparison service itself (membership-filtered
                    // products); it does not depend on plan-organization
                    // admission, so legacy plans still get demand evidence.
                    if (is_array($selectedPlan) && $productInScope) {
                        try {
                            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
                            $planningComparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(
                                $user,
                                null,
                                null,
                                \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::MAX_LIMIT
                            );
                            $selectedProductId = (int)($selectedPlan['product_id'] ?? 0);
                            $comparisonRow = [];
                            foreach ((array)($planningComparison['rows'] ?? []) as $comparisonCandidate) {
                                if (is_array($comparisonCandidate) && (int)($comparisonCandidate['product_id'] ?? 0) === $selectedProductId) {
                                    $comparisonRow = $comparisonCandidate;
                                    break;
                                }
                            }
                            $planning = [
                                'product_id' => $selectedProductId,
                                'comparison_state' => (string)($planningComparison['state'] ?? 'unavailable'),
                                'comparison_complete' => (bool)($planningComparison['complete'] ?? false),
                                'comparison_row' => $comparisonRow,
                                'readiness' => [],
                                // Readiness lanes require an admitted
                                // organization context (Pass 25): legacy
                                // null-organization plans and
                                // membership-non-admitted plans keep demand
                                // evidence above, but must not render as
                                // failed/unavailable readiness evidence.
                                'readiness_state' => $selectedOrganizationId === null ? 'legacy_plan' : 'membership_required',
                            ];
                        } catch (\Throwable) {
                            $planning = [];
                        }
                    }

                    if (is_array($selectedPlan) && $selectedOrganizationId !== null && $machineInScope && $productInScope && $memberContext !== null) {
                        // Entry-level scope (OH-MFG-ENTRY-LIFECYCLE-01 correction):
                        // plan admission alone does not admit every linked entry.
                        // Product must match the admitted plan, and the entry's
                        // ACTUAL machine must fall inside the operator machine
                        // scope (empty scope keeps its unrestricted meaning).
                        // Excluded entries contribute to neither rows nor totals.
                        $entryScopeSql = ' AND pe.product_id = ?';
                        $entryScopeParams = [(int)($selectedPlan['product_id'] ?? 0)];
                        if ($scope['machine_ids'] !== []) {
                            $machinePlaceholders = implode(',', array_fill(0, count($scope['machine_ids']), '?'));
                            $entryScopeSql .= " AND pe.machine_id IN ({$machinePlaceholders})";
                            $entryScopeParams = array_merge($entryScopeParams, $scope['machine_ids']);
                        }
                        $recordedEntries = DB::fetchAll(
                            "SELECT pe.id, pe.production_date, pe.shift, pe.produced_qty, pe.rejected_qty,
                                    pe.good_qty, pe.status, pe.machine_id, pe.planned_machine_id, pe.production_plan_id, pe.product_id,
                                    pe.organization_id,
                                    pe.setup_minutes, pe.changeover_minutes, m.machine_no, m.machine_name
                             FROM production_entries pe
                             LEFT JOIN machines m ON m.id = pe.machine_id
                             WHERE pe.production_plan_id = ? AND pe.organization_id = ?{$entryScopeSql}
                             ORDER BY pe.production_date DESC, pe.id DESC LIMIT 20",
                            array_merge([$productionPlanId, $selectedOrganizationId], $entryScopeParams)
                        ) ?: [];
                        $canPrepareDraft = self::canPrepareDispatchDraft($user);
                        $recordedEntries = array_map(static function (array $entryRow) use ($canPrepareDraft, $selectedOrganizationId): array {
                            $entryRow['can_prepare_dispatch_draft'] = $canPrepareDraft
                                && (int)($entryRow['organization_id'] ?? 0) === $selectedOrganizationId
                                && strtolower(trim((string)($entryRow['status'] ?? ''))) !== 'cancelled';
                            return $entryRow;
                        }, $recordedEntries);
                        $recordedStatusSummary = DB::fetchAll(
                            "SELECT pe.status AS status, COUNT(*) AS n,
                                    COALESCE(SUM(CASE WHEN pe.status = 'Posted' THEN pe.good_qty END), 0) AS posted_good_qty,
                                    SUM(CASE WHEN pe.status = 'Posted' AND (pe.produced_qty IS NULL OR pe.good_qty IS NULL OR pe.rejected_qty IS NULL) THEN 1 ELSE 0 END) AS incomplete_posted
                             FROM production_entries pe
                             WHERE pe.production_plan_id = ? AND pe.organization_id = ?{$entryScopeSql}
                             GROUP BY pe.status ORDER BY pe.status ASC",
                            array_merge([$productionPlanId, $selectedOrganizationId], $entryScopeParams)
                        ) ?: [];

                        $qcAuthorized = false;
                        try {
                            $qcAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
                        } catch (\Throwable) {
                            $qcAuthorized = false;
                        }
                        // Presentation-only per-action outcomes for the
                        // confined governance controls. Mutation authority is
                        // re-established by the POST facade and the shared
                        // locked-row operation; this map grants nothing.
                        $qcActionAuthorized = [];
                        $qcUnlockOverrideAuthorized = false;
                        if ($qcAuthorized) {
                            $qcDefinition = \Plugins\Workflow\Services\WorkflowRegistry::entity(
                                \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_QC_ENTRY
                            );
                            $qcTransitions = is_array($qcDefinition['transitions'] ?? null) ? $qcDefinition['transitions'] : [];
                            foreach (['submit', 'approve', 'reject', 'reopen', 'finalize', 'cancel'] as $qcActionName) {
                                $qcPermission = trim((string)($qcTransitions[$qcActionName]['permission'] ?? ''));
                                try {
                                    $qcActionAuthorized[$qcActionName] = $qcPermission !== ''
                                        && \App\Core\AclPolicy::can($qcPermission, $user);
                                } catch (\Throwable) {
                                    $qcActionAuthorized[$qcActionName] = false;
                                }
                            }
                            try {
                                $qcUnlockOverrideAuthorized = \Plugins\Workflow\Services\WorkflowPolicy::canOverrideLock(
                                    \Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY,
                                    $user
                                );
                            } catch (\Throwable) {
                                $qcUnlockOverrideAuthorized = false;
                            }
                        }
                        // Record-linked handoff visibility
                        // (OH-MFG-HANDOFF-CONTINUITY-01): read-only tracking
                        // evidence under its established authorities —
                        // ops.handoff.view for tracking rows, plus
                        // dispatch_entries.leader.view for dispatch records.
                        // Retrieval never initializes schema or syncs.
                        $handoffVisible = false;
                        try {
                            $handoffVisible = \App\Core\AclPolicy::can('ops.handoff.view', $user);
                        } catch (\Throwable) {
                            $handoffVisible = false;
                        }
                        $dispatchVisible = false;
                        try {
                            $dispatchVisible = \App\Core\AclPolicy::canAny(['dispatch_entries.leader.view'], $user);
                        } catch (\Throwable) {
                            $dispatchVisible = false;
                        }
                        if ($handoffVisible && !class_exists(\Apps\Manufacturing\Services\HandoffBoardService::class, false)) {
                            require_once APP_ROOT . '/apps/Manufacturing/Services/HandoffBoardService.php';
                        }
                        foreach ($recordedEntries as &$recordedEntry) {
                            try {
                                if (!$handoffVisible) {
                                    $recordedEntry['handoff'] = ['state' => 'unavailable_under_authorization', 'production_to_qc' => null, 'dispatches' => [], 'dispatches_limited' => false];
                                } else {
                                    $handoffEntryId = (int)($recordedEntry['id'] ?? 0);
                                    $productionTracking = $handoffEntryId > 0
                                        ? \Apps\Manufacturing\Services\HandoffBoardService::exactTracking('production_entry', $handoffEntryId, 'production_to_qc')
                                        : null;
                                    $recordedEntry['handoff'] = [
                                        'state' => $productionTracking === null ? 'none' : 'available',
                                        'production_to_qc' => $productionTracking,
                                        'dispatches' => [],
                                    ];
                                    if ($dispatchVisible && $handoffEntryId > 0) {
                                        $recordedEntry['handoff']['dispatches'] = self::exactDispatchEvidence($recordedEntry, [], $qcAuthorized);
                                        $recordedEntry['handoff']['dispatches_limited'] = count($recordedEntry['handoff']['dispatches']) >= 20;
                                    }
                                }
                            } catch (\Throwable) {
                                $recordedEntry['handoff'] = ['state' => 'unavailable', 'production_to_qc' => null, 'dispatches' => []];
                            }
                            if (!$qcAuthorized) {
                                $recordedEntry['qc_evidence'] = ['state' => 'unavailable_under_authorization', 'rows' => []];
                                continue;
                            }
                            try {
                                $qcRows = \Plugins\QCEntries\Services\QcTraceabilityService::entries(
                                    $memberContext,
                                    ['production_entry_id' => (int)($recordedEntry['id'] ?? 0), 'limit' => 200]
                                );
                                foreach ($qcRows as &$qcEvidenceRow) {
                                    $qcEvidenceRow['qc_governance'] = \Apps\Manufacturing\Services\ProcessingOperationService::operatorQcApprovalActions(
                                        $qcEvidenceRow,
                                        $recordedEntry,
                                        $qcReadScope,
                                        $scope,
                                        true,
                                        $qcActionAuthorized,
                                        $qcUnlockOverrideAuthorized,
                                        $selectedPlan
                                    );
                                    $qcEvidenceRow['handoff_tracking'] = null;
                                    if ($handoffVisible && (int)($qcEvidenceRow['qc_entry_id'] ?? 0) > 0) {
                                        try {
                                            $qcEvidenceRow['handoff_tracking'] = \Apps\Manufacturing\Services\HandoffBoardService::exactTracking(
                                                'qc_entry',
                                                (int)$qcEvidenceRow['qc_entry_id'],
                                                'qc_to_dispatch'
                                            );
                                        } catch (\Throwable) {
                                            $qcEvidenceRow['handoff_tracking'] = null;
                                        }
                                    }
                                }
                                unset($qcEvidenceRow);
                                if ($dispatchVisible && $handoffVisible
                                    && in_array((string)($recordedEntry['handoff']['state'] ?? ''), ['available', 'none'], true)) {
                                    try {
                                        $admittedQcIds = array_map(
                                            static fn (array $qcRow): int => (int)($qcRow['qc_entry_id'] ?? 0),
                                            $qcRows
                                        );
                                        $recordedEntry['handoff']['dispatches'] = self::exactDispatchEvidence($recordedEntry, $admittedQcIds, true);
                                        $recordedEntry['handoff']['dispatches_limited'] = count($recordedEntry['handoff']['dispatches']) >= 20;
                                    } catch (\Throwable) {
                                        $recordedEntry['handoff']['dispatches'] = [];
                                    }
                                }
                                $recordedEntry['qc_evidence'] = [
                                    'state' => $qcRows === [] ? 'no_exact_linked_evidence' : 'available',
                                    'rows' => $qcRows,
                                ];
                            } catch (\Throwable) {
                                $recordedEntry['qc_evidence'] = ['state' => 'read_model_unavailable', 'rows' => []];
                            }
                            $recordedEntry['can_record_qc'] = $memberContext !== null
                                && $qcAuthorized
                                && is_array($qcReadScope)
                                && !empty($qcReadScope['can_mutate'])
                                && !empty($qcReadScope['qc_allowed'])
                                && empty($qcReadScope['denied'])
                                && in_array(strtolower(trim((string)($recordedEntry['status'] ?? ''))), ['draft', 'open', 'posted'], true)
                                && (((array)($qcReadScope['part_ids'] ?? []) === [])
                                    || in_array((int)($recordedEntry['product_id'] ?? 0), array_map('intval', (array)$qcReadScope['part_ids']), true))
                                && (((array)($scope['part_ids'] ?? []) === [])
                                    || in_array((int)($recordedEntry['product_id'] ?? 0), array_map('intval', (array)$scope['part_ids']), true));
                            try {
                                $dispositionList = \Plugins\ProductionEntries\Services\ProductionDispositionService::recentForEntry(
                                    (int)($recordedEntry['id'] ?? 0),
                                    $memberContext,
                                    5
                                );
                                $dispositionRows = ($dispositionList['state'] ?? '') === 'available'
                                    ? (array)($dispositionList['rows'] ?? [])
                                    : [];
                                if (!$qcAuthorized) {
                                    $dispositionRows = array_map(
                                        static fn (array $row): array => array_merge($row, ['qc_entry_id' => null]),
                                        $dispositionRows
                                    );
                                }
                                $recordedEntry['disposition_preview'] = $dispositionRows;
                                $recordedEntry['disposition_summary'] = \Plugins\ProductionEntries\Services\ProductionDispositionService::summarizeComplete(
                                    $memberContext,
                                    (int)($recordedEntry['id'] ?? 0),
                                    $recordedEntry['rejected_qty'] ?? null
                                );
                            } catch (\Throwable) {
                                $recordedEntry['disposition_preview'] = [];
                                $recordedEntry['disposition_summary'] = \Plugins\ProductionEntries\Services\ProductionDispositionService::summarizeComplete(
                                    null,
                                    (int)($recordedEntry['id'] ?? 0),
                                    null
                                );
                            }
                            $recordedEntry['can_disposition'] = $dispositionCapability
                                && $memberContext !== null
                                && ($recordedEntry['disposition_summary']['complete'] ?? false) === true
                                && (float)($recordedEntry['disposition_summary']['remaining_quantity'] ?? 0) > 0;
                            $recordedEntry['lifecycle_actions'] = self::entryLifecycleActions($recordedEntry, $user, $scope);
                        }
                        unset($recordedEntry);
                        // Planning consolidation (Pass 2): reuse the
                        // authoritative comparison (demand/stock/supply)
                        // and readiness projection (materials, people,
                        // machine, capacity) lanes for the admitted
                        // selected plan. Read-only; grants nothing.
                        try {
                            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
                            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';
                            if ($memberContext instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
                                $planningReadiness = \Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService::build($productionPlanId, $memberContext);
                                $planning['product_id'] = (int)($selectedPlan['product_id'] ?? 0);
                                $planning['readiness'] = $planningReadiness;
                                $planning['readiness_state'] = 'admitted';
                                try {
                                    $planning['disruption_impact'] = ProductionDisruptionImpactService::build($productionPlanId, $memberContext, $scope);
                                } catch (\Throwable) {
                                    $planning['disruption_impact'] = ['state' => 'unavailable'];
                                }
                                if ($moldId > 0) {
                                    try {
                                        $planning['mold_impact'] = ProductionDisruptionImpactService::forMold($moldId, $memberContext, $scope);
                                    } catch (\Throwable) {
                                        $planning['mold_impact'] = ['state' => 'unavailable'];
                                    }
                                }
                                if (!isset($planning['comparison_state'])) {
                                    $planningComparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(
                                        $user,
                                        null,
                                        null,
                                        \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::MAX_LIMIT
                                    );
                                    $comparisonRow = [];
                                    foreach ((array)($planningComparison['rows'] ?? []) as $comparisonCandidate) {
                                        if (is_array($comparisonCandidate) && (int)($comparisonCandidate['product_id'] ?? 0) === $planning['product_id']) {
                                            $comparisonRow = $comparisonCandidate;
                                            break;
                                        }
                                    }
                                    $planning['comparison_state'] = (string)($planningComparison['state'] ?? 'unavailable');
                                    $planning['comparison_complete'] = (bool)($planningComparison['complete'] ?? false);
                                    $planning['comparison_row'] = $comparisonRow;
                                }
                            }
                        } catch (\Throwable) {
                            $planning = [];
                        }
                        $recordedState = 'ready';
                    } else {
                        // Admission denial (missing plan, assignment or
                        // membership mismatch) is distinct from evidence
                        // retrieval failure below; neither discloses entries.
                        $recordedState = 'denied';
                    }
                } catch (\Throwable) {
                    $recordedEntries = [];
                    $recordedStatusSummary = [];
                    $recordedState = 'unavailable';
                }
            }

            $firstPieceLoadFailed = false;
            // First-piece verdicts per queued plan (latest FirstPiece QC
            // row): pass (checked>0, no failures), fail, not_recorded, or
            // unavailable when the evidence read fails.
            $firstPieceByPlan = [];
            try {
                $firstPiecePlanIds = [];
                foreach ($queueRows as $queueRow) {
                    if (is_array($queueRow) && (int)($queueRow['id'] ?? 0) > 0) {
                        $firstPiecePlanIds[] = (int)$queueRow['id'];
                    }
                }
                if ($firstPiecePlanIds !== []) {
                    $fpPlaceholders = implode(',', array_fill(0, count($firstPiecePlanIds), '?'));
                    $fpRows = DB::fetchAll(
                        "SELECT production_plan_id, checked_qty, pass_qty, fail_qty
                         FROM qc_entries
                         WHERE production_plan_id IN ({$fpPlaceholders}) AND qc_type = 'FirstPiece'
                         ORDER BY id DESC",
                        $firstPiecePlanIds
                    ) ?: [];
                    foreach ($fpRows as $fpRow) {
                        if (!is_array($fpRow)) {
                            continue;
                        }
                        $fpPlanId = (int)($fpRow['production_plan_id'] ?? 0);
                        if ($fpPlanId <= 0 || isset($firstPieceByPlan[$fpPlanId])) {
                            continue;
                        }
                        $firstPieceByPlan[$fpPlanId] = (float)($fpRow['fail_qty'] ?? 0) > 0
                            ? 'fail'
                            : ((float)($fpRow['checked_qty'] ?? 0) > 0 ? 'pass' : 'not_recorded');
                    }
                }
            } catch (\Throwable) {
                $firstPieceLoadFailed = true;
            }

            $canPrepareDispatchDraft = self::canPrepareDispatchDraft($user);

            return [
                'authorized' => true,
                'can_mutate' => $scope['can_mutate'],
                'can_prepare_dispatch_draft' => $canPrepareDispatchDraft,
                'summary' => [
                    'low_coverage' => (int)($summaryRow['low_coverage'] ?? 0),
                    'shortage_parts' => (int)($summaryRow['shortage_parts'] ?? 0),
                    'at_risk_today' => (int)($summaryRow['at_risk_today'] ?? 0),
                    'overstock_parts' => (int)($overstockRow['c'] ?? 0),
                    'posted_good_today' => $plantPerformance['posted_good_today'],
                    'scrap_rate_pct' => $plantPerformance['scrap_rate_pct'],
                    'first_pass_yield_pct' => $plantPerformance['first_pass_yield_pct'],
                    'downtime_minutes_today' => $plantPerformance['downtime_minutes_today'],
                    'open_interventions' => $plantPerformance['open_interventions'],
                    'plans_in_progress' => $plantPerformance['plans_in_progress'],
                ],
                'plant_performance' => $plantPerformance,
                'coverage_rows' => $coverageRows,
                'queue_rows' => array_map(static function (array $row) use ($firstPieceByPlan, $firstPieceLoadFailed): array {
                    foreach ([
                        'ipm_engineering_snapshot',
                        'ipm_assumptions_snapshot',
                        'ipm_calculation_snapshot',
                    ] as $rawField) {
                        unset($row[$rawField]);
                    }
                    $row['first_piece'] = $firstPieceLoadFailed
                        ? 'unavailable'
                        : ($firstPieceByPlan[(int)($row['id'] ?? 0)] ?? 'not_recorded');
                    return $row;
                }, $queueRows),
                'products' => $products,
                'machines' => $machines,
                'production_plan_id' => $planFilterInvalid ? 0 : max(0, $productionPlanId),
                'plan_filter_invalid' => $planFilterInvalid,
                'plan_status_filter' => $planStatusFilter,
                'recorded_entries' => $recordedEntries,
                'recorded_status_summary' => $recordedStatusSummary,
                'recorded_entries_state' => $recordedState,
                'planning' => $planning,
            ];
        } catch (\Throwable) {
            return $empty;
        }
    }

    /**
     * Leader print pack (Pass 4): date-scoped production plans, machine
     * assignments, stock/coverage risk, and the SBAIO day/night roster
     * for browser printing. Read-only; reuses operatorFocus scope and
     * admission. Coverage rows keep their existing today basis.
     *
     * @return array<string,mixed>
     */
    public static function leaderPrintPack(string $date, ?array $user): array
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $date = date('Y-m-d');
        }
        $focus = self::operatorFocus($date, $user, 0, false);
        if (empty($focus['authorized'])) {
            return [
                'state' => 'unavailable',
                'date' => $date,
                'plans' => [],
                'assignments' => [],
                'coverage_rows' => [],
                'summary' => [],
                'roster' => [],
            ];
        }

        $plans = [];
        $assignments = [];
        foreach ((array)($focus['queue_rows'] ?? []) as $row) {
            if (!is_array($row) || (string)($row['plan_date'] ?? '') !== $date) {
                continue;
            }
            $partLabel = trim((string)($row['part_name'] ?? '-')) . ' (' . trim((string)($row['part_number'] ?? '-')) . ')';
            $machineLabel = trim((string)($row['machine_label'] ?? '-'));
            $plan = [
                'id' => (int)($row['id'] ?? 0),
                'part' => $partLabel,
                'planned_qty' => $row['planned_qty'] ?? '0',
                'posted_good_qty' => is_numeric($row['posted_good_qty'] ?? null) ? (float)$row['posted_good_qty'] : 0.0,
                'machine' => $machineLabel,
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'status' => (string)($row['status'] ?? '-'),
            ];
            $plans[] = $plan;
            $assignmentKey = $plan['machine_id'] > 0 ? 'm' . $plan['machine_id'] : 'label:' . $machineLabel;
            if (!isset($assignments[$assignmentKey])) {
                $assignments[$assignmentKey] = [
                    'machine' => $machineLabel,
                    'plans' => [],
                ];
            }
            $assignments[$assignmentKey]['plans'][] = $partLabel . ' ×' . (string)$plan['planned_qty'] . ' (' . $plan['status'] . ')';
        }

        $roster = [];
        try {
            require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
            $roster = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledStaffForDate($date);
        } catch (\Throwable) {
            $roster = [];
        }

        return [
            'state' => 'available',
            'date' => $date,
            'plans' => $plans,
            'assignments' => array_values($assignments),
            'coverage_rows' => (array)($focus['coverage_rows'] ?? []),
            'summary' => (array)($focus['summary'] ?? []),
            'roster' => $roster,
        ];
    }

    /**
     * Urgent parts needing plans (Pass 8): products with overdue or
     * shortage-bearing demand and no planned supply yet, from the
     * authoritative comparison evidence. Read-only; fail-closed.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function leaderUrgentParts(?array $user): array
    {
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
            $comparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(
                $user,
                null,
                null,
                \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::MAX_LIMIT
            );
        } catch (\Throwable) {
            return [];
        }
        if (($comparison['state'] ?? '') === 'unavailable') {
            return [];
        }

        $componentValue = static function ($component): ?float {
            if (!is_array($component)) {
                return null;
            }
            $value = $component['value'] ?? $component['qty'] ?? null;
            return is_numeric($value) ? (float)$value : null;
        };

        $urgent = [];
        foreach ((array)($comparison['rows'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $productId = (int)($row['product_id'] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            $buckets = is_array($row['demand_buckets'] ?? null) ? $row['demand_buckets'] : [];
            $overdueQty = $componentValue($buckets['overdue'] ?? null);
            $shortageQty = $componentValue($row['shortage_observation'] ?? null);
            $coveragePct = $componentValue($row['coverage_observation'] ?? null);
            $plannedQty = $componentValue($row['planned_supply_intention'] ?? null);
            $urgencyState = (string)($row['urgency']['state'] ?? '');
            $isUrgent = ($overdueQty !== null && $overdueQty > 0)
                || ($shortageQty !== null && $shortageQty > 0)
                || in_array($urgencyState, ['overdue', 'due_today'], true);
            if (!$isUrgent || ($plannedQty !== null && $plannedQty > 0)) {
                continue;
            }
            $earliest = trim((string)($row['urgency']['earliest_required_date'] ?? $row['coverage_observation']['required_date'] ?? ''));
            $urgent[] = [
                'product_id' => $productId,
                'part' => trim((string)($row['product_name'] ?? '')) . ' (' . trim((string)($row['product_number'] ?? '-')) . ')',
                'demand_qty' => $componentValue($row['open_order_demand'] ?? null) ?? $overdueQty,
                'shortage_qty' => $shortageQty,
                'stock_qty' => $componentValue($row['stock_observation'] ?? null),
                'coverage_pct' => $coveragePct,
                'earliest_required_date' => $earliest !== '' ? $earliest : null,
                'urgency' => $urgencyState,
                'sort_overdue' => ($urgencyState === 'overdue' || ($overdueQty !== null && $overdueQty > 0)) ? 0 : 1,
            ];
        }

        usort($urgent, static function (array $a, array $b): int {
            if ($a['sort_overdue'] !== $b['sort_overdue']) {
                return $a['sort_overdue'] <=> $b['sort_overdue'];
            }
            $shortageCmp = ((float)($b['shortage_qty'] ?? 0)) <=> ((float)($a['shortage_qty'] ?? 0));
            if ($shortageCmp !== 0) {
                return $shortageCmp;
            }
            return ((float)($b['demand_qty'] ?? 0)) <=> ((float)($a['demand_qty'] ?? 0));
        });

        return array_slice($urgent, 0, 8);
    }

    /**
     * Leave impact alerts (Pass 9): active plans whose date has
     * approved-leave scheduled staff and fewer available scheduled
     * staff than machines in use that date. Read-only.
     *
     * @param array<int,mixed> $queueRows
     * @return array<int,array<string,mixed>>
     */
    public static function leaderLeaveAlerts(?array $user, array $queueRows): array
    {
        $scope = self::operatorScope($user);
        if ($scope === null || $scope['denied']) {
            return [];
        }
        $today = date('Y-m-d');
        $windowEnd = date('Y-m-d', strtotime($today . ' +14 days'));
        $plansByDate = [];
        foreach ($queueRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $planDate = trim((string)($row['plan_date'] ?? ''));
            if ($planDate < $today || $planDate > $windowEnd) {
                continue;
            }
            $plansByDate[$planDate][] = $row;
        }
        if ($plansByDate === []) {
            return [];
        }
        ksort($plansByDate);

        try {
            require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
        } catch (\Throwable) {
            return [];
        }

        $alerts = [];
        foreach ($plansByDate as $planDate => $planRows) {
            try {
                $roster = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledStaffForDate($planDate);
                $leave = \Apps\Hr\Services\StaffingAvailabilityReadService::staffOnLeaveForDate($planDate);
            } catch (\Throwable) {
                continue;
            }
            if (($roster['state'] ?? '') !== 'recorded' || ($leave['state'] ?? '') !== 'recorded' || (int)($leave['count'] ?? 0) <= 0) {
                continue;
            }
            $leaveIds = [];
            $leaveNames = [];
            foreach ((array)($leave['rows'] ?? []) as $leaveRow) {
                if (!is_array($leaveRow)) {
                    continue;
                }
                $leaveStaffId = (int)($leaveRow['staff_id'] ?? 0);
                if ($leaveStaffId > 0) {
                    $leaveIds[$leaveStaffId] = true;
                }
                $leaveName = trim((string)($leaveRow['name'] ?? ''));
                if ($leaveName !== '') {
                    $leaveNames[] = $leaveName;
                }
            }
            $available = 0;
            foreach (['day', 'night'] as $shiftKey) {
                foreach ((array)($roster[$shiftKey] ?? []) as $rosterRow) {
                    if (is_array($rosterRow) && (int)($rosterRow['staff_id'] ?? 0) > 0 && !isset($leaveIds[(int)$rosterRow['staff_id']])) {
                        $available++;
                    }
                }
            }
            $machines = [];
            foreach ($planRows as $planRow) {
                if ((int)($planRow['machine_id'] ?? 0) > 0) {
                    $machines[(int)$planRow['machine_id']] = true;
                }
            }
            $required = count($machines);
            if ($available >= $required) {
                continue;
            }
            foreach ($planRows as $planRow) {
                $alerts[] = [
                    'plan_id' => (int)($planRow['id'] ?? 0),
                    'date' => $planDate,
                    'part' => trim((string)($planRow['part_name'] ?? '-')) . ' (' . trim((string)($planRow['part_number'] ?? '-')) . ')',
                    'machine' => (string)($planRow['machine_label'] ?? '-'),
                    'status' => (string)($planRow['status'] ?? '-'),
                    'leave_names' => $leaveNames,
                    'leave_count' => (int)($leave['count'] ?? 0),
                    'scheduled_available' => $available,
                    'required_machines' => $required,
                ];
                if (count($alerts) >= 20) {
                    break 2;
                }
            }
        }

        return $alerts;
    }

    /**
     * Inline creation evidence (Pass 5): demand/stock, scheduled HR and
     * machine availability for the planner's current create selections,
     * without leaving the page. Read-only; each lane fails closed to
     * unavailable evidence.
     *
     * @return array<string,mixed>
     */
    public static function leaderCreateBriefing(string $date, int $productId, int $machineId, ?array $user, int $sequenceNo = 0, int $moldId = 0, int $revisionId = 0, float $runtimeHours = 0.0): array
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $date = date('Y-m-d');
        }
        $scope = self::operatorScope($user);
        if ($scope === null || $scope['denied']) {
            return [];
        }
        $productInScope = $productId > 0 && ($scope['part_ids'] === [] || in_array($productId, $scope['part_ids'], true));
        $machineInScope = $machineId > 0 && ($scope['machine_ids'] === [] || in_array($machineId, $scope['machine_ids'], true));

        $comparisonRow = [];
        $comparisonState = 'unavailable';
        if ($productInScope) {
            try {
                require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
                $comparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(
                    $user,
                    null,
                    null,
                    \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::MAX_LIMIT
                );
                $comparisonState = (string)($comparison['state'] ?? 'unavailable');
                foreach ((array)($comparison['rows'] ?? []) as $candidate) {
                    if (is_array($candidate) && (int)($candidate['product_id'] ?? 0) === $productId) {
                        $comparisonRow = $candidate;
                        break;
                    }
                }
            } catch (\Throwable) {
                $comparisonRow = [];
            }
        }

        $roster = [];
        $onLeave = [];
        try {
            require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
            $roster = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledStaffForDate($date);
            $onLeave = \Apps\Hr\Services\StaffingAvailabilityReadService::staffOnLeaveForDate($date);
        } catch (\Throwable) {
            $roster = [];
            $onLeave = [];
        }

        $machineAvailability = [];
        $machineCatalogCapacity = null;
        if ($machineInScope) {
            try {
                require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php';
                $machineRow = DB::fetchOne('SELECT organization_id FROM machines WHERE id = ? LIMIT 1', [$machineId]) ?: [];
                $machineOrganizationId = self::normalizeOperatorId($machineRow['organization_id'] ?? null);
                $machineContext = null;
                if ($machineOrganizationId !== null && $machineOrganizationId > 0) {
                    $membership = ProductOrganizationScope::resolve(
                        $machineOrganizationId,
                        static fn (): ?array => $user
                    );
                    $candidateContext = $membership['context'] ?? null;
                    if (($membership['allowed'] ?? false) === true
                        && $candidateContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                        && $candidateContext->organizationId() === $machineOrganizationId) {
                        $machineContext = $candidateContext;
                    }
                }
                $machineAvailability = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineId, $machineContext, $date, null);
                $machineCapacityRow = DB::fetchOne('SELECT capacity_per_hour FROM machines WHERE id = ? LIMIT 1', [$machineId]) ?: [];
                $machineCatalogCapacity = is_numeric($machineCapacityRow['capacity_per_hour'] ?? null) ? (float)$machineCapacityRow['capacity_per_hour'] : null;
            } catch (\Throwable) {
                $machineAvailability = [];
            }
        }

        $machineSchedule = [];
        $slotState = 'unknown';
        $nextFreeSequence = null;
        if ($machineInScope) {
            try {
                $machineSchedule = DB::fetchAll(
                    "SELECT pp.id, pp.sequence_no, pp.runtime, pp.planned_qty, pp.status, pp.product_id, p.parts_name, p.parts_number
                     FROM production_plans pp
                     LEFT JOIN products p ON p.id = pp.product_id
                     WHERE pp.machine_id = ? AND pp.plan_date = ?
                       AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                     ORDER BY pp.sequence_no ASC, pp.id ASC LIMIT 20",
                    [$machineId, $date]
                ) ?: [];
                $maxScheduledSequence = 0;
                foreach ($machineSchedule as $scheduledRow) {
                    if (is_array($scheduledRow)) {
                        $maxScheduledSequence = max($maxScheduledSequence, (int)($scheduledRow['sequence_no'] ?? 0));
                    }
                }
                $nextFreeSequence = $maxScheduledSequence + 1;
                if ($sequenceNo > 0) {
                    $slotState = 'free';
                    foreach ($machineSchedule as $scheduledRow) {
                        if (is_array($scheduledRow) && (int)($scheduledRow['sequence_no'] ?? 0) === $sequenceNo) {
                            $slotState = 'occupied';
                            break;
                        }
                    }
                } else {
                    // Auto sequence (operator create default): the next free
                    // slot is assigned server-side, so briefing evidence can
                    // honestly report the slot as free at the next sequence.
                    $slotState = 'free';
                }
            } catch (\Throwable) {
                $machineSchedule = [];
            }
        }

        $materialEstimate = [];
        if ($productInScope && $moldId > 0 && $revisionId > 0) {
            try {
                require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
                require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
                $briefProductRow = DB::fetchOne('SELECT organization_id FROM products WHERE id = ? LIMIT 1', [$productId]) ?: [];
                $briefOrganizationId = self::normalizeOperatorId($briefProductRow['organization_id'] ?? null);
                $briefContext = null;
                if ($briefOrganizationId !== null && $briefOrganizationId > 0) {
                    $briefMembership = ProductOrganizationScope::resolve(
                        $briefOrganizationId,
                        static fn (): ?array => $user
                    );
                    $candidateContext = $briefMembership['context'] ?? null;
                    if (($briefMembership['allowed'] ?? false) === true
                        && $candidateContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                        && $candidateContext->organizationId() === $briefOrganizationId) {
                        $briefContext = $candidateContext;
                    }
                }
                if ($briefContext !== null) {
                    $briefMold = \Plugins\InjectionMolding\Services\MoldRevisionReadService::findMold($moldId, $briefContext);
                    $briefRevision = \Plugins\InjectionMolding\Services\MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $briefContext);
                    if (is_array($briefMold) && is_array($briefRevision)) {
                        $briefDemandValue = $comparisonRow['open_order_demand']['value'] ?? $comparisonRow['open_order_demand']['qty'] ?? null;
                        $briefPlannedValue = $comparisonRow['planned_supply_intention']['value'] ?? $comparisonRow['planned_supply_intention']['qty'] ?? null;
                        $briefTargetQty = (is_numeric($briefDemandValue) && is_numeric($briefPlannedValue))
                            ? max(0.0, (float)$briefDemandValue - (float)$briefPlannedValue)
                            : null;
                        $materialContext = \Plugins\InjectionMolding\Services\MoldMaterialContextService::forRevision(
                            $briefMold,
                            $briefRevision,
                            $briefContext,
                            $briefTargetQty
                        );
                        $calculation = is_array($materialContext['calculation'] ?? null) ? $materialContext['calculation'] : [];
                        $requirement = is_array($calculation['material_requirement'] ?? null) ? $calculation['material_requirement'] : $calculation;
                        if (isset($requirement['gross_material'])) {
                            $materialEstimate = [
                                'status' => (string)($requirement['status'] ?? ($materialContext['status'] ?? '')),
                                'gross_material' => $requirement['gross_material'] ?? null,
                                'net_material' => $requirement['net_material'] ?? null,
                                'virgin_material' => $requirement['virgin_material'] ?? null,
                                'regrind_material' => $requirement['regrind_material'] ?? null,
                                'unit' => $requirement['unit'] ?? null,
                                'mode' => $requirement['mode'] ?? null,
                            ];
                        }
                    }
                }
            } catch (\Throwable) {
                $materialEstimate = [];
            }
        }

        $freeMachines = [];
        if ($sequenceNo > 0) {
            try {
                require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php';
                [$freeMachineSql, $freeMachineParams] = self::scopeFilter('m', 'id', $scope['machine_ids']);
                $candidateRows = DB::fetchAll(
                    "SELECT m.id, m.machine_no, m.machine_name, m.organization_id
                     FROM machines m
                     WHERE m.is_active = 1 AND {$freeMachineSql}
                     ORDER BY m.machine_no ASC LIMIT 20",
                    $freeMachineParams
                ) ?: [];
                $occupiedRows = DB::fetchAll(
                    "SELECT DISTINCT machine_id FROM production_plans
                     WHERE plan_date = ? AND sequence_no = ?
                       AND LOWER(COALESCE(status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')",
                    [$date, $sequenceNo]
                ) ?: [];
                $occupiedMachineIds = [];
                foreach ($occupiedRows as $occupiedRow) {
                    if (is_array($occupiedRow)) {
                        $occupiedMachineIds[(int)($occupiedRow['machine_id'] ?? 0)] = true;
                    }
                }
                $freeContextCache = [];
                foreach ($candidateRows as $candidateRow) {
                    if (!is_array($candidateRow)) {
                        continue;
                    }
                    $candidateMachineId = (int)($candidateRow['id'] ?? 0);
                    if ($candidateMachineId <= 0 || isset($occupiedMachineIds[$candidateMachineId])) {
                        continue;
                    }
                    $candidateOrgId = self::normalizeOperatorId($candidateRow['organization_id'] ?? null) ?? 0;
                    if (!array_key_exists($candidateOrgId, $freeContextCache)) {
                        $freeContextCache[$candidateOrgId] = null;
                        if ($candidateOrgId > 0) {
                            try {
                                $freeMembership = ProductOrganizationScope::resolve(
                                    $candidateOrgId,
                                    static fn (): ?array => $user
                                );
                                $freeCandidateContext = $freeMembership['context'] ?? null;
                                if (($freeMembership['allowed'] ?? false) === true
                                    && $freeCandidateContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                                    && $freeCandidateContext->organizationId() === $candidateOrgId) {
                                    $freeContextCache[$candidateOrgId] = $freeCandidateContext;
                                }
                            } catch (\Throwable) {
                                $freeContextCache[$candidateOrgId] = null;
                            }
                        }
                    }
                    $candidateAvailability = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization(
                        $candidateMachineId,
                        $freeContextCache[$candidateOrgId],
                        $date,
                        null
                    );
                    $freeMachines[] = [
                        'id' => $candidateMachineId,
                        'label' => trim((string)($candidateRow['machine_no'] ?? '')) . ' - ' . trim((string)($candidateRow['machine_name'] ?? '')),
                        'state' => (string)($candidateAvailability['state'] ?? 'unresolved'),
                    ];
                    if (count($freeMachines) >= 8) {
                        break;
                    }
                }
            } catch (\Throwable) {
                $freeMachines = [];
            }
        }

        $dayRuntimeTotal = 0.0;
        $dayRuntimeKnown = true;
        foreach ($machineSchedule as $scheduledForRuntime) {
            if (!is_array($scheduledForRuntime) || !is_numeric($scheduledForRuntime['runtime'] ?? null)) {
                $dayRuntimeKnown = false;
                break;
            }
            $dayRuntimeTotal += (float)$scheduledForRuntime['runtime'];
        }
        $runtimeOverflow = $runtimeHours > 0 && $dayRuntimeKnown && ($dayRuntimeTotal + $runtimeHours) > 24.0;

        return [
            'date' => $date,
            'product_id' => $productId,
            'machine_id' => $machineId,
            'comparison_state' => $comparisonState,
            'comparison_row' => $comparisonRow,
            'roster' => $roster,
            'on_leave' => $onLeave,
            'material_estimate' => $materialEstimate,
            'machine_availability' => $machineAvailability,
            'machine_schedule' => $machineSchedule,
            'machine_catalog_capacity' => $machineCatalogCapacity ?? null,
            'day_runtime_total' => $dayRuntimeKnown ? $dayRuntimeTotal : null,
            'runtime_overflow' => $runtimeOverflow,
            'free_machines' => $freeMachines,
            'slot_state' => $slotState,
            'next_free_sequence' => $nextFreeSequence,
            'sequence_no' => $sequenceNo,
        ];
    }

    /**
     * Pure assignment guard for confined linked recording, evaluated against
     * the locked plan row plus an already-resolved operator scope. Empty
     * scope id lists retain the existing unrestricted meaning; denied,
     * missing, or read-only scopes fail closed.
     *
     * @param array<string,mixed> $plan
     * @param array<string,mixed>|null $scope
     * @return array{allowed:bool,reason:string}
     */
    public static function recordingGuardDecision(array $plan, ?array $scope): array
    {
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_recording_unauthorized'];
        }
        $machineId = (int)($plan['machine_id'] ?? 0);
        $machineIds = array_map('intval', (array)($scope['machine_ids'] ?? []));
        if ($machineIds !== [] && !in_array($machineId, $machineIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_recording_machine_not_assigned'];
        }
        $productId = (int)($plan['product_id'] ?? 0);
        $partIds = array_map('intval', (array)($scope['part_ids'] ?? []));
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_recording_product_not_assigned'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Confined operator linked-recording facade
     * (OH-MFG-OPERATOR-RECORDING-01). Establishes assignment authority and
     * organization membership before delegating to the one authoritative
     * linked-recording operation, which revalidates both against the locked
     * plan row inside its transaction (the in-transaction guard below).
     * Product/organization/machine identities are never trusted from input:
     * organization is derived from the persisted plan for membership
     * targeting, Product and the fixed actual machine derive from the
     * locked plan inside the recording service. Entry status is fixed to
     * the existing Draft semantics; no new posting authority is granted.
     *
     * @param array<string,mixed> $input
     * @return array{state:string,entry_id:int,good_qty:string,ledger_posted:bool,coverage_error:?string,post_commit_error:?string}
     */
    public static function recordOperatorProductionEntry(array $input, ?array $user): array
    {
        $planId = self::normalizeOperatorId($input['production_plan_id'] ?? null);
        if ($planId === null) {
            throw new \RuntimeException('operator_recording_invalid_plan');
        }

        $scope = self::operatorScope($user);
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])) {
            throw new \RuntimeException('operator_recording_unauthorized');
        }

        $planOrganizationRow = DB::fetchOne(
            'SELECT organization_id FROM production_plans WHERE id=? LIMIT 1',
            [$planId]
        );
        $organizationId = self::normalizeOperatorId($planOrganizationRow['organization_id'] ?? null);
        if ($organizationId === null) {
            throw new \RuntimeException('operator_recording_invalid_plan');
        }

        $membership = ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            throw new \RuntimeException('operator_recording_not_member');
        }

        $productionDate = trim((string)($input['production_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $productionDate) !== 1) {
            throw new \RuntimeException('operator_recording_invalid_date');
        }

        $data = [
            'production_date' => $productionDate,
            'shift' => trim((string)($input['shift'] ?? '')) !== '' ? trim((string)$input['shift']) : 'Day',
            'machine_id' => 0,
            'product_id' => 0,
            'produced_qty' => $input['produced_qty'] ?? null,
            'rejected_qty' => $input['rejected_qty'] ?? '0',
            'good_qty' => '0',
            'status' => 'Draft',
            'notes' => trim((string)($input['notes'] ?? '')),
            'start_at' => null,
            'finish_at' => null,
            'duration_minutes' => null,
            'setup_minutes' => self::nullableOperatorDecimal($input['setup_minutes'] ?? null),
            'changeover_minutes' => self::nullableOperatorDecimal($input['changeover_minutes'] ?? null),
            'downtime_minutes' => self::nullableOperatorDecimal($input['downtime_minutes'] ?? null),
            'recorded_cycles' => null,
            'rejection_reason' => null,
            'exception_notes' => null,
            'production_plan_id' => $planId,
            'organization_id' => $organizationId,
        ];

        $guard = static function (array $plan) use ($scope): void {
            $decision = self::recordingGuardDecision($plan, $scope);
            if (!$decision['allowed']) {
                throw new \RuntimeException($decision['reason']);
            }
        };

        return \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::recordLinkedEntry(
            $input,
            $data,
            $guard,
            true
        );
    }

    /**
     * Bounded active-production context for the confined handover workspace
     * (OH-IPM-SHIFT-HANDOVER-EVIDENCE-01).
     *
     * Returns only the minimum useful production context for an operator
     * taking over a shift: plan identity, Product, machine, lifecycle state,
     * pinned revision and validated engineering reference. No coverage, QC,
     * disposition, recording or tracking data is retrieved.
     *
     * @return array{authorized:bool,plans:array<int,array<string,mixed>>}
     */
    public static function operatorHandoffProductionContext(?array $user): array
    {
        $scope = self::operatorScope($user);
        if (!is_array($scope) || !empty($scope['denied'])) {
            return ['authorized' => false, 'plans' => [], 'truncated' => false, 'retrieval_failed' => false];
        }
        // Read-only context: does not require can_mutate (recording capability).
        // Only app access and assignment scope are required.

        $retrievalFailed = false;
        $scanTruncated = false;
        try {
            $today = date('Y-m-d');
            $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
            $planRows = DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status, pp.product_id, pp.machine_id, pp.organization_id,
                        pp.mold_id, pp.mold_revision_id, pp.mold_revision_no,
                        pp.ipm_contract_version, pp.ipm_engineering_snapshot,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', pp.product_id)) AS part_name,
                        COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                        COALESCE(NULLIF(TRIM(m.machine_name), ''), COALESCE(NULLIF(TRIM(m.machine_no), ''), '-')) AS machine_label
                 FROM production_plans pp
                 LEFT JOIN products p ON p.id = pp.product_id
                 LEFT JOIN machines m ON m.id = pp.machine_id
                 WHERE pp.plan_date >= ? AND pp.plan_date <= ?
                   AND LOWER(TRIM(COALESCE(pp.status, ''))) NOT IN ('completed', 'cancelled', 'posted', 'closed')
                 ORDER BY pp.plan_date DESC, pp.id DESC LIMIT 50",
                [$sevenDaysAgo, $today]
            );
            $scanTruncated = count($planRows) >= 50;
        } catch (\Throwable) {
            $retrievalFailed = true;
            $planRows = [];
            $scanTruncated = false;
        }

        require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';

        $plans = [];
        foreach ($planRows as $planRow) {
            $rowOrganizationId = (int)($planRow['organization_id'] ?? 0);
            $membershipProven = false;
            $memberContext = null;
            if ($rowOrganizationId > 0) {
                try {
                    $membershipScope = ProductOrganizationScope::resolve(
                        $rowOrganizationId,
                        static fn (): ?array => $user
                    );
                    $membershipContext = $membershipScope['context'] ?? null;
                    $membershipProven = ($membershipScope['allowed'] ?? false) === true
                        && $membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                        && $membershipContext->organizationId() === $rowOrganizationId;
                } catch (\Throwable) {
                    $membershipProven = false;
                }
            }

            // Assignment scope check
            $machineInScope = $scope['machine_ids'] === [] || in_array((int)($planRow['machine_id'] ?? 0), $scope['machine_ids'], true);
            $productInScope = $scope['part_ids'] === [] || in_array((int)($planRow['product_id'] ?? 0), $scope['part_ids'], true);

            if (!$machineInScope || !$productInScope || !$membershipProven) {
                continue;
            }

            $planRow['setup_evidence'] = null;
            $planRow['setup_evidence_reason'] = 'unauthorized';
            $evidence = \Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection::fromPlan($planRow);
            if ($evidence['available']) {
                $planRow['setup_evidence'] = $evidence;
                $planRow['setup_evidence_reason'] = 'ok';
            } elseif ($evidence['reason'] !== 'unlinked') {
                $planRow['setup_evidence_reason'] = $evidence['reason'];
            }

            // Strip raw snapshot fields
            foreach (['ipm_engineering_snapshot', 'ipm_assumptions_snapshot', 'ipm_calculation_snapshot'] as $rawField) {
                unset($planRow[$rawField]);
            }

            $plans[] = $planRow;
        }

        $truncated = $scanTruncated || count($plans) > 20;
        if (count($plans) > 20) {
            $plans = array_slice($plans, 0, 20);
            $truncated = true;
        }

        return ['authorized' => true, 'plans' => $plans, 'truncated' => $truncated, 'retrieval_failed' => $retrievalFailed];
    }

    /**
     * Pure confined-disposition guard decision, evaluated against the locked
     * recording capability plus production assignment scope (Product and
     * both planned and actual machines; empty scope keeps its established
     * unrestricted meaning).
     *
     * @param array<string,mixed> $lockedEntry
     * @param array<string,mixed>|null $productionScope
     * @return array{allowed:bool,reason:string}
     */
    public static function dispositionGuardDecision(array $lockedEntry, ?array $productionScope, bool $capabilityAllowed, ?array $planRow = null): array
    {
        if (!$capabilityAllowed) {
            return ['allowed' => false, 'reason' => 'operator_disposition_capability_denied'];
        }
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_disposition_unauthorized'];
        }
        // The exact linked plan itself must be admitted: present, and in
        // organization/Product parity with the locked entry. A stored
        // planned-machine snapshot alone never substitutes for plan admission.
        $planId = (int)($lockedEntry['production_plan_id'] ?? 0);
        if ($planId <= 0 || !is_array($planRow)
            || (int)($planRow['id'] ?? 0) !== $planId
            || (int)($planRow['organization_id'] ?? 0) !== (int)($lockedEntry['organization_id'] ?? 0)
            || (int)($planRow['product_id'] ?? 0) !== (int)($lockedEntry['product_id'] ?? 0)) {
            return ['allowed' => false, 'reason' => 'operator_disposition_plan_not_admitted'];
        }
        $productId = (int)($lockedEntry['product_id'] ?? 0);
        $partIds = array_map('intval', (array)($productionScope['part_ids'] ?? []));
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_disposition_product_not_assigned'];
        }
        $machineIds = array_map('intval', (array)($productionScope['machine_ids'] ?? []));
        if ($machineIds !== []) {
            $actualMachineId = (int)($lockedEntry['machine_id'] ?? 0);
            if (!in_array($actualMachineId, $machineIds, true)) {
                return ['allowed' => false, 'reason' => 'operator_disposition_machine_not_assigned'];
            }
            $plannedMachineId = (int)($planRow['machine_id'] ?? $lockedEntry['planned_machine_id'] ?? 0);
            if ($plannedMachineId <= 0 || !in_array($plannedMachineId, $machineIds, true)) {
                return ['allowed' => false, 'reason' => 'operator_disposition_machine_not_assigned'];
            }
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Confined disposition facade (OH-MFG-DISPOSITION-CONTINUITY-01).
     * Establishes production assignment authority, the dedicated
     * disposition-recording capability, and persisted-organization
     * membership before delegating to the one authoritative append-only
     * disposition operation, which revalidates assignment against the
     * locked entry row inside its transaction. Quantity/category/reason
     * validation remains the disposition service's exact contract.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function recordOperatorDisposition(array $input, ?array $user): array
    {
        $entryId = self::normalizeOperatorId($input['production_entry_id'] ?? null);
        if ($entryId === null) {
            throw new \RuntimeException('operator_disposition_invalid_entry');
        }

        $productionScope = self::operatorScope($user);
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            throw new \RuntimeException('operator_disposition_unauthorized');
        }

        $capabilityAllowed = false;
        try {
            $capabilityAllowed = \App\Core\AclPolicy::can('manufacturing.disposition.record', $user);
        } catch (\Throwable) {
            $capabilityAllowed = false;
        }
        if (!$capabilityAllowed) {
            throw new \RuntimeException('operator_disposition_capability_denied');
        }

        $rawQcRef = $input['qc_entry_id'] ?? null;
        $qcEntryId = null;
        if ($rawQcRef !== null && $rawQcRef !== '' && $rawQcRef !== '0' && $rawQcRef !== 0) {
            $qcEntryId = self::normalizeOperatorId($rawQcRef);
            if ($qcEntryId === null) {
                return ['state' => 'rejected', 'reason' => 'invalid_qc_identity', 'disposition_id' => null];
            }
            $qcEvidenceAuthorized = false;
            try {
                $qcEvidenceAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
            } catch (\Throwable) {
                $qcEvidenceAuthorized = false;
            }
            if (!$qcEvidenceAuthorized) {
                return ['state' => 'rejected', 'reason' => 'operator_disposition_qc_not_authorized', 'disposition_id' => null];
            }
            // Referencing an inspection requires its independent evidence
            // authority; linkage alone does not confer it.
            $qcEvidenceAuthorized = false;
            try {
                $qcEvidenceAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
            } catch (\Throwable) {
                $qcEvidenceAuthorized = false;
            }
            if (!$qcEvidenceAuthorized) {
                return ['state' => 'rejected', 'reason' => 'operator_disposition_qc_not_authorized', 'disposition_id' => null];
            }
        }

        // Targeting read only: organization derivation for membership
        // resolution. The locked row inside the service transaction and
        // the guard remain authoritative.
        $targetRow = DB::fetchOne(
            'SELECT organization_id FROM production_entries WHERE id=? LIMIT 1',
            [$entryId]
        );
        $organizationId = is_array($targetRow) ? self::normalizeOperatorId($targetRow['organization_id'] ?? null) : null;
        if ($organizationId === null) {
            throw new \RuntimeException('operator_disposition_invalid_entry');
        }

        $membership = ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            throw new \RuntimeException('operator_disposition_not_member');
        }

        $guard = static function (array $lockedEntry) use ($productionScope, $capabilityAllowed): ?string {
            $planId = (int)($lockedEntry['production_plan_id'] ?? 0);
            $planRow = $planId > 0
                ? DB::fetchOne('SELECT id, organization_id, product_id, machine_id FROM production_plans WHERE id=? LIMIT 1', [$planId])
                : null;
            $decision = self::dispositionGuardDecision(
                $lockedEntry,
                $productionScope,
                $capabilityAllowed,
                is_array($planRow) ? $planRow : null
            );

            return $decision['allowed'] ? null : $decision['reason'];
        };

        return \Plugins\ProductionEntries\Services\ProductionDispositionService::record(
            $entryId,
            $qcEntryId,
            trim((string)($input['quantity'] ?? '')),
            trim((string)($input['disposition'] ?? '')),
            trim((string)($input['reason_code'] ?? '')),
            trim((string)($input['note'] ?? $input['notes'] ?? '')),
            (int)($user['id'] ?? 0),
            $membershipContext,
            $guard
        );
    }

    /** @return array{allowed:bool,reason:string} */
    public static function authorizeOperatorMutation(string $operation, int $recordId, string $newStatus, ?array $user): array
    {
        $scope = self::operatorScope($user);
        // Explicit governed action: submission is a workflow transition,
        // never an operational status target. The status path accepts only
        // operational targets (InProgress/Completed via canonical map).
        $isSubmit = strtolower(trim($operation)) === 'production_submit';
        $target = $isSubmit ? 'Planned' : self::canonicalOperatorStatus($newStatus);
        if ($scope === null || $scope['denied'] || !$scope['can_mutate']) {
            return ['allowed' => false, 'reason' => 'operator_production_unauthorized'];
        }
        if ((!$isSubmit && strtolower(trim($operation)) !== 'production_status') || $recordId <= 0 || $target === null) {
            return ['allowed' => false, 'reason' => 'operator_production_invalid_transition'];
        }

        [$productSql, $productParams] = self::scopeFilter('pp', 'product_id', $scope['part_ids']);
        [$machineSql, $machineParams] = self::scopeFilter('pp', 'machine_id', $scope['machine_ids']);
        $row = DB::fetchOne(
            "SELECT pp.id, pp.status, pp.approval_status, pp.locked_at, pp.product_id, pp.machine_id, pp.organization_id, pp.mold_revision_id
             FROM production_plans pp
             WHERE pp.id = ? AND {$productSql} AND {$machineSql} LIMIT 1",
            array_merge([$recordId], $productParams, $machineParams)
        );
        if (!is_array($row)) {
            return ['allowed' => false, 'reason' => 'operator_production_record_denied'];
        }
        // Positive organization ownership requires the caller's membership.
        // NULL-owned legacy plans keep their existing ordinary behavior.
        $planOrganizationId = (int)($row['organization_id'] ?? 0);
        if ($planOrganizationId > 0) {
            $membership = ProductOrganizationScope::resolve(
                $planOrganizationId,
                static fn (): ?array => $user
            );
            $membershipContext = $membership['context'] ?? null;
            if (($membership['allowed'] ?? false) !== true
                || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                || $membershipContext->organizationId() !== $planOrganizationId) {
                return ['allowed' => false, 'reason' => 'operator_production_record_denied'];
            }
        }
        if (trim((string)($row['locked_at'] ?? '')) !== '') {
            return ['allowed' => false, 'reason' => 'operator_production_record_locked'];
        }

        $current = strtolower(trim((string)($row['status'] ?? '')));
        if ($target === 'Planned') {
            // Governed submission: Draft (operationally and workflow-wise)
            // plus the registry submit permission. Execution goes through
            // WorkflowTransitionEngine in applyOperatorMutation.
            $allowed = $current === 'draft'
                && self::productionWorkflowState($row) === 'draft'
                && self::canSubmitProductionPlan($user);
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_production_transition_denied'];
        }
        if ($target === 'Hold') {
            // L-3A: operational hold of an in-progress run (reason
            // enforced at apply/route layer).
            $allowed = $current === 'inprogress'
                && self::canHoldProductionPlan($user);
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_production_transition_denied'];
        }
        if ($target === 'InProgress' && strtolower(trim($newStatus)) === 'resume') {
            $allowed = $current === 'hold'
                && self::canResumeProductionPlan($user);
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_production_transition_denied'];
        }
        if ($target === 'Cancelled') {
            // Pass 245: confined cancellation of unexecuted plans only.
            // Posted-output cancellation needs compensating-action rules
            // (decision packet) and stays denied here.
            if ($current === 'hold') {
                // L-2A: hold-then-cancel preserves posted output and
                // ledger history; quantities are never auto-reversed.
                $allowed = self::canCancelProductionPlan($user);
                return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_production_transition_denied'];
            }
            $allowed = in_array($current, ['draft', 'planned'], true)
                && self::canCancelProductionPlan($user);
            if ($allowed) {
                $entryCountRow = DB::fetchOne(
                    'SELECT COUNT(*) AS c FROM production_entries WHERE production_plan_id = ?',
                    [$recordId]
                ) ?: [];
                $allowed = (int)($entryCountRow['c'] ?? 0) === 0;
            }
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_production_transition_denied'];
        }
        $allowed = ($current === 'planned' && $target === 'InProgress')
            || ($current === 'inprogress' && $target === 'Completed');
        if (!$allowed) {
            return ['allowed' => false, 'reason' => 'operator_production_transition_denied'];
        }
        // Release gate (Pass 222): a revision-pinned plan cannot start
        // while mold setup is still open on its machine in its
        // organization. Unpinned plans are unaffected.
        if ($target === 'InProgress' && (int)($row['mold_revision_id'] ?? 0) > 0) {
            try {
                $openSetup = DB::fetchOne(
                    "SELECT id FROM machine_interventions
                     WHERE machine_id = ? AND organization_id = ? AND reason_code = 'mold_change' AND intervention_state = 'open'
                     LIMIT 1",
                    [(int)($row['machine_id'] ?? 0), $planOrganizationId]
                );
            } catch (\Throwable) {
                $openSetup = null;
            }
            if (is_array($openSetup)) {
                return ['allowed' => false, 'reason' => 'operator_production_setup_in_progress'];
            }
        }
        return ['allowed' => true, 'reason' => ''];
    }

    public static function applyOperatorMutation(int $recordId, string $newStatus, ?array $user, string $reason = ''): bool
    {
        $isSubmit = strtolower(trim($newStatus)) === 'submit';
        $decision = self::authorizeOperatorMutation($isSubmit ? 'production_submit' : 'production_status', $recordId, $newStatus, $user);
        if (!$decision['allowed']) {
            throw new \RuntimeException((string)$decision['reason']);
        }
        if ($isSubmit) {
            $result = \Plugins\Workflow\Services\WorkflowTransitionEngine::transition(
                \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_PRODUCTION_PLAN,
                $recordId,
                'submit',
                $user,
                '',
                ''
            );
            if (!($result['ok'] ?? false)) {
                throw new \RuntimeException((string)($result['message'] ?? 'operator_production_transition_denied'));
            }
            return true;
        }
        $canonicalTarget = self::canonicalOperatorStatus($newStatus) ?? $newStatus;
        $reason = trim($reason);
        if ($canonicalTarget === 'Completed') {
            // L-1A: short-close (cumulative produced below planned)
            // requires a recorded reason.
            $planRow = DB::fetchOne('SELECT planned_qty FROM production_plans WHERE id = ? LIMIT 1', [$recordId]) ?: [];
            $plannedQty = (float)($planRow['planned_qty'] ?? 0);
            $producedRow = DB::fetchOne(
                "SELECT COALESCE(SUM(produced_qty), 0) AS produced FROM production_entries WHERE production_plan_id = ? AND LOWER(COALESCE(status, '')) NOT IN ('cancelled', 'canceled')",
                [$recordId]
            ) ?: [];
            if ($plannedQty > 0 && (float)($producedRow['produced'] ?? 0) < $plannedQty && $reason === '') {
                throw new \RuntimeException('operator_production_short_close_reason_required');
            }
        }
        if (($canonicalTarget === 'Cancelled' || $canonicalTarget === 'Hold') && $reason === '') {
            throw new \RuntimeException('operator_production_reason_required');
        }
        return \Plugins\ProductionPlans\ProductionPlanService::quickStatusUpdate(
            $recordId,
            $canonicalTarget,
            EntityContext::fromUser($user),
            $reason
        );
    }

    /**
     * Edit an unsubmitted Draft or Planned plan in the operator
     * workspace. Only ordinary planning fields are writable
     * (plan_date, planned_qty, machine_id, notes); governance, ownership,
     * system-calculated and IPM-pinned fields are never accepted here.
     * Persistence goes through ProductionPlanService::update (store policy
     * + pinned-field guard + hooks), with lifecycle audit attribution and
     * coverage recalculation mirroring the administrative update.
     *
     * @param array<string,mixed> $input
     */
    public static function updateOperatorDraftPlan(int $recordId, array $input, ?array $user): bool
    {
        $scope = self::operatorScope($user);
        if ($scope === null || $scope['denied'] || !$scope['can_mutate']) {
            throw new \RuntimeException('operator_production_unauthorized');
        }

        [$productSql, $productParams] = self::scopeFilter('pp', 'product_id', $scope['part_ids']);
        [$machineSql, $machineParams] = self::scopeFilter('pp', 'machine_id', $scope['machine_ids']);
        // Transactional eligibility: row locked FOR UPDATE from re-read
        // through persistence so a concurrent governed submit/approve
        // cannot slip between validation and write within cooperating
        // writers that take the same lock (recording-service pattern).
        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('operator_production_transition_denied');
        }
        $editCommitted = false;
        try {
            $row = DB::fetchOne(
                "SELECT pp.id, pp.status, pp.approval_status, pp.locked_at, pp.organization_id, pp.product_id, pp.machine_id,
                    pp.mold_revision_id, pp.plan_date, pp.planned_qty, pp.notes
             FROM production_plans pp
             WHERE pp.id = ? AND {$productSql} AND {$machineSql} LIMIT 1 FOR UPDATE",
                array_merge([$recordId], $productParams, $machineParams)
            );
            if (!is_array($row)) {
                throw new \RuntimeException('operator_production_record_denied');
            }

            $planOrganizationId = (int)($row['organization_id'] ?? 0);
            if ($planOrganizationId > 0) {
                $membership = ProductOrganizationScope::resolve(
                    $planOrganizationId,
                    static fn (): ?array => $user
                );
                $membershipContext = $membership['context'] ?? null;
                if (($membership['allowed'] ?? false) !== true
                    || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    || $membershipContext->organizationId() !== $planOrganizationId) {
                    throw new \RuntimeException('operator_production_record_denied');
                }
            }

            $current = strtolower(trim((string)($row['status'] ?? '')));
            $workflowState = self::productionWorkflowState($row);
            $editableState = ($current === 'draft' && $workflowState === 'draft')
                || ($current === 'planned' && in_array($workflowState, ['draft', 'approved'], true));
            if (!$editableState
                || trim((string)($row['locked_at'] ?? '')) !== ''
                || (int)($row['mold_revision_id'] ?? 0) > 0) {
                throw new \RuntimeException('operator_production_transition_denied');
            }

            $planDateRaw = trim((string)($input['plan_date'] ?? ''));
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $planDateRaw);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $planDateRaw) {
                throw new \RuntimeException('operator_production_invalid_date');
            }

            $qtyRaw = $input['planned_qty'] ?? null;
            if (!is_numeric($qtyRaw)) {
                throw new \RuntimeException('operator_production_invalid_qty');
            }
            $plannedQty = round((float)$qtyRaw, 2);
            if ($plannedQty <= 0) {
                throw new \RuntimeException('operator_production_invalid_qty');
            }

            $machineId = self::normalizeOperatorId($input['machine_id'] ?? null);
            if ($machineId === null) {
                throw new \RuntimeException('operator_production_record_denied');
            }
            if ($machineId !== (int)($row['machine_id'] ?? 0)) {
                $machineDecision = self::authorizeOperatorCreate($machineId, (int)($row['product_id'] ?? 0), $user);
                if (!($machineDecision['allowed'] ?? false)) {
                    throw new \RuntimeException('operator_production_record_denied');
                }
            }

            $notesRaw = $input['notes'] ?? '';
            if (!is_scalar($notesRaw)) {
                throw new \RuntimeException('operator_production_invalid_qty');
            }
            $notes = mb_substr(trim((string)$notesRaw), 0, 1000);

            \App\Core\AuditLogService::ensureSchema();
            $updated = \Plugins\ProductionPlans\ProductionPlanService::update(
                $recordId,
                [
                    'plan_date' => $planDateRaw,
                    'planned_qty' => $plannedQty,
                    'machine_id' => $machineId,
                    'notes' => $notes,
                ],
                EntityContext::fromUser($user),
                $row
            );
            if (!$updated) {
                throw new \RuntimeException('operator_production_transition_denied');
            }
            if (!$db->commit()) {
                throw new \RuntimeException('operator_production_transition_denied');
            }
            $editCommitted = true;
        } catch (\Throwable $e) {
            if (!$editCommitted) {
                $db->rollback();
            }
            throw $e;
        }

        // Post-commit follow-ups must never flip a committed edit into a
        // reported failure; audit/recalc/handoff failures are logged.
        $after = DB::fetchOne('SELECT * FROM production_plans WHERE id = ? LIMIT 1', [$recordId]) ?: [];
        try {
            \App\Core\AuditLogService::logEvent(
                \Plugins\Workflow\Services\WorkflowPolicy::MODULE_PRODUCTION_PLAN,
                $recordId,
                \App\Core\AuditLogService::EVENT_LIFECYCLE,
                \App\Core\AuditLogService::ACTION_UPDATED,
                $user,
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'old_state' => (string)($row['status'] ?? ''),
                    'new_state' => (string)($after['status'] ?? ''),
                    'note' => 'Production plan draft updated.',
                    'diff' => \App\Core\AuditLogService::diffImportantFields($row, $after, ['plan_date', 'planned_qty', 'machine_id', 'notes']),
                    'metadata' => ['source' => 'operator_draft_edit'],
                ]
            );
        } catch (\Throwable $e) {
            error_log('updateOperatorDraftPlan audit: ' . $e->getMessage());
        }

        try {
            \Plugins\Coverage\Services\CoverageService::recalculateForProducts([(int)($row['product_id'] ?? 0)]);
        } catch (\Throwable $e) {
            error_log('updateOperatorDraftPlan coverage recalculation: ' . $e->getMessage());
        }
        try {
            \App\Core\HandoffEngine::syncProductionPlan($recordId);
        } catch (\Throwable $e) {
            error_log('updateOperatorDraftPlan handoff sync: ' . $e->getMessage());
        }

        return true;
    }

    /**
     * Admit one operator plan creation against assignment scope, exact
     * organization-owned machine/Product parity and membership.
     *
     * @param null|callable(int):array<string,mixed> $organizationScopeResolver
     * @return array{allowed:bool,reason:string,organization_id?:int}
     */
    public static function authorizeOperatorCreate(
        int $machineId,
        int $productId,
        ?array $user,
        ?callable $organizationScopeResolver = null
    ): array {
        $scope = self::operatorScope($user);
        if ($scope === null || $scope['denied'] || !$scope['can_mutate']) {
            return ['allowed' => false, 'reason' => 'operator_production_unauthorized'];
        }
        if ($machineId <= 0 || $productId <= 0
            || ($scope['machine_ids'] !== [] && !in_array($machineId, $scope['machine_ids'], true))
            || ($scope['part_ids'] !== [] && !in_array($productId, $scope['part_ids'], true))) {
            return ['allowed' => false, 'reason' => 'operator_production_record_denied'];
        }
        $machine = DB::fetchOne('SELECT id, organization_id FROM machines WHERE id = ? AND is_active = 1 LIMIT 1', [$machineId]);
        $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id = ? AND is_active = 1 LIMIT 1', [$productId]);
        if (!is_array($machine) || !is_array($product)) {
            return ['allowed' => false, 'reason' => 'operator_production_record_missing'];
        }
        $machineOrganizationId = (int)($machine['organization_id'] ?? 0);
        $productOrganizationId = (int)($product['organization_id'] ?? 0);
        if ($machineOrganizationId <= 0 || $productOrganizationId <= 0
            || $machineOrganizationId !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'operator_production_organization_denied'];
        }
        $membership = $organizationScopeResolver !== null
            ? $organizationScopeResolver($productOrganizationId)
            : ProductOrganizationScope::resolve(
                $productOrganizationId,
                static fn (): ?array => $user
            );
        $context = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'operator_production_organization_denied'];
        }

        return [
            'allowed' => true,
            'reason' => '',
            'organization_id' => $productOrganizationId,
        ];
    }

    /** @param array<string,mixed> $data */
    public static function createOperatorPlan(array $data, ?array $user): int
    {
        $machineId = (int)($data['machine_id'] ?? 0);
        $productId = (int)($data['product_id'] ?? 0);
        $decision = self::authorizeOperatorCreate($machineId, $productId, $user);
        if (!$decision['allowed']) {
            $reason = (string)$decision['reason'];
            throw new \RuntimeException(match ($reason) {
                'operator_production_unauthorized' => 'operator.production.error.unauthorized',
                'operator_production_record_denied' => 'operator.production.error.record_denied',
                'operator_production_record_missing' => 'operator.production.error.record_missing',
                'operator_production_organization_denied' => 'operator.production.error.organization_denied',
                default => 'operator.production.error.create_failed',
            });
        }

        $rawMoldId = $data['mold_id'] ?? null;
        $rawRevisionId = $data['mold_revision_id'] ?? null;
        $moldId = self::normalizeOperatorId($rawMoldId);
        $revisionId = self::normalizeOperatorId($rawRevisionId);
        $assumptions = $data['ipm_assumptions'] ?? null;
        $moldPresent = $rawMoldId !== null && $rawMoldId !== '';
        $revisionPresent = $rawRevisionId !== null && $rawRevisionId !== '';
        $revisionRequested = $moldPresent || $revisionPresent || $assumptions !== null;
        if ($revisionRequested && ($moldId === null || $revisionId === null)) {
            throw new \RuntimeException('operator.production.error.revision_incomplete');
        }

        $requestedSequence = self::normalizeOperatorId($data['sequence_no'] ?? null);
        if ($requestedSequence === null || $requestedSequence < 1) {
            $nextSequenceRow = DB::fetchOne(
                "SELECT COALESCE(MAX(sequence_no), 0) + 1 AS nxt FROM production_plans
                 WHERE machine_id = ? AND plan_date = ?
                   AND LOWER(COALESCE(status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')",
                [$machineId, (string)($data['plan_date'] ?? date('Y-m-d'))]
            ) ?: [];
            $requestedSequence = is_numeric($nextSequenceRow['nxt'] ?? null) ? (int)$nextSequenceRow['nxt'] : 1;
        }

        $planData = [
            'plan_date' => (string)($data['plan_date'] ?? date('Y-m-d')),
            'machine_id' => $machineId,
            'product_id' => $productId,
            'planned_qty' => (float)($data['planned_qty'] ?? 0),
            'sequence_no' => $requestedSequence,
            'runtime' => isset($data['runtime']) && is_numeric($data['runtime']) && (float)$data['runtime'] > 0 ? (float)$data['runtime'] : null,
            'status' => 'Planned',
            'plan_type' => 'Manual',
            'coverage_pct' => 0,
            'shortage_qty' => 0,
            'auto_created' => 0,
            'notes' => trim((string)($data['notes'] ?? '')),
            'added_by' => trim((string)($data['added_by'] ?? 'operator')),
        ];
        if ($revisionRequested) {
            // Organization is derived from the admitted Product/machine
            // pair above; caller-supplied organization is never trusted.
            $planData['organization_id'] = (int)($decision['organization_id'] ?? 0);
            $planData['mold_id'] = $moldId;
            $planData['mold_revision_id'] = $revisionId;
            if ($assumptions !== null) {
                $planData['ipm_assumptions'] = $assumptions;
            }
        }

        try {
            return \Plugins\ProductionPlans\ProductionPlanService::create(
                $planData,
                EntityContext::fromUser($user)
            );
        } catch (\Plugins\ProductionPlans\Services\RevisionAdmissionException) {
            throw new \RuntimeException('operator.production.error.revision_admission_failed');
        }
    }

    /** @return array{machine_ids:array<int,int>,part_ids:array<int,int>,denied:bool,can_mutate:bool}|null */
    /**
     * Expose the established operator assignment scope to owner adapters
     * (same contract as ProcessingOperationService::operatorReadScope).
     *
     * @return array<string,mixed>|null
     */
    /**
     * Pure exact dispatch-relationship admission
     * (OH-MFG-DISPATCH-CONTINUITY-01): every populated persisted
     * relationship on a DispatchEntry must agree with the admitted
     * upstream chain — Product, ProductionPlan, ProductionEntry, and
     * (where the caller holds QC evidence authority) QCEntry. A
     * legitimately absent optional reference is not a contradiction, but
     * a populated contradictory reference excludes the row, and at least
     * one exact anchor (the admitted entry or an admitted QC identity)
     * is required. Organization admission is inherited from the admitted
     * upstream entry, whose membership the projection has already proven;
     * dispatch rows carry no organization identity of their own. When QC
     * authority is absent, a populated QC reference is unverifiable and
     * the row is admissible only through its exact production link (the
     * QC identity itself is stripped by the caller).
     *
     * @param array<string,mixed> $row
     * @param array<int,int> $admittedQcIds
     */
    public static function dispatchRelationshipAdmitted(array $row, int $entryId, int $planId, int $productId, array $admittedQcIds, bool $qcAuthorized): bool
    {
        if ($entryId <= 0 || $productId <= 0 || (int)($row['product_id'] ?? 0) !== $productId) {
            return false;
        }
        $rowEntryId = (int)($row['production_entry_id'] ?? 0);
        $rowPlanId = (int)($row['production_plan_id'] ?? 0);
        $rowQcId = (int)($row['qc_entry_id'] ?? 0);
        if ($rowEntryId > 0 && $rowEntryId !== $entryId) {
            return false;
        }
        if ($rowPlanId > 0 && ($planId <= 0 || $rowPlanId !== $planId)) {
            return false;
        }
        $qcAnchor = false;
        if ($rowQcId > 0) {
            if (!$qcAuthorized) {
                if ($rowEntryId !== $entryId) {
                    return false;
                }
            } elseif (!in_array($rowQcId, $admittedQcIds, true)) {
                return false;
            } else {
                $qcAnchor = true;
            }
        }

        return $rowEntryId === $entryId || $qcAnchor;
    }

    /**
     * Exact-linked dispatch evidence for one admitted recorded entry
     * (OH-MFG-HANDOFF-CONTINUITY-01): a dispatch row qualifies only by its
     * persisted production_entry_id or persisted qc_entry_id against
     * independently admitted identities, with Product parity against the
     * admitted entry. Product/date/quantity proximity never qualifies a
     * row. A linked QC identity is disclosed only when that inspection is
     * itself admitted evidence for this entry; otherwise it is stripped
     * rather than presented as an exact relationship. Read-only: no
     * schema initialization; per-row tracking lookup failures degrade to
     * no tracking evidence for that row.
     *
     * @param array<string,mixed> $recordedEntry
     * @param array<int,int> $admittedQcIds
     * @return array<int,array<string,mixed>>
     */
    private static function exactDispatchEvidence(array $recordedEntry, array $admittedQcIds, bool $qcAuthorized): array
    {
        $entryId = (int)($recordedEntry['id'] ?? 0);
        $productId = (int)($recordedEntry['product_id'] ?? 0);
        if ($entryId <= 0 || $productId <= 0) {
            return [];
        }
        $admittedQcIds = array_values(array_unique(array_filter(
            array_map('intval', $admittedQcIds),
            static fn (int $id): bool => $id > 0
        )));
        $sql = 'SELECT d.id, d.dispatch_date, d.dispatch_status, d.dispatchable_qty, d.production_entry_id, d.production_plan_id, d.qc_entry_id, d.workflow_state, d.approval_status
                FROM dispatch_entries d
                WHERE d.product_id = ? AND (d.production_entry_id = ?';
        $params = [$productId, $entryId];
        if ($admittedQcIds !== []) {
            $sql .= ' OR d.qc_entry_id IN (' . implode(',', array_fill(0, count($admittedQcIds), '?')) . ')';
            array_push($params, ...$admittedQcIds);
        }
        $sql .= ') ORDER BY d.id DESC LIMIT 20';
        $rows = DB::fetchAll($sql, $params) ?: [];
        $planId = (int)($recordedEntry['production_plan_id'] ?? 0);
        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => self::dispatchRelationshipAdmitted($row, $entryId, $planId, $productId, $admittedQcIds, $qcAuthorized)
        ));
        foreach ($rows as &$row) {
            $linkedQcId = (int)($row['qc_entry_id'] ?? 0);
            if (!$qcAuthorized || !in_array($linkedQcId, $admittedQcIds, true)) {
                $row['qc_entry_id'] = null;
            }
            $row['tracking'] = null;
            if (class_exists(\Apps\Manufacturing\Services\HandoffBoardService::class, false)) {
                try {
                    $row['tracking'] = \Apps\Manufacturing\Services\HandoffBoardService::exactTracking(
                        'dispatch_entry',
                        (int)($row['id'] ?? 0),
                        'dispatch_to_completion'
                    );
                } catch (\Throwable) {
                    $row['tracking'] = null;
                }
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Confined exact dispatch context (OH-MFG-DISPATCH-CONTINUITY-01):
     * resolves strict dispatch_entry_id / production_entry_id /
     * qc_entry_id navigation inside the existing confined
     * Dispatch/Fulfillment workspace. Malformed identifiers are invalid
     * (never an unfiltered fallback); dispatch evidence requires
     * `dispatch_entries.leader.view`, an explicit QC context additionally
     * requires `qc_entries.leader.view`, and every disclosed row must
     * independently re-derive its upstream execution chain (Product,
     * plan, entry, QC parity), Product/machine assignment scope, and
     * persisted organization membership. Read-only: no schema
     * initialization and no writes. Distinguishes invalid / denied /
     * unavailable / ready (including an admitted empty result).
     *
     * @param array<string,mixed> $input
     * @return array{state:string,rows:array<int,array<string,mixed>>,return_plan_id:int}
     */
    public static function dispatchExactContext(array $input, ?array $user): array
    {
        $empty = static fn (string $state): array => ['state' => $state, 'rows' => [], 'return_plan_id' => 0];

        $hasDispatchId = array_key_exists('dispatch_entry_id', $input);
        $hasProductionId = array_key_exists('production_entry_id', $input);
        $hasQcId = array_key_exists('qc_entry_id', $input);
        if (!$hasDispatchId && !$hasProductionId && !$hasQcId) {
            return ['state' => 'none', 'rows' => [], 'return_plan_id' => 0];
        }
        $dispatchId = $hasDispatchId ? self::normalizeOperatorId($input['dispatch_entry_id']) : 0;
        $productionId = $hasProductionId ? self::normalizeOperatorId($input['production_entry_id']) : 0;
        $qcId = $hasQcId ? self::normalizeOperatorId($input['qc_entry_id']) : 0;
        if (($hasDispatchId && $dispatchId === null) || ($hasProductionId && $productionId === null) || ($hasQcId && $qcId === null)) {
            return $empty('invalid');
        }
        $dispatchId = (int)$dispatchId;
        $productionId = (int)$productionId;
        $qcId = (int)$qcId;

        $productionScope = self::operatorAssignmentScope($user);
        if (!is_array($productionScope) || !empty($productionScope['denied'])) {
            return $empty('denied');
        }
        if (!self::dispatchModuleAccessible($user)) {
            return $empty('denied');
        }

        $dispatchVisible = false;
        $qcVisible = false;
        $handoffVisible = false;
        try {
            $dispatchVisible = \App\Core\AclPolicy::canAny(['dispatch_entries.leader.view'], $user);
        } catch (\Throwable) {
            $dispatchVisible = false;
        }
        try {
            $qcVisible = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
        } catch (\Throwable) {
            $qcVisible = false;
        }
        try {
            $handoffVisible = \App\Core\AclPolicy::can('ops.handoff.view', $user);
        } catch (\Throwable) {
            $handoffVisible = false;
        }
        if (!$dispatchVisible || ($qcId > 0 && !$qcVisible)) {
            return $empty('denied');
        }
        if ($handoffVisible && !class_exists(\Apps\Manufacturing\Services\HandoffBoardService::class, false)) {
            require_once APP_ROOT . '/apps/Manufacturing/Services/HandoffBoardService.php';
        }

        $conditions = [];
        $params = [];
        if ($dispatchId > 0) {
            $conditions[] = 'd.id = ?';
            $params[] = $dispatchId;
        }
        if ($productionId > 0) {
            $conditions[] = '(d.production_entry_id = ? OR qx.production_entry_id = ?)';
            $params[] = $productionId;
            $params[] = $productionId;
        }
        if ($qcId > 0) {
            $conditions[] = 'd.qc_entry_id = ?';
            $params[] = $qcId;
        }
        $candidates = DB::fetchAll(
            'SELECT d.id, d.dispatch_date, d.product_id, d.production_entry_id, d.production_plan_id, d.qc_entry_id,
                    d.dispatchable_qty, d.dispatch_type, d.dispatch_status, d.workflow_state, d.approval_status, d.completion_status,
                    p.parts_name, p.parts_number
             FROM dispatch_entries d
             INNER JOIN products p ON p.id = d.product_id
             LEFT JOIN qc_entries qx ON qx.id = d.qc_entry_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY d.id DESC LIMIT 20',
            $params
        ) ?: [];

        $rows = [];
        $returnPlanId = 0;
        foreach ($candidates as $candidate) {
            $admitted = self::admitDispatchCandidate($candidate, $productionId, $qcId, $productionScope, $user);
            if ($admitted === null) {
                continue;
            }
            $tracking = null;
            if ($handoffVisible && class_exists(\Apps\Manufacturing\Services\HandoffBoardService::class, false)) {
                try {
                    $tracking = \Apps\Manufacturing\Services\HandoffBoardService::exactTracking(
                        'dispatch_entry',
                        (int)($candidate['id'] ?? 0),
                        'dispatch_to_completion'
                    );
                } catch (\Throwable) {
                    $tracking = null;
                }
            }
            $row = [
                'id' => (int)($candidate['id'] ?? 0),
                'dispatch_date' => (string)($candidate['dispatch_date'] ?? ''),
                'product_id' => (int)($candidate['product_id'] ?? 0),
                'parts_name' => (string)($candidate['parts_name'] ?? ''),
                'parts_number' => (string)($candidate['parts_number'] ?? ''),
                'production_entry_id' => (int)($candidate['production_entry_id'] ?? 0),
                'production_plan_id' => (int)($candidate['production_plan_id'] ?? 0),
                'qc_entry_id' => ($qcVisible && $admitted['qc_exact']) ? (int)($candidate['qc_entry_id'] ?? 0) : null,
                'derived_production_entry_id' => $admitted['entry_id'],
                'link_scope' => $admitted['link_scope'],
                'dispatchable_qty' => (string)($candidate['dispatchable_qty'] ?? ''),
                'dispatch_type' => (string)($candidate['dispatch_type'] ?? ''),
                'dispatch_status' => (string)($candidate['dispatch_status'] ?? ''),
                'workflow_state' => (string)($candidate['workflow_state'] ?? ''),
                'approval_status' => (string)($candidate['approval_status'] ?? ''),
                'completion_status' => (string)($candidate['completion_status'] ?? ''),
                'tracking' => $tracking,
            ];
            $releaseActions = [];
            foreach ([
                \Plugins\DispatchEntries\Services\DispatchReleaseAuthority::ACTION_RELEASE,
                \Plugins\DispatchEntries\Services\DispatchReleaseAuthority::ACTION_CLEAR,
                \Plugins\DispatchEntries\Services\DispatchReleaseAuthority::ACTION_SUSPEND,
                \Plugins\DispatchEntries\Services\DispatchReleaseAuthority::ACTION_CANCEL,
            ] as $releaseAction) {
                try {
                    $releaseDecision = \Plugins\DispatchEntries\Services\DispatchReleaseAuthority::authorize($row, $releaseAction, $user, $productionScope);
                    if (($releaseDecision['allowed'] ?? false) === true) {
                        $releaseActions[] = $releaseAction;
                    }
                } catch (\Throwable) {
                    // Unproven context offers no action.
                }
            }
            $row['release_actions'] = $releaseActions;
            $rows[] = $row;
            if ($returnPlanId <= 0) {
                $returnPlanId = $admitted['plan_id'];
            }
        }

        if ($rows === [] && $candidates !== []) {
            return $empty('denied');
        }
        if ($rows === [] && $candidates === [] && ($productionId > 0 || $qcId > 0)) {
            // An admitted empty collection requires admitted upstream
            // context; invalid, nonexistent, or unauthorized upstream
            // context is denied, never a valid empty result.
            $upstreamPlanId = self::admitDispatchUpstreamContext($productionId, $qcId, $productionScope, $user);
            if ($upstreamPlanId === null) {
                return $empty('denied');
            }
            $returnPlanId = $upstreamPlanId;
        }

        return ['state' => 'ready', 'rows' => $rows, 'return_plan_id' => $returnPlanId];
    }

    /**
     * Independent Dispatch module access for confined dispatch surfaces
     * (OH-MFG-DISPATCH-CONTINUITY-01 closeout): manufacturing assignment
     * plus the established platform module-eligibility contract for the
     * dispatch module. Production access or a visibility permission
     * alone never substitutes for module access.
     */
    public static function dispatchModuleAccessible(?array $user): bool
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
                && $policy->canAccessModule($user, 'dispatch');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Admit the upstream production/inspection context itself (used when
     * an exact collection is legitimately empty): the entry must exist,
     * its plan must agree on organization and Product, assignment scopes
     * must hold, and persisted organization membership must be proven.
     * An explicit QC context whose QC record does not chain to the entry
     * is not an exact upstream context. Returns the plan id, or null.
     *
     * @param array<string,mixed> $productionScope
     */
    private static function admitDispatchUpstreamContext(int $productionId, int $qcId, array $productionScope, ?array $user): ?int
    {
        $entryId = $productionId;
        if ($qcId > 0) {
            $qcRow = DB::fetchOne(
                'SELECT id, product_id, production_plan_id, production_entry_id FROM qc_entries WHERE id = ? LIMIT 1',
                [$qcId]
            );
            if (!is_array($qcRow)) {
                return null;
            }
            $qcEntryLinkId = (int)($qcRow['production_entry_id'] ?? 0);
            if ($qcEntryLinkId <= 0) {
                return null;
            }
            if ($entryId > 0 && $entryId !== $qcEntryLinkId) {
                return null;
            }
            $entryId = $qcEntryLinkId;
        }
        if ($entryId <= 0) {
            return 0;
        }

        $entry = DB::fetchOne(
            'SELECT id, organization_id, product_id, production_plan_id, machine_id FROM production_entries WHERE id = ? LIMIT 1',
            [$entryId]
        );
        if (!is_array($entry)) {
            return null;
        }
        $productId = (int)($entry['product_id'] ?? 0);
        $partIds = array_map('intval', (array)($productionScope['part_ids'] ?? []));
        if ($productId <= 0 || ($partIds !== [] && !in_array($productId, $partIds, true))) {
            return null;
        }
        if ($qcId > 0) {
            $qcRow = DB::fetchOne(
                'SELECT id, product_id, production_plan_id, production_entry_id FROM qc_entries WHERE id = ? LIMIT 1',
                [$qcId]
            );
            if (!is_array($qcRow) || (int)($qcRow['product_id'] ?? 0) !== $productId) {
                return null;
            }
        }
        $planId = (int)($entry['production_plan_id'] ?? 0);
        if ($planId <= 0) {
            return null;
        }
        $planRow = DB::fetchOne(
            'SELECT id, organization_id, product_id, machine_id FROM production_plans WHERE id = ? LIMIT 1',
            [$planId]
        );
        if (!is_array($planRow)
            || (int)($planRow['organization_id'] ?? 0) <= 0
            || (int)($planRow['organization_id'] ?? 0) !== (int)($entry['organization_id'] ?? 0)
            || (int)($planRow['product_id'] ?? 0) !== $productId) {
            return null;
        }
        $machineIds = array_map('intval', (array)($productionScope['machine_ids'] ?? []));
        if ($machineIds !== []) {
            if (!in_array((int)($entry['machine_id'] ?? 0), $machineIds, true)
                || !in_array((int)($planRow['machine_id'] ?? 0), $machineIds, true)) {
                return null;
            }
        }
        $organizationId = self::normalizeOperatorId($entry['organization_id'] ?? null);
        if ($organizationId === null) {
            return null;
        }
        $membership = ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            return null;
        }

        return $planId;
    }

    /**
     * Re-derive and verify one dispatch candidate's upstream execution
     * chain for the confined exact context. Returns the admitted entry/
     * plan/link scope, or null when any populated reference contradicts
     * the chain, assignment scope fails, or organization membership in
     * the persisted upstream organization cannot be proven.
     *
     * @param array<string,mixed> $row
     * @param array<string,mixed> $productionScope
     * @return array{entry_id:int,plan_id:int,link_scope:string}|null
     */
    private static function admitDispatchCandidate(array $row, int $contextProductionId, int $contextQcId, array $productionScope, ?array $user): ?array
    {
        $productId = (int)($row['product_id'] ?? 0);
        if ($productId <= 0) {
            return null;
        }
        $partIds = array_map('intval', (array)($productionScope['part_ids'] ?? []));
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return null;
        }

        $qcRow = null;
        $rowQcId = (int)($row['qc_entry_id'] ?? 0);
        if ($rowQcId > 0) {
            $qcRow = DB::fetchOne(
                'SELECT id, product_id, production_plan_id, production_entry_id FROM qc_entries WHERE id = ? LIMIT 1',
                [$rowQcId]
            );
            if (!is_array($qcRow) || (int)($qcRow['product_id'] ?? 0) !== $productId) {
                return null;
            }
        }

        $entryId = (int)($row['production_entry_id'] ?? 0);
        if ($entryId <= 0 && is_array($qcRow)) {
            $entryId = (int)($qcRow['production_entry_id'] ?? 0);
        }
        if ($entryId <= 0) {
            return null;
        }
        $entry = DB::fetchOne(
            'SELECT id, organization_id, product_id, production_plan_id, machine_id FROM production_entries WHERE id = ? LIMIT 1',
            [$entryId]
        );
        if (!is_array($entry) || (int)($entry['product_id'] ?? 0) !== $productId) {
            return null;
        }
        $planId = (int)($entry['production_plan_id'] ?? 0);
        if ($planId <= 0) {
            return null;
        }
        // The persisted plan is always established, regardless of
        // assignment restrictions: unrestricted scope must never mean
        // unrestricted record integrity.
        $planRow = DB::fetchOne(
            'SELECT id, organization_id, product_id, machine_id FROM production_plans WHERE id = ? LIMIT 1',
            [$planId]
        );
        if (!is_array($planRow)
            || (int)($planRow['organization_id'] ?? 0) <= 0
            || (int)($planRow['organization_id'] ?? 0) !== (int)($entry['organization_id'] ?? 0)
            || (int)($planRow['product_id'] ?? 0) !== $productId
            || (int)($planRow['product_id'] ?? 0) !== (int)($entry['product_id'] ?? 0)) {
            return null;
        }
        if (is_array($qcRow)) {
            $qcEntryLinkId = (int)($qcRow['production_entry_id'] ?? 0);
            if ($qcEntryLinkId > 0 && $qcEntryLinkId !== $entryId) {
                return null;
            }
            $qcPlanId = (int)($qcRow['production_plan_id'] ?? 0);
            if ($qcPlanId > 0 && $qcPlanId !== $planId) {
                return null;
            }
        }
        $rowPlanId = (int)($row['production_plan_id'] ?? 0);
        if ($rowPlanId > 0 && $rowPlanId !== $planId) {
            return null;
        }
        if ($contextProductionId > 0 && $entryId !== $contextProductionId) {
            return null;
        }
        if ($contextQcId > 0 && $rowQcId !== $contextQcId) {
            return null;
        }

        $machineIds = array_map('intval', (array)($productionScope['machine_ids'] ?? []));
        if ($machineIds !== []) {
            if (!in_array((int)($entry['machine_id'] ?? 0), $machineIds, true)) {
                return null;
            }
            if (!in_array((int)($planRow['machine_id'] ?? 0), $machineIds, true)) {
                return null;
            }
        }

        $organizationId = self::normalizeOperatorId($entry['organization_id'] ?? null);
        if ($organizationId === null) {
            return null;
        }
        $membership = ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            return null;
        }

        // A populated QC reference is exact only when that QC record
        // itself chains to the admitted entry; an unlinked contextual QC
        // reference beside an exact production link stays incomplete
        // evidence and is never promoted to an exact QC relationship.
        $qcExact = $rowQcId > 0 && is_array($qcRow) && (int)($qcRow['production_entry_id'] ?? 0) === $entryId;
        $linkScope = ((int)($row['production_entry_id'] ?? 0) > 0 && $qcExact)
            ? 'exact_both'
            : ($qcExact ? 'exact_qc' : 'exact_production');

        return ['entry_id' => $entryId, 'plan_id' => $planId, 'link_scope' => $linkScope, 'qc_exact' => $qcExact];
    }

    public static function operatorAssignmentScope(?array $user): ?array
    {
        return self::operatorScope($user);
    }

    private static function operatorScope(?array $user): ?array
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0
            || !function_exists('platform_user_context_contract')
            || !function_exists('platform_user_access_policy_contract')) {
            return null;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $apps = array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['active_assigned_apps'] ?? $context['assigned_apps'] ?? []));
            $policy = platform_user_access_policy_contract();
            if (!in_array('manufacturing', $apps, true) || !$policy->isAppEnabled('manufacturing') || !$policy->canAccessModule($user, 'production')) {
                return null;
            }
            $rawScope = (array)($context['scope'] ?? []);
            foreach (['machine_ids', 'part_ids'] as $key) {
                if (!array_key_exists($key, $rawScope) || !is_array($rawScope[$key])) {
                    return null;
                }
            }
            $denied = false;
            $out = [];
            foreach (['machine_ids', 'part_ids'] as $key) {
                $raw = $rawScope[$key];
                if (count($raw) === 1 && (($raw[0] ?? null) === -1 || (string)($raw[0] ?? '') === '-1')) {
                    $denied = true;
                    $out[$key] = [];
                    continue;
                }
                if (in_array(-1, $raw, true) || in_array('-1', array_map('strval', $raw), true)) {
                    return null;
                }
                $values = [];
                foreach ($raw as $value) {
                    if (is_int($value) && $value > 0) {
                        $values[] = $value;
                    } elseif (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
                        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        if ($parsed === false) {
                            return null;
                        }
                        $values[] = (int)$parsed;
                    } else {
                        return null;
                    }
                }
                $out[$key] = array_values(array_unique($values));
                sort($out[$key]);
            }
            return [
                'machine_ids' => $out['machine_ids'],
                'part_ids' => $out['part_ids'],
                'denied' => $denied,
                'can_mutate' => self::canMutateFromAssignmentContext($context),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Actor-level mutation authority for presentation gating. Record-level
     * admission (authorizeOperatorCreate) remains authoritative per record.
     */
    public static function operatorCanMutate(?array $user): bool
    {
        $scope = self::operatorScope($user);
        return $scope !== null && !$scope['denied'] && !empty($scope['can_mutate']);
    }

    /**
     * Capability grant plus explicit assignment, independent of record scope.
     * Record admission is applied by the caller against the admitted entry.
     */
    private static function canPrepareDispatchDraft(?array $user): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return false;
        }
        $context = platform_user_context_contract()->resolveUserContext($user);
        return \App\Core\AclPolicy::can(\Plugins\DispatchEntries\Services\DispatchPreparationService::CAP_DRAFT, $user)
            && \Plugins\ProductionEntries\Services\ProductionEntryAuthority::explicitlyGranted($context, \Plugins\DispatchEntries\Services\DispatchPreparationService::CAP_DRAFT);
    }

    private static function canMutateFromAssignmentContext(array $context): bool
    {
        $profiles = array_values(array_filter(array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['access_profiles'] ?? []))));
        $roles = array_values(array_filter(array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['app_roles'] ?? []))));
        $duties = $context['duty_codes'] ?? [];
        $duties = is_string($duties) ? (preg_split('/\s*,\s*/', strtolower(trim($duties))) ?: []) : array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)$duties);
        if (array_intersect(['readonly_observer', 'read_only', 'display', 'materials_readonly'], array_merge($profiles, $roles, $duties)) !== []) {
            return false;
        }
        foreach (['authority_role', 'account_class'] as $field) {
            if (array_key_exists($field, $context) && !is_string($context[$field])) {
                return false;
            }
        }
        if (in_array(strtolower(trim((string)($context['authority_role'] ?? ''))), ['tv_display'], true)) {
            return false;
        }
        if ($profiles === []) {
            return false;
        }
        return array_intersect(['production_operations', 'production_coordination', 'manufacturing_planning', 'manufacturing_admin'], $profiles) !== []
            || array_intersect(['production_leader'], $roles) !== [];
    }

    /**
     * Authority-filtered lifecycle actions for one recorded entry.
     *
     * @param array<string,mixed> $entry
     * @param array<string,mixed>|null $user
     * @param array<string,mixed> $scope
     * @return array<int,array{target:string,capability:string}>
     */
    private static function entryLifecycleActions(array $entry, ?array $user, array $scope): array
    {
        $actions = [];
        foreach ((new \App\Core\EntityWorkflowGuard())->getAllowedTransitions('ProductionEntry', (string)($entry['status'] ?? '')) as $target) {
            $decision = \Plugins\ProductionEntries\Services\ProductionEntryAuthority::authorizeTransition($entry, (string)$target, $user, $scope);
            if (($decision['allowed'] ?? false) === true) {
                $actions[] = ['target' => (string)$target, 'capability' => (string)($decision['capability'] ?? '')];
            }
        }
        return $actions;
    }

    /** @return array{0:string,1:array<int,int>} */
    private static function scopeFilter(string $alias, string $column, array $ids): array
    {
        if ($ids === []) {
            return ['1=1', []];
        }
        $qualified = $alias !== '' ? $alias . '.' : '';
        return [$qualified . $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
    }

    private static function canonicalOperatorStatus(string $status): ?string
    {
        return match (strtolower(trim($status))) {
            'inprogress' => 'InProgress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'hold' => 'Hold',
            'resume' => 'InProgress',
            default => null,
        };
    }

    /**
     * Legacy-derived workflow state for a production plan row, mirroring
     * WorkflowTransitionEngine::currentState fallback (workflow_state when
     * present takes precedence there; approval_status is kept in sync by
     * the engine compatibility fields).
     *
     * @param array<string,mixed> $row
     */
    private static function productionWorkflowState(array $row): string
    {
        $workflowState = strtolower(trim((string)($row['workflow_state'] ?? '')));
        if ($workflowState !== '') {
            return $workflowState;
        }
        $approval = \Plugins\Workflow\Services\WorkflowPolicy::normalizeApprovalStatus(
            (string)($row['approval_status'] ?? ''),
            \Plugins\Workflow\Services\WorkflowPolicy::APPROVAL_DRAFT
        );
        return match ($approval) {
            \Plugins\Workflow\Services\WorkflowPolicy::APPROVAL_PENDING => 'submitted',
            \Plugins\Workflow\Services\WorkflowPolicy::APPROVAL_APPROVED => 'approved',
            \Plugins\Workflow\Services\WorkflowPolicy::APPROVAL_REJECTED => 'rejected',
            \Plugins\Workflow\Services\WorkflowPolicy::APPROVAL_REOPENED => 'reopened',
            default => 'draft',
        };
    }

    private static function canCancelProductionPlan(?array $user): bool
    {
        try {
            return \App\Core\AclPolicy::can('workflow.production_plan.cancel', $user);
        } catch (\Throwable) {
            return false;
        }
    }

    private static function canHoldProductionPlan(?array $user): bool
    {
        try {
            return \App\Core\AclPolicy::can('workflow.production_plan.hold', $user);
        } catch (\Throwable) {
            return false;
        }
    }

    private static function canResumeProductionPlan(?array $user): bool
    {
        try {
            return \App\Core\AclPolicy::can('workflow.production_plan.resume', $user);
        } catch (\Throwable) {
            return false;
        }
    }

    private static function canSubmitProductionPlan(?array $user): bool
    {
        try {
            return \App\Core\AclPolicy::can('workflow.production_plan.submit', $user);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public static function build(string $date, int $machineId = 0, ?array $user = null, int $productionPlanId = 0): array
    {
        $today = date('Y-m-d');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $today;
        $scope = self::scopeForUser($user);

        $rows = self::productionRows($date, $machineId, $scope['machine_ids'], $scope['part_ids'], $productionPlanId);
        $machines = self::machines($scope['machine_ids']);

        $demandMap = DemandExecutionService::productionDemandMapByDate($date);
        $stageMap = StageTransitionService::computeForDate($date);
        $materialPlanningMap = self::materialPlanningMap();
        $materialLinkMap = self::materialLinksByProduct(array_map(static fn (array $row): int => (int)($row['product_id'] ?? 0), $rows));

        $enriched = [];
        $machineLanes = [];
        $materialAlerts = [];
        $materialStatusParts = [];
        $releaseWatch = [];
        $summary = [
            'planned_rows' => 0,
            'target_qty' => 0.0,
            'good_qty' => 0.0,
            'remaining_qty' => 0.0,
            'planned_part_changes' => 0,
            'blocked_rows' => 0,
            'material_pressure_rows' => 0,
            'space_pressure_rows' => 0,
            'release_pressure_rows' => 0,
        ];

        $prevByMachine = [];
        foreach ($rows as $row) {
            $productId = (int)($row['product_id'] ?? 0);
            $machineKey = (int)($row['machine_id'] ?? 0);
            $plannedQty = (float)($row['planned_qty'] ?? 0);
            $goodQty = (float)($row['good_qty'] ?? 0);
            $remainingQty = max(0.0, round($plannedQty - $goodQty, 2));
            $demand = $demandMap[$productId] ?? [];
            $stage = $stageMap[$productId] ?? [];
            $linkedMaterials = $materialLinkMap[$productId] ?? [];
            $partChanged = isset($prevByMachine[$machineKey]) && (int)$prevByMachine[$machineKey] !== $productId;
            $prevByMachine[$machineKey] = $productId;

            $materialState = self::materialStateForProduct($linkedMaterials, $materialPlanningMap);
            $workflowState = self::workflowStateForRow($stage, $demand, $row, $remainingQty, $materialState);
            $sequenceAction = self::sequenceActionForRow($workflowState, $materialState, $row, $remainingQty, $partChanged);

            $row['remaining_qty'] = $remainingQty;
            $row['progress_pct'] = $plannedQty > 0 ? round(min(100, ($goodQty / $plannedQty) * 100), 1) : 0.0;
            $row['demand_execution'] = $demand;
            $row['stage_readiness'] = $stage;
            $row['part_changed'] = $partChanged;
            $row['material_state'] = $materialState;
            $row['workflow_state'] = $workflowState;
            $row['sequence_action'] = $sequenceAction;
            $row['linked_materials'] = $linkedMaterials;
            $row['material_ready'] = empty($materialState['is_pressure']);
            $enriched[] = $row;

            $summary['planned_rows']++;
            $summary['target_qty'] += $plannedQty;
            $summary['good_qty'] += $goodQty;
            $summary['remaining_qty'] += $remainingQty;
            if ($partChanged) {
                $summary['planned_part_changes']++;
            }
            if (!empty($workflowState['is_blocked'])) {
                $summary['blocked_rows']++;
            }
            if (!empty($materialState['is_pressure'])) {
                $summary['material_pressure_rows']++;
            }
            if (!empty($materialState['has_space_risk'])) {
                $summary['space_pressure_rows']++;
            }
            if (!empty($workflowState['needs_release_attention'])) {
                $summary['release_pressure_rows']++;
            }

            if (!isset($machineLanes[$machineKey])) {
                $machineLanes[$machineKey] = [
                    'machine_id' => $machineKey,
                    'machine_no' => (string)($row['machine_no'] ?? '-'),
                    'machine_name' => (string)($row['machine_name'] ?? '-'),
                    'rows' => 0,
                    'target_qty' => 0.0,
                    'good_qty' => 0.0,
                    'remaining_qty' => 0.0,
                    'changeovers' => 0,
                    'blocked_rows' => 0,
                    'material_pressure_rows' => 0,
                    'release_pressure_rows' => 0,
                    'parts' => [],
                ];
            }

            $machineLanes[$machineKey]['rows']++;
            $machineLanes[$machineKey]['target_qty'] += $plannedQty;
            $machineLanes[$machineKey]['good_qty'] += $goodQty;
            $machineLanes[$machineKey]['remaining_qty'] += $remainingQty;
            if ($partChanged) {
                $machineLanes[$machineKey]['changeovers']++;
            }
            if (!empty($workflowState['is_blocked'])) {
                $machineLanes[$machineKey]['blocked_rows']++;
            }
            if (!empty($materialState['is_pressure'])) {
                $machineLanes[$machineKey]['material_pressure_rows']++;
            }
            if (!empty($workflowState['needs_release_attention'])) {
                $machineLanes[$machineKey]['release_pressure_rows']++;
            }
            $machineLanes[$machineKey]['parts'][(string)($row['parts_number'] ?? '')] = (string)($row['parts_name'] ?? '-');
            $materialStatusParts[$productId] = [
                'product_id' => $productId,
                'part_name' => (string)($row['parts_name'] ?? '-'),
                'part_number' => (string)($row['parts_number'] ?? ''),
                'machine_id' => $machineKey,
                'machine_no' => (string)($row['machine_no'] ?? '-'),
                'material_ready' => empty($materialState['is_pressure']),
                'coverage_status' => (string)($materialState['top_status'] ?? 'Balanced'),
                'has_delayed_inbound' => !empty($materialState['has_delayed_inbound']) || !empty($materialState['late_incoming_risk']),
                'late_incoming_risk' => !empty($materialState['has_delayed_inbound']) || !empty($materialState['late_incoming_risk']),
            ];

            foreach ($linkedMaterials as $linkedMaterial) {
                $materialId = (int)($linkedMaterial['material_id'] ?? 0);
                $planning = $materialPlanningMap[$materialId] ?? null;
                if (!is_array($planning)) {
                    continue;
                }
                $coverageStatus = (string)($planning['coverage_status'] ?? 'Balanced');
                $lateIncoming = !empty($planning['has_delayed_inbound']) || !empty($planning['late_incoming_risk']);
                $spaceRisk = strtolower($coverageStatus) === 'overflow risk';
                $attention = in_array($coverageStatus, ['Critical', 'Low', 'Overflow Risk'], true) || $lateIncoming;
                if (!$attention) {
                    continue;
                }
                if (!isset($materialAlerts[$materialId])) {
                    $materialAlerts[$materialId] = [
                        'material_id' => $materialId,
                        'material_code' => (string)($planning['material_code'] ?? $linkedMaterial['material_code'] ?? ''),
                        'material_name' => (string)($planning['material_name'] ?? $linkedMaterial['material_name'] ?? ''),
                        'coverage_status' => $coverageStatus,
                        'has_delayed_inbound' => $lateIncoming,
                        'late_incoming_risk' => $lateIncoming,
                        'recommended_action' => (string)($planning['recommended_action'] ?? ''),
                        'net_need_qty' => (float)($planning['net_need_30_qty'] ?? 0),
                        'projected_available_qty' => (float)($planning['projected_available_30_qty'] ?? 0),
                        'max_storage_qty' => (float)($planning['effective_storage_capacity_qty'] ?? 0),
                        'affected_parts' => [],
                        'space_risk' => $spaceRisk,
                    ];
                }
                $materialAlerts[$materialId]['affected_parts'][$productId] = (string)($row['parts_name'] ?? '-') . ' (' . (string)($row['parts_number'] ?? '-') . ')';
            }

            if (!empty($workflowState['needs_release_attention']) || !empty($workflowState['is_blocked']) || !empty($materialState['is_pressure'])) {
                $releaseWatch[] = $row;
            }
        }

        $machineLanes = array_values(array_map(static function (array $lane): array {
            $lane['parts'] = array_values(array_map(
                static fn (string $number, string $name): string => trim($name . ' (' . $number . ')'),
                array_keys($lane['parts']),
                array_values($lane['parts'])
            ));
            $lane['progress_pct'] = $lane['target_qty'] > 0 ? round(min(100, ($lane['good_qty'] / $lane['target_qty']) * 100), 1) : 0.0;
            return $lane;
        }, $machineLanes));

        usort($machineLanes, static function (array $a, array $b): int {
            return strcmp((string)($a['machine_no'] ?? ''), (string)($b['machine_no'] ?? ''));
        });

        usort($releaseWatch, static function (array $a, array $b): int {
            return
                ((int)!empty($b['workflow_state']['is_blocked']) <=> (int)!empty($a['workflow_state']['is_blocked']))
                ?: ((int)!empty($b['material_state']['has_critical']) <=> (int)!empty($a['material_state']['has_critical']))
                ?: (((float)($b['remaining_qty'] ?? 0)) <=> ((float)($a['remaining_qty'] ?? 0)));
        });

        usort($materialAlerts, static function (array $a, array $b): int {
            $weight = static function (array $row): int {
                return match ((string)($row['coverage_status'] ?? 'Balanced')) {
                    'Critical' => 4,
                    'Overflow Risk' => 3,
                    'Low' => 2,
                    'High' => 1,
                    default => 0,
                };
            };
            return $weight($b) <=> $weight($a);
        });

        return [
            'today' => $today,
            'date' => $date,
            'machine_id' => $machineId,
            'production_plan_id' => $productionPlanId > 0 ? $productionPlanId : 0,
            'plan_filter_invalid' => $productionPlanId < 0,
            'machines' => $machines,
            'rows' => $enriched,
            'machine_lanes' => $machineLanes,
            'summary' => $summary,
            'material_status_parts' => array_values($materialStatusParts),
            'material_alerts' => array_values($materialAlerts),
            'storage_alerts' => array_values(array_filter($materialAlerts, static fn (array $row): bool => !empty($row['space_risk']))),
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function productionRows(string $date, int $machineId, array $scopeMachineIds = [], array $scopePartIds = [], int $productionPlanId = 0): array
    {
        $cond = 'pp.plan_date = ?';
        $params = [$date];
        if ($machineId > 0) {
            $cond .= ' AND pp.machine_id = ?';
            $params[] = $machineId;
        }
        if ($productionPlanId < 0) {
            // Malformed explicit plan filter: fail closed, never unrestricted.
            $cond .= ' AND 1=0';
        } elseif ($productionPlanId > 0) {
            $cond .= ' AND pp.id = ?';
            $params[] = $productionPlanId;
        }
        if ($scopeMachineIds !== []) {
            $ph = implode(',', array_fill(0, count($scopeMachineIds), '?'));
            $cond .= " AND pp.machine_id IN ({$ph})";
            foreach ($scopeMachineIds as $scopeMachineId) {
                $params[] = $scopeMachineId;
            }
        }
        if ($scopePartIds !== []) {
            $ph = implode(',', array_fill(0, count($scopePartIds), '?'));
            $cond .= " AND pp.product_id IN ({$ph})";
            foreach ($scopePartIds as $scopePartId) {
                $params[] = $scopePartId;
            }
        }

        return DB::fetchAll(
            "SELECT
                pp.id, pp.plan_date, pp.planned_qty, pp.sequence_no, pp.runtime, pp.status, pp.notes,
                m.id AS machine_id, m.machine_no, m.machine_name, m.section,
                p.id AS product_id, p.parts_name, p.parts_number, p.model, p.cycle_time,
                p.requires_ipm_qc, p.requires_assembly, p.dispatch_as_is, p.fulfillment_mode,
                COALESCE(pe_agg.produced_qty, 0) AS produced_qty,
                COALESCE(pe_agg.good_qty, 0) AS good_qty,
                COALESCE(pe_agg.rejected_qty, 0) AS rejected_qty
            FROM production_plans pp
            INNER JOIN machines m ON m.id = pp.machine_id
            INNER JOIN products p ON p.id = pp.product_id
            LEFT JOIN (
                SELECT machine_id, product_id, production_date,
                       SUM(produced_qty) AS produced_qty,
                       SUM(good_qty) AS good_qty,
                       SUM(rejected_qty) AS rejected_qty
                FROM production_entries
                WHERE production_date = ?
                GROUP BY machine_id, product_id, production_date
            ) pe_agg ON pe_agg.machine_id = pp.machine_id
                     AND pe_agg.product_id = pp.product_id
                     AND pe_agg.production_date = pp.plan_date
            WHERE {$cond}
            ORDER BY m.machine_no ASC, pp.sequence_no ASC, pp.id ASC",
            array_merge([$date], $params)
        );
    }

    /**
     * @param array<int,int> $scopeMachineIds
     * @return array<int,array<string,mixed>>
     */
    private static function machines(array $scopeMachineIds = []): array
    {
        $sql = 'SELECT id, machine_no, machine_name FROM machines WHERE is_active=1';
        $params = [];
        if ($scopeMachineIds !== []) {
            $ph = implode(',', array_fill(0, count($scopeMachineIds), '?'));
            $sql .= " AND id IN ({$ph})";
            $params = $scopeMachineIds;
        }
        $sql .= ' ORDER BY machine_no ASC';

        return DB::fetchAll($sql, $params);
    }

    /**
     * @return array{machine_ids:array<int,int>,part_ids:array<int,int>}
     */
    private static function scopeForUser(?array $user): array
    {
        if (!$user) {
            return ['machine_ids' => [], 'part_ids' => []];
        }

        $context = platform_user_context_contract()->resolveUserContext($user);
        return [
            'machine_ids' => array_values(array_filter(array_map('intval', (array)($context['scope']['machine_ids'] ?? [])), static fn (int $id): bool => $id > 0)),
            'part_ids' => array_values(array_filter(array_map('intval', (array)($context['scope']['part_ids'] ?? [])), static fn (int $id): bool => $id > 0)),
        ];
    }

    /**
     * @param array<int,int> $productIds
     * @return array<int,array<int,array<string,mixed>>>
     */
    private static function materialLinksByProduct(array $productIds): array
    {
        $productIds = array_values(array_filter(array_unique(array_map('intval', $productIds)), static fn (int $id): bool => $id > 0));
        if ($productIds === []) {
            return [];
        }

        $ph = implode(',', array_fill(0, count($productIds), '?'));
        try {
            $rows = DB::fetchAll(
                "SELECT pm.product_id, pm.material_id, pm.usage_qty, pm.scrap_pct, m.material_code, m.material_name, m.storage_location
                 FROM part_material_map pm
                 INNER JOIN materials m ON m.id = pm.material_id
                 WHERE pm.is_active = 1 AND m.is_active = 1 AND pm.product_id IN ({$ph})
                 ORDER BY pm.product_id ASC, pm.sequence_no ASC, m.material_name ASC",
                $productIds
            );
        } catch (\Throwable $e) {
            return [];
        }

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['product_id']][] = $row;
        }
        return $map;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function materialPlanningMap(): array
    {
        $serviceClass = '\\Plugins\\MaterialManagement\\Services\\MaterialManagementService';
        $schemaPath = APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
        $servicePath = APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';

        if (!class_exists($serviceClass)) {
            if (is_file($schemaPath)) {
                require_once $schemaPath;
            }
            if (is_file($servicePath)) {
                require_once $servicePath;
            }
        }

        if (!class_exists($serviceClass) || !method_exists($serviceClass, 'planningRows')) {
            return [];
        }

        $rows = $serviceClass::planningRows();
        $map = [];
        foreach ((array)$rows as $row) {
            $map[(int)($row['material_id'] ?? 0)] = (array)$row;
        }
        return $map;
    }

    /**
     * @param array<int,array<string,mixed>> $linkedMaterials
     * @param array<int,array<string,mixed>> $planningMap
     * @return array<string,mixed>
     */
    private static function materialStateForProduct(array $linkedMaterials, array $planningMap): array
    {
        $statusWeight = static function (string $status): int {
            return match ($status) {
                'Critical' => 4,
                'Overflow Risk' => 3,
                'Low' => 2,
                'High' => 1,
                default => 0,
            };
        };

        $topStatus = 'Balanced';
        $topAction = 'Stable';
        $topMaterial = '-';
        $hasCritical = false;
        $hasPressure = false;
        $hasSpaceRisk = false;
        $hasLateIncoming = false;

        foreach ($linkedMaterials as $material) {
            $planning = $planningMap[(int)($material['material_id'] ?? 0)] ?? null;
            if (!is_array($planning)) {
                continue;
            }
            $status = (string)($planning['coverage_status'] ?? 'Balanced');
            if ($statusWeight($status) > $statusWeight($topStatus)) {
                $topStatus = $status;
                $topAction = (string)($planning['recommended_action'] ?? 'Review');
                $topMaterial = (string)($planning['material_name'] ?? $material['material_name'] ?? '-');
            }
            if (in_array($status, ['Critical', 'Low', 'Overflow Risk'], true)) {
                $hasPressure = true;
            }
            if ($status === 'Critical') {
                $hasCritical = true;
            }
            if ($status === 'Overflow Risk') {
                $hasSpaceRisk = true;
            }
            if (!empty($planning['has_delayed_inbound']) || !empty($planning['late_incoming_risk'])) {
                $hasLateIncoming = true;
                $hasPressure = true;
            }
        }

        return [
            'top_status' => $topStatus,
            'top_action' => $topAction,
            'top_material' => $topMaterial,
            'has_critical' => $hasCritical,
            'is_pressure' => $hasPressure,
            'has_space_risk' => $hasSpaceRisk,
            'has_delayed_inbound' => $hasLateIncoming,
            'late_incoming_risk' => $hasLateIncoming,
        ];
    }

    /**
     * @param array<string,mixed> $stage
     * @param array<string,mixed> $demand
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function workflowStateForRow(array $stage, array $demand, array $row, float $remainingQty, array $materialState): array
    {
        $nextStage = (string)($stage['next_stage'] ?? '');
        $blockReasons = (array)($stage['block_reasons'] ?? $demand['blocked_reasons'] ?? []);
        $canReleaseTo = array_map('strval', (array)($stage['can_release_to'] ?? []));
        $blocked = !empty($blockReasons) || !empty($demand['blocked']);

        $note = 'Keep line running to current plan.';
        if ($blocked) {
            $note = (string)($blockReasons[0] ?? 'Resolve upstream block before pushing output.');
        } elseif ($materialState['has_space_risk'] ?? false) {
            $note = 'Protect floor space before adding more output.';
        } elseif ($materialState['has_critical'] ?? false) {
            $note = 'Protect scarce material and avoid wasteful changeover.';
        } elseif ($nextStage === 'assembly') {
            $note = 'Build to what assembly can absorb cleanly.';
        } elseif ($nextStage === 'qc') {
            $note = 'Sequence output to match QC pull capacity.';
        } elseif ($nextStage === 'dispatch') {
            $note = 'Push only what can move to dispatch without floor pileup.';
        }

        return [
            'next_stage' => $nextStage !== '' ? ucfirst($nextStage) : 'Production',
            'can_release' => $canReleaseTo,
            'is_blocked' => $blocked,
            'needs_release_attention' => !$blocked && $remainingQty > 0 && in_array($nextStage, ['assembly', 'qc', 'dispatch', 'packaging'], true),
            'note' => $note,
        ];
    }

    /**
     * @param array<string,mixed> $workflowState
     * @param array<string,mixed> $materialState
     * @param array<string,mixed> $row
     */
    private static function sequenceActionForRow(array $workflowState, array $materialState, array $row, float $remainingQty, bool $partChanged): string
    {
        if (!empty($workflowState['is_blocked'])) {
            return 'Escalate before run';
        }
        if (!empty($materialState['has_space_risk'])) {
            return 'Slow release to avoid pileup';
        }
        if (!empty($materialState['has_critical'])) {
            return 'Protect scarce material';
        }
        if ($partChanged) {
            return 'Change only if target justifies it';
        }
        if ($remainingQty <= 0) {
            return 'Close row and free machine';
        }
        if ((int)($row['requires_assembly'] ?? 0) === 1) {
            return 'Run with assembly pull in mind';
        }
        if ((int)($row['requires_ipm_qc'] ?? 0) === 1) {
            return 'Keep QC fed, not flooded';
        }
        return 'Keep running and protect sequence';
    }

}
