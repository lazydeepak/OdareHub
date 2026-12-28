<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services\OperatorLayerAdapters;

use App\Core\DB;
use Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';

/**
 * MaterialsAdapter
 *
 * Data-only adapter for the /u/{operator}/materials operator view.
 * Queries materials and related tables directly — no HTML.
 */
final class MaterialsAdapter
{
    /**
     * @return array{
     *   kpi: array<string,int|float>,
     *   low_stock: array<int,array<string,mixed>>,
     *   open_orders: array<int,array<string,mixed>>,
     *   critical_shortage: array<int,array<string,mixed>>,
     *   empty: bool,
     *   error: string
     * }
     */
    /**
     * @param array<string,mixed> $query Optional drill-down query; `material_id` selects one material's disruption impact.
     */
    public static function getData(?array $user = null, array $query = []): array
    {
        $defaults = [
            'kpi' => [
                'total_materials'   => 0,
                'low_stock_count'   => 0,
                'zero_stock_count'  => 0,
                'open_orders_count' => 0,
                'critical_shortage' => 0,
            ],
            'low_stock'        => [],
            'open_orders'      => [],
            'critical_shortage' => [],
            'disruption'       => ['state' => 'none'],
            'empty'            => true,
            'error'            => '',
        ];

        // Read isolation: an unresolved actor fails closed (no dataset).
        // Materials are global masters; organization visibility derives
        // through active part_material_map rows to products (established
        // MaterialMappingReadService contract). A material with no active
        // mapping is unowned/global and remains visible; a material mapped
        // only to foreign-owned products is excluded; NULL-owned mapped
        // products keep the established legacy visibility.
        $actorId = is_array($user) ? ($user['id'] ?? $user['user_id'] ?? null) : null;
        if (!is_int($actorId) && !is_string($actorId)) {
            $defaults['error'] = 'operator.common.data_unavailable';
            return $defaults;
        }
        $actorId = filter_var($actorId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($actorId === false) {
            $defaults['error'] = 'operator.common.data_unavailable';
            return $defaults;
        }

        try {
            $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($actorId);
            $eligibleIds = ($memberships['state'] ?? '') === 'ok' ? array_map('intval', (array)($memberships['ids'] ?? [])) : [];
            $orgInSql = '';
            if ($eligibleIds !== []) {
                $orgInSql = ' OR p.organization_id IN (' . implode(',', array_fill(0, count($eligibleIds), '?')) . ')';
            }
            $visibleSql = "(NOT EXISTS (SELECT 1 FROM part_material_map pm0 WHERE pm0.material_id = m.id AND pm0.is_active = 1)"
                . " OR EXISTS (SELECT 1 FROM part_material_map pm INNER JOIN products p ON p.id = pm.product_id"
                . " WHERE pm.material_id = m.id AND pm.is_active = 1 AND (p.organization_id IS NULL{$orgInSql})))";

            // Summary KPIs — join materials with ledger balance
            $summary = DB::fetchOne(
                "SELECT
                    COUNT(DISTINCT m.id) AS total_materials,
                    COALESCE(SUM(CASE WHEN COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0) > 0
                                          AND COALESCE(l.on_hand_qty, 0) <= COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0)
                                     THEN 1 ELSE 0 END), 0) AS low_stock_count,
                    COALESCE(SUM(CASE WHEN COALESCE(l.on_hand_qty, 0) <= 0 THEN 1 ELSE 0 END), 0) AS zero_stock_count
                 FROM materials m
                 LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand_qty
                     FROM material_ledger
                     GROUP BY material_id
                 ) l ON l.material_id = m.id
                 WHERE {$visibleSql}",
                $eligibleIds
            );

            $openOrdersCount = DB::fetchOne(
                "SELECT COUNT(*) AS cnt
                 FROM material_orders mo
                 LEFT JOIN materials m ON m.id = mo.material_id
                 WHERE GREATEST(mo.planned_qty - mo.received_qty, 0) > 0
                   AND {$visibleSql}",
                $eligibleIds
            );

