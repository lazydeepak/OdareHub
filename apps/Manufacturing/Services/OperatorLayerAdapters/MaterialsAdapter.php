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
    public static function getData(?array $user = null): array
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
                    COALESCE(SUM(CASE WHEN COALESCE(l.on_hand_qty, 0) <= COALESCE(m.reorder_point_qty, 0)
                                          AND m.reorder_point_qty IS NOT NULL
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

            // Low-stock materials (on_hand <= reorder_point)
            $defaults['low_stock'] = DB::fetchAll(
                "SELECT m.id, m.material_code, m.material_name, m.unit,
                        m.reorder_point_qty, COALESCE(l.on_hand_qty, 0) AS on_hand_qty
                 FROM materials m
                 LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand_qty
                     FROM material_ledger
                     GROUP BY material_id
                 ) l ON l.material_id = m.id
                 WHERE {$visibleSql}
                   AND m.reorder_point_qty IS NOT NULL
                   AND COALESCE(l.on_hand_qty, 0) <= m.reorder_point_qty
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

            $defaults['kpi']['critical_shortage'] = count($defaults['critical_shortage']);
            $defaults['empty'] = ($defaults['kpi']['total_materials'] === 0);
        } catch (\Throwable $e) {
            error_log('MaterialsAdapter::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.common.data_unavailable';
        }

        return $defaults;
    }
}
