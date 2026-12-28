<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\DB;

/**
 * Manufacturing-owned KPI/plant-performance read model (extracted
 * Pass 251 from ProductionOperationService; behavior unchanged).
 * Shell KPI consumers read through this owning service instead of
 * querying Manufacturing ledgers directly.
 */
final class ProductionKpiReadService
{
    /**
     * Total rejected quantity recorded for a date (site-wide KPI feed).
     */
    public static function rejectedQuantityForDate(string $today): float
    {
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(COALESCE(rejected_qty, 0)), 0) AS total
                 FROM production_entries
                 WHERE production_date = ?
                   AND COALESCE(rejected_qty, 0) > 0",
                [$today]
            );
            return (float)($row['total'] ?? 0);
        } catch (\Throwable) {
            return 0.0;
        }
    }

    /**
     * Count of materials short for today's open plans (site-wide KPI
     * feed): required quantity from part-material map vs on-hand
     * (material_ledger) minus active reservations.
     */
    public static function materialShortageCountForDate(string $today): int
    {
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM (
                   SELECT m.id
                   FROM production_plans pp
                   INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                   INNER JOIN materials m ON m.id = pm.material_id
                   LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand
                     FROM material_ledger GROUP BY material_id
                   ) led ON led.material_id = m.id
                   LEFT JOIN (
                     SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved
                     FROM material_reservations
                     WHERE LOWER(COALESCE(status,'active')) IN ('active','partial')
                     GROUP BY material_id
                   ) res ON res.material_id = m.id
                   WHERE pp.plan_date = ?
                     AND LOWER(COALESCE(pp.status,'planned')) NOT IN ('cancelled','canceled','completed','closed')
                     AND COALESCE(pm.is_active, 1) = 1
                   GROUP BY m.id
                   HAVING SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part,0), pm.usage_qty, 0))
                        > COALESCE(MAX(led.on_hand),0) - COALESCE(MAX(res.reserved),0)
                 ) x",
                [$today]
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Daily orders count for a date (site-wide KPI feed read).
     */
    public static function ordersCountForDate(string $today): int
    {
        try {
            $row = DB::fetchOne(
                'SELECT COUNT(*) AS c FROM daily_orders WHERE order_date = ?',
                [$today]
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Distinct critical parts (usable stock below ordered qty) for a date.
     */
    public static function criticalPartsCountForDate(string $today): int
    {
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(DISTINCT d.product_id) AS c
                 FROM daily_orders d
                 WHERE d.order_date = ?
                   AND COALESCE(d.usable_stock_qty, 0) < COALESCE(d.qty, 0)",
                [$today]
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Distinct overstocked products for a date.
     */
    public static function overstockCountForDate(string $today): int
    {
        try {
            $row = DB::fetchOne(
                'SELECT COUNT(*) AS c
                 FROM (
                   SELECT product_id
                   FROM daily_orders
                   WHERE order_date = ?
                   GROUP BY product_id
                   HAVING MAX(usable_stock_qty) > SUM(qty)
                 ) t',
                [$today]
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Dispatch problem count for a date (hold/blocked/delay signals).
     * Returns 0 when the dispatch schema lacks the probed columns
     * (prior KPI-feed behavior preserved).
     */
    public static function dispatchProblemsCountForDate(string $today): int
    {
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(dispatch_status,'')) IN ('hold','blocked')
                      OR LOWER(COALESCE(status_reason,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(status_note,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(remarks,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(status_reason,'')) LIKE '%postpon%'
                      OR LOWER(COALESCE(status_reason,'')) LIKE '%cancel%'
                    THEN 1 ELSE 0 END), 0) AS c
                 FROM dispatch_entries WHERE dispatch_date = ?",
                [$today]
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Material shortage insights for today's open plans including
     * scrap-factor demand (extracted Pass 252 from the Shell
     * dashboard-insights composer; SQL verbatim). Returns the
     * shortage count and top rows for display shaping by callers.
     *
     * @return array{count:int,rows:array<int,array<string,mixed>>}
     */
    public static function materialShortageInsights(string $today): array
    {
        $countRow = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM (
                SELECT m.id AS material_id
                FROM production_plans pp
                INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                INNER JOIN materials m ON m.id = pm.material_id
                LEFT JOIN (
                    SELECT material_id, SUM(qty_delta) AS on_hand_qty
                    FROM material_ledger
                    GROUP BY material_id
                ) led ON led.material_id = m.id
                LEFT JOIN (
                    SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved_qty
                    FROM material_reservations
                    WHERE LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
                    GROUP BY material_id
                ) res ON res.material_id = m.id
                WHERE pp.plan_date = ?
                  AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                  AND COALESCE(pm.is_active, 1) = 1
                GROUP BY m.id, led.on_hand_qty, res.reserved_qty
                HAVING GREATEST(
                    SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100))
                    - (COALESCE(led.on_hand_qty, 0) - COALESCE(res.reserved_qty, 0)),
                    0
                ) > 0
             ) x",
            [$today]
        ) ?: [];
        $rows = DB::fetchAll(
            "SELECT
                COALESCE(NULLIF(TRIM(m.material_name), ''), CONCAT('Material #', m.id)) AS material_name,
                GREATEST(
                    SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100))
                    - (COALESCE(led.on_hand_qty, 0) - COALESCE(res.reserved_qty, 0)),
                    0
                ) AS shortage_qty,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom
             FROM production_plans pp
             INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
             INNER JOIN materials m ON m.id = pm.material_id
             LEFT JOIN (
                 SELECT material_id, SUM(qty_delta) AS on_hand_qty
                 FROM material_ledger
                 GROUP BY material_id
             ) led ON led.material_id = m.id
             LEFT JOIN (
                 SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved_qty
                 FROM material_reservations
                 WHERE LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
                 GROUP BY material_id
             ) res ON res.material_id = m.id
             WHERE pp.plan_date = ?
               AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
               AND COALESCE(pm.is_active, 1) = 1
             GROUP BY m.id, material_name, uom, led.on_hand_qty, res.reserved_qty
             HAVING shortage_qty > 0
             ORDER BY shortage_qty ASC, material_name ASC
             LIMIT 4",
            [$today]
        ) ?: [];

        return ['count' => (int)($countRow['c'] ?? 0), 'rows' => $rows];
    }

    /**
     * Plant-performance aggregates for the operator focus summary
     * (Pass 223 block, extracted Pass 251): same assignment +
     * membership admission as the summary tiles. Each query is
     * independently failure-tolerant (null rates stay null).
     *
     * @param array<string,mixed> $scope Operator scope with part_ids.
     * @param array<int,int> $membershipOrganizationIds
     * @return array<string,mixed>
     */
    public static function plantPerformance(array $scope, array $membershipOrganizationIds, string $organizationFilter, array $organizationParams, string $today): array
    {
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

        return $plantPerformance;
    }

    /**
     * @param array<int,int> $ids
     * @return array{0:string,1:array<int,int>}
     */
    private static function scopeFilter(string $alias, string $column, array $ids): array
    {
        if ($ids === []) {
            return ['1=1', []];
        }
        $qualified = $alias !== '' ? $alias . '.' : '';
        return [$qualified . $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
    }
}