            if (is_array($summary)) {
                $defaults['kpi']['total_materials']  = (int)($summary['total_materials'] ?? 0);
                $defaults['kpi']['low_stock_count']  = (int)($summary['low_stock_count'] ?? 0);
                $defaults['kpi']['zero_stock_count'] = (int)($summary['zero_stock_count'] ?? 0);
            }
            if (is_array($openOrdersCount)) {
                $defaults['kpi']['open_orders_count'] = (int)($openOrdersCount['cnt'] ?? 0);
            }

            // Low-stock materials (on_hand <= effective reorder point).
            // Effective = reorder_point_qty when > 0, else safety/minimum
            // (MaterialCoverageCalculationService contract, Pass 344):
            // a fully-zero chain means unconfigured and never flags.
            $defaults['low_stock'] = DB::fetchAll(
                "SELECT m.id, m.material_code, m.material_name, m.unit,
                        COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0) AS reorder_point_qty, COALESCE(l.on_hand_qty, 0) AS on_hand_qty
                 FROM materials m
                 LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand_qty
                     FROM material_ledger
                     GROUP BY material_id
                 ) l ON l.material_id = m.id
                 WHERE {$visibleSql}
                   AND COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0) > 0
                   AND COALESCE(l.on_hand_qty, 0) <= COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0)
                 ORDER BY on_hand_qty ASC, m.material_name ASC
                 LIMIT 30",
                $eligibleIds
            ) ?: [];

            // Open purchase/material orders
            $defaults['open_orders'] = DB::fetchAll(
                "SELECT mo.id, mo.order_reference AS order_ref, m.material_name, m.unit,
                        mo.planned_qty, mo.received_qty,
                        GREATEST(mo.planned_qty - mo.received_qty, 0) AS outstanding_qty,
                        mo.expected_delivery_date AS expected_date
                 FROM material_orders mo
                 LEFT JOIN materials m ON m.id = mo.material_id
                 WHERE GREATEST(mo.planned_qty - mo.received_qty, 0) > 0
                   AND {$visibleSql}
                 ORDER BY mo.expected_delivery_date ASC, mo.id ASC
                 LIMIT 30",
                $eligibleIds
            ) ?: [];

            // Critical shortage: zero stock with open demand (in material_reservations)
            $defaults['critical_shortage'] = DB::fetchAll(
                "SELECT m.id, m.material_code, m.material_name, m.unit,
                        COALESCE(l.on_hand_qty, 0) AS on_hand_qty,
                        COALESCE(r.reserved_qty, 0) AS reserved_qty,
                        COALESCE(l.on_hand_qty, 0) - COALESCE(r.reserved_qty, 0) AS net_qty
                 FROM materials m
                 LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand_qty
                     FROM material_ledger GROUP BY material_id
                 ) l ON l.material_id = m.id
                 LEFT JOIN (
                     SELECT material_id, SUM(reserved_qty) AS reserved_qty
                     FROM material_reservations
                     WHERE LOWER(COALESCE(status,'')) NOT IN ('released','cancelled')
                     GROUP BY material_id
                 ) r ON r.material_id = m.id
                 WHERE {$visibleSql}
                 HAVING net_qty < 0
                 ORDER BY net_qty ASC
                 LIMIT 20",
                $eligibleIds
            ) ?: [];

            // Projected requirement from admitted plans only (see
            // projectedRequirementsByMaterial). Failure here must not
            // blank the already-loaded stock datasets.
            $requirementMap = [];
            try {
                $requirementMap = self::projectedRequirementsByMaterial(
                    ($memberships['state'] ?? '') === 'ok' ? $eligibleIds : [],
                    $visibleSql
                );
            } catch (\Throwable) {
                $requirementMap = [];
            }
            foreach ($defaults['low_stock'] as &$lowRow) {
                $lowRow['projected_requirement'] = $requirementMap[(int)($lowRow['id'] ?? 0)] ?? null;
            }
            unset($lowRow);
            foreach ($defaults['critical_shortage'] as &$criticalRow) {
                $criticalRow['projected_requirement'] = $requirementMap[(int)($criticalRow['id'] ?? 0)] ?? null;
            }
            unset($criticalRow);

            $defaults['kpi']['critical_shortage'] = count($defaults['critical_shortage']);
            $defaults['empty'] = ($defaults['kpi']['total_materials'] === 0);

            // Material-centric disruption drill-down: only with an
            // explicit material selection, only when the material is
            // visible under the same mapping-derived predicate as the
            // lists above, and only inside the caller's assignment scope.
            $disruptionMaterialId = (int)($query['material_id'] ?? 0);
            if ($disruptionMaterialId > 0) {
                try {
                    $visibleMaterial = DB::fetchOne(
                        "SELECT m.id FROM materials m WHERE m.id = ? AND {$visibleSql} LIMIT 1",
                        array_merge([$disruptionMaterialId], $eligibleIds)
                    );
                    $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope(is_array($user) ? $user : null);
                    if (is_array($visibleMaterial) && is_array($scope) && empty($scope['denied'])) {
                        $defaults['disruption'] = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMaterial(
                            $disruptionMaterialId,
                            $eligibleIds,
                            true,
                            $scope
                        );
                    } else {
                        $defaults['disruption'] = ['state' => 'unavailable'];
                    }
                } catch (\Throwable) {
                    $defaults['disruption'] = ['state' => 'unavailable'];
                }
            }
        } catch (\Throwable $e) {
            error_log('MaterialsAdapter::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.common.data_unavailable';
        }

        return $defaults;
    }

    /**
     * Projected material requirements from admitted production plans,
     * mirroring MaterialManagementService::productionPlanDemandRows
     * eligibility (30-day window, non-terminal statuses, approved plans
     * when the approval column exists) and its per-line formula
     * planned_qty * usage * (1 + scrap%), rounded per line. Exactly one
     * active mapping per plan+material is used (primary/sequence order)
     * so overlapping effective windows cannot multiply requirements.
     * Organization admission uses the established index predicate on
     * plan ownership (NULL-owned legacy interim preserved). This is
     * projected demand, never recorded consumption.
     *
     * @param array<int,int> $eligibleIds
     * @return array<int,float>
     */
    private static function projectedRequirementsByMaterial(array $eligibleIds, string $visibleSql): array
    {
        $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            $eligibleIds !== [] ? 'ok' : '',
            $eligibleIds,
            'pp'
        );
        $hasApproval = DB::fetchOne(
            "SELECT COUNT(*) AS n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_plans' AND COLUMN_NAME = 'approval_status'"
        );
        $approvalFilter = $hasApproval !== null && (int)($hasApproval['n'] ?? 0) > 0
            ? "AND LOWER(COALESCE(pp.approval_status, 'draft')) = 'approved'"
            : '';

        $rows = DB::fetchAll(
            "SELECT pm.material_id AS material_id,
                    SUM(ROUND(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100), 2)) AS required_qty
             FROM production_plans pp
             INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
               AND pm.id = (
                 SELECT pm2.id
                 FROM part_material_map pm2
                 WHERE pm2.product_id = pp.product_id
                   AND pm2.material_id = pm.material_id
                   AND COALESCE(pm2.is_active, 1) = 1
                   AND (pm2.effective_from IS NULL OR pm2.effective_from <= pp.plan_date)
                   AND (pm2.effective_to IS NULL OR pm2.effective_to >= pp.plan_date)
                 ORDER BY COALESCE(pm2.is_primary, 0) DESC, pm2.sequence_no ASC, pm2.effective_from DESC, pm2.id DESC
                 LIMIT 1
               )
             WHERE pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
               AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
               {$approvalFilter}
               AND ({$predicate['sql']})
               AND EXISTS (SELECT 1 FROM materials m WHERE m.id = pm.material_id)
             GROUP BY pm.material_id",
            $predicate['params']
        ) ?: [];

        $out = [];
        foreach ($rows as $row) {
            $out[(int)($row['material_id'] ?? 0)] = round((float)($row['required_qty'] ?? 0), 2);
        }
        return $out;
    }
}
