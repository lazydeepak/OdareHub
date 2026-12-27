<?php
declare(strict_types=1);

namespace Apps\Manufacturing\Services\OperatorLayerAdapters;

use App\Core\DB;
use Apps\Manufacturing\Services\ProcessingOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';

/**
 * AssemblyAdapter
 *
 * Data-only adapter for the /u/{operator}/assembly operator view.
 * Queries mfg_assembly_entries directly and returns pure data arrays — no HTML.
 */
final class AssemblyAdapter
{
    /**
     * @param int $days  0 = today only; 7 = last 7 days; 30 = last 30 days
     * @param array<string,mixed>|null $user  Operator identity when used by /u/*
     * @return array{
     *   kpi: array<string,int|float>,
     *   today_entries: array<int,array<string,mixed>>,
     *   in_progress: array<int,array<string,mixed>>,
     *   pending_approval: array<int,array<string,mixed>>,
     *   today: string,
     *   days: int,
     *   empty: bool,
     *   error: string
     * }
     */
    public static function getData(int $days = 0, ?array $user = null): array
    {
        $defaults = [
            'kpi' => [
                'today_total'      => 0,
                'in_progress'      => 0,
                'completed_today'  => 0,
                'pending_approval' => 0,
                'blocked'          => 0,
                'planned_qty'      => 0.0,
                'completed_qty'    => 0.0,
            ],
            'today_entries'    => [],
            'in_progress'      => [],
            'pending_approval' => [],
            'today'            => date('Y-m-d'),
            'days'             => max(0, $days),
            'empty'            => true,
            'error'            => '',
        ];

        try {
            $memberOrganizationIds = null;
            if ($user !== null) {
                $scope = ProcessingOperationService::operatorReadScope($user);
                if ($scope === null || $scope['denied'] || !$scope['assembly_allowed']) {
                    return $defaults;
                }
                try {
                    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
                    $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
                    $memberOrganizationIds = [];
                    if (($memberships['state'] ?? '') === 'ok') {
                        foreach ((array)($memberships['ids'] ?? []) as $membershipId) {
                            $membershipId = (int)$membershipId;
                            if ($membershipId > 0) {
                                $memberOrganizationIds[] = $membershipId;
                            }
                        }
                    }
                } catch (\Throwable) {
                    $memberOrganizationIds = [];
                }
            } else {
                $scope = null;
            }

            $today = date('Y-m-d');
            $defaults['today'] = $today;

            if ($days > 0) {
                $dateFilter = "ae.assembly_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
                $dateParam = $days;
            } else {
                $dateFilter = "ae.assembly_date = ?";
                $dateParam = $today;
            }

            $scopeSql = '';
            $scopeParams = [];
            if (is_array($scope) && $scope['part_ids'] !== []) {
                $placeholders = implode(',', array_fill(0, count($scope['part_ids']), '?'));
                $scopeSql = " AND ae.product_id IN ({$placeholders})";
                $scopeParams = $scope['part_ids'];
            }
            // Owned-or-legacy product organization admission (null user = no filter).
            $orgSql = '';
            if ($memberOrganizationIds !== null) {
                if ($memberOrganizationIds === []) {
                    $orgSql = ' AND (p.organization_id IS NULL)';
                } else {
                    $orgPlaceholders = implode(',', array_fill(0, count($memberOrganizationIds), '?'));
                    $orgSql = " AND (p.organization_id IN ({$orgPlaceholders}) OR p.organization_id IS NULL)";
                    foreach ($memberOrganizationIds as $memberOrganizationId) {
                        $scopeParams[] = (int)$memberOrganizationId;
                    }
                }
            }

            $summary = DB::fetchOne(
                "SELECT
                    COUNT(*) AS today_total,
                    COALESCE(SUM(CASE WHEN LOWER(status) = 'in_progress' THEN 1 ELSE 0 END), 0) AS in_progress,
                    COALESCE(SUM(CASE WHEN LOWER(status) = 'completed' THEN 1 ELSE 0 END), 0) AS completed_today,
                    COALESCE(SUM(CASE WHEN LOWER(status) = 'approved' THEN 1 ELSE 0 END), 0) AS pending_approval,
                    COALESCE(SUM(CASE WHEN LOWER(status) = 'blocked' THEN 1 ELSE 0 END), 0) AS blocked,
                    COALESCE(SUM(planned_qty), 0) AS planned_qty,
                    COALESCE(SUM(completed_qty), 0) AS completed_qty
                 FROM mfg_assembly_entries ae
                  LEFT JOIN products p ON p.id = ae.product_id
                  WHERE {$dateFilter}{$scopeSql}{$orgSql}",
                array_merge([$dateParam], $scopeParams)
            );

            if (is_array($summary)) {
                $defaults['kpi'] = [
                    'today_total'      => (int)($summary['today_total'] ?? 0),
                    'in_progress'      => (int)($summary['in_progress'] ?? 0),
                    'completed_today'  => (int)($summary['completed_today'] ?? 0),
                    'pending_approval' => (int)($summary['pending_approval'] ?? 0),
                    'blocked'          => (int)($summary['blocked'] ?? 0),
                    'planned_qty'      => (float)($summary['planned_qty'] ?? 0),
                    'completed_qty'    => (float)($summary['completed_qty'] ?? 0),
                ];
            }

            $defaults['today_entries'] = DB::fetchAll(
                "SELECT ae.id, p.parts_name AS product_name, p.parts_number,
                        ae.assembly_date, ae.planned_qty, ae.completed_qty,
                        ae.rejected_qty, ae.status, ae.note
                 FROM mfg_assembly_entries ae
                 LEFT JOIN products p ON p.id = ae.product_id
                 WHERE {$dateFilter}{$scopeSql}{$orgSql}
                 ORDER BY ae.assembly_date DESC, ae.status ASC, ae.id DESC
                 LIMIT 100",
                array_merge([$dateParam], $scopeParams)
            ) ?: [];

            $defaults['in_progress'] = array_values(array_filter(
                $defaults['today_entries'],
                static fn(array $r): bool => strtolower((string)($r['status'] ?? '')) === 'in_progress'
            ));

            $defaults['pending_approval'] = array_values(array_filter(
                $defaults['today_entries'],
                static fn(array $r): bool => strtolower((string)($r['status'] ?? '')) === 'completed'
            ));

            $defaults['empty'] = ($defaults['kpi']['today_total'] === 0);
        } catch (\Throwable $e) {
            error_log('AssemblyAdapter::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.common.data_unavailable';
        }

        return $defaults;
    }
}
