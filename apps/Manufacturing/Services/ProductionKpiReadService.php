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
     * Total rejected quantity recorded for a date within the actor's
     * organizations (dashboard-scope Pass 436; previously the
     * site-wide KPI-feed total).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function rejectedQuantityForDate(string $today, array $organizationIds = []): float
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(COALESCE(pe.rejected_qty, 0)), 0) AS total
                 FROM production_entries pe
                 LEFT JOIN products p ON p.id = pe.product_id
                 WHERE pe.production_date = ?
                   AND " . $orgSql . "
                   AND COALESCE(pe.rejected_qty, 0) > 0",
                array_merge([$today], $orgParams)
            );
            return (float)($row['total'] ?? 0);
        } catch (\Throwable) {
            return 0.0;
        }
    }

    /**
     * Count of materials short for today's open plans within the
     * actor's organizations (alert-scope Pass 432; legacy
     * NULL-organization products included, unresolved memberships fail
     * closed to legacy-only): required quantity from part-material map
     * vs on-hand (material_ledger) minus active reservations.
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function materialShortageCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM (
                   SELECT m.id
                   FROM production_plans pp
                   INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                   INNER JOIN products p ON p.id = pp.product_id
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
                     AND " . $orgSql . "
                     AND LOWER(COALESCE(pp.status,'planned')) NOT IN ('cancelled','canceled','completed','closed')
                     AND COALESCE(pm.is_active, 1) = 1
                   GROUP BY m.id
                   HAVING SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part,0), pm.usage_qty, 0))
                        > COALESCE(MAX(led.on_hand),0) - COALESCE(MAX(res.reserved),0)
                 ) x",
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Distinct critical parts (open orders with shortage or coverage
     * below 100%) for a date, within the actor's organizations
     * (alert-scope Pass 434; feeds the operator sidebar badge, which
     * previously counted globally and disclosed other organizations'
     * shortage volume to every workspace user).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function criticalShortagePartsCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(DISTINCT d.product_id) AS c
                 FROM daily_orders d
                 LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ?
                   AND " . $orgSql . "
                   AND LOWER(COALESCE(d.status, '')) NOT IN ('closed', 'completed', 'cancelled', 'canceled')
                   AND (COALESCE(d.shortage_qty, 0) > 0 OR COALESCE(d.coverage_pct, 100) < 100)",
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Daily orders count for a date within the actor's
     * organizations (dashboard-scope Pass 435; previously a
     * site-wide count that disclosed other organizations' order
     * volume on every operator dashboard and KPI feed).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function ordersCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id WHERE d.order_date = ? AND " . $orgSql,
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Distinct critical parts (usable stock below ordered qty) for a
     * date, within the actor's organizations (alert-scope Pass 432).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function criticalPartsCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(DISTINCT d.product_id) AS c
                 FROM daily_orders d
                 LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ?
                   AND " . $orgSql . "
                   AND COALESCE(d.usable_stock_qty, 0) < COALESCE(d.qty, 0)",
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Distinct overstocked products for a date within the actor's
     * organizations (dashboard-scope Pass 436).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function overstockCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM (
                   SELECT d.product_id
                   FROM daily_orders d
                   LEFT JOIN products p ON p.id = d.product_id
                   WHERE d.order_date = ?
                     AND " . $orgSql . "
                   GROUP BY d.product_id
                   HAVING MAX(d.usable_stock_qty) > SUM(d.qty)
                 ) t",
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Dispatch problem count for a date (hold/blocked/delay signals)
     * within the actor's organizations (dashboard-scope Pass 436).
     * Returns 0 when the dispatch schema lacks the probed columns
     * (prior KPI-feed behavior preserved).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function dispatchProblemsCountForDate(string $today, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(de.dispatch_status,'')) IN ('hold','blocked')
                      OR LOWER(COALESCE(de.status_reason,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(de.status_note,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(de.remarks,'')) LIKE '%delay%'
                      OR LOWER(COALESCE(de.status_reason,'')) LIKE '%postpon%'
                      OR LOWER(COALESCE(de.status_reason,'')) LIKE '%cancel%'
                    THEN 1 ELSE 0 END), 0) AS c
                 FROM dispatch_entries de
                 LEFT JOIN products p ON p.id = de.product_id
                 WHERE de.dispatch_date = ?
                   AND " . $orgSql,
                array_merge([$today], $orgParams)
            );
            return (int)($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Material shortage insights for today's open plans including
     * scrap-factor demand (extracted Pass 252 from the Shell
     * dashboard-insights composer; alert-scope Pass 432 restricts to
     * the actor's organizations via the plan product). Returns the
     * shortage count and top rows for display shaping by callers.
     *
     * @param array<int,mixed> $organizationIds
     * @return array{count:int,rows:array<int,array<string,mixed>>}
     */
    public static function materialShortageInsights(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $countRow = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM (
                SELECT m.id AS material_id
                FROM production_plans pp
                INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                INNER JOIN products p ON p.id = pp.product_id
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
                  AND " . $orgSql . "
                  AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                  AND COALESCE(pm.is_active, 1) = 1
                GROUP BY m.id, led.on_hand_qty, res.reserved_qty
                HAVING GREATEST(
                    SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100))
                    - (COALESCE(led.on_hand_qty, 0) - COALESCE(res.reserved_qty, 0)),
                    0
                ) > 0
             ) x",
            array_merge([$today], $orgParams)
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
             INNER JOIN products p ON p.id = pp.product_id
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
               AND " . $orgSql . "
               AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
               AND COALESCE(pm.is_active, 1) = 1
             GROUP BY m.id, material_name, uom, led.on_hand_qty, res.reserved_qty
             HAVING shortage_qty > 0
             ORDER BY shortage_qty ASC, material_name ASC
             LIMIT 4",
            array_merge([$today], $orgParams)
        ) ?: [];

        return ['count' => (int)($countRow['c'] ?? 0), 'rows' => $rows];
    }

    /**
     * Daily-order count between dates within the actor's
     * organizations (moved Pass 254 from the Shell
     * dashboard-insights composer; dashboard-scope Pass 435).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function ordersCountBetween(string $fromDate, string $toDate, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $row = DB::fetchOne(
            "SELECT COUNT(*) AS c FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id WHERE d.order_date BETWEEN ? AND ? AND " . $orgSql,
            array_merge([$fromDate, $toDate], $orgParams)
        );
        return (int)($row['c'] ?? 0);
    }

    /**
     * Ordered quantity sum between dates within the actor's
     * organizations (moved Pass 254; dashboard-scope Pass 435).
     *
     * @param array<int,mixed> $organizationIds
     */
    public static function orderedPartsSumBetween(string $fromDate, string $toDate, array $organizationIds = []): int
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $row = DB::fetchOne(
            "SELECT COALESCE(SUM(COALESCE(d.qty, 0)), 0) AS total_qty FROM daily_orders d LEFT JOIN products p ON p.id = d.product_id WHERE d.order_date BETWEEN ? AND ? AND " . $orgSql,
            array_merge([$fromDate, $toDate], $orgParams)
        );
        return (int)round((float)($row['total_qty'] ?? 0));
    }

    /**
     * Critical-parts count + top shortage rows for a date (moved
     * Pass 254; alert-scope Pass 432 restricts to the actor's
     * organizations via the ordered product).
     *
     * @param array<int,mixed> $organizationIds
     * @return array{count:int,rows:array<int,array<string,mixed>>}
     */
    public static function criticalPartsInsights(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $countRow = DB::fetchOne(
            "SELECT COUNT(DISTINCT d.product_id) AS c
             FROM daily_orders d
             LEFT JOIN products p ON p.id = d.product_id
             WHERE d.order_date = ?
               AND " . $orgSql . "
               AND (
                   LOWER(COALESCE(d.coverage_status, '')) = 'low'
                   OR COALESCE(d.shortage_qty, 0) > 0
               )",
            array_merge([$today], $orgParams)
        ) ?: [];
        $rows = DB::fetchAll(
            "SELECT
                COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                COALESCE(SUM(COALESCE(d.shortage_qty, 0)), 0) AS total_shortage,
                MIN(COALESCE(d.coverage_pct, 100)) AS min_coverage
             FROM daily_orders d
             LEFT JOIN products p ON p.id = d.product_id
             WHERE d.order_date = ?
               AND " . $orgSql . "
               AND (
                   LOWER(COALESCE(d.coverage_status, '')) = 'low'
                   OR COALESCE(d.shortage_qty, 0) > 0
               )
             GROUP BY d.product_id, part_name
             ORDER BY total_shortage DESC, min_coverage ASC, part_name ASC
             LIMIT 4",
            array_merge([$today], $orgParams)
        ) ?: [];

        return ['count' => (int)($countRow['c'] ?? 0), 'rows' => $rows];
    }

    /**
     * Overstock strict count + top rows for a date (moved Pass 254;
     * dashboard-scope Pass 436 restricts to the actor's organizations).
     *
     * @param array<int,mixed> $organizationIds
     * @return array{strict_count:int,rows:array<int,array<string,mixed>>}
     */
    public static function overstockInsights(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $countRow = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM (
                SELECT d.product_id
                FROM daily_orders d
                LEFT JOIN products p ON p.id = d.product_id
                WHERE d.order_date = ?
                  AND " . $orgSql . "
                GROUP BY d.product_id
                HAVING COALESCE(MAX(d.usable_stock_qty), 0) > COALESCE(SUM(d.qty), 0)
             ) overstock",
            array_merge([$today], $orgParams)
        ) ?: [];
        $rows = DB::fetchAll(
            "SELECT
                COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                COALESCE(SUM(COALESCE(d.qty, 0)), 0) AS demand_qty,
                COALESCE(MAX(d.usable_stock_qty), 0) AS stock_qty,
                CASE
                    WHEN COALESCE(SUM(COALESCE(d.qty, 0)), 0) <= 0 THEN 0
                    ELSE COALESCE(MAX(d.usable_stock_qty), 0) / COALESCE(SUM(COALESCE(d.qty, 0)), 0)
                END AS days_cover
             FROM daily_orders d
             LEFT JOIN products p ON p.id = d.product_id
             WHERE d.order_date = ?
               AND " . $orgSql . "
             GROUP BY d.product_id, part_name
             HAVING stock_qty > demand_qty
             ORDER BY days_cover DESC, stock_qty DESC, part_name ASC
             LIMIT 4",
            array_merge([$today], $orgParams)
        ) ?: [];
        if ($rows === []) {
            $rows = DB::fetchAll(
                "SELECT
                    COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                    COALESCE(SUM(COALESCE(d.qty, 0)), 0) AS demand_qty,
                    COALESCE(MAX(d.usable_stock_qty), 0) AS stock_qty,
                    CASE
                        WHEN COALESCE(SUM(COALESCE(d.qty, 0)), 0) <= 0 THEN 0
                        ELSE COALESCE(MAX(d.usable_stock_qty), 0) / COALESCE(SUM(COALESCE(d.qty, 0)), 0)
                    END AS days_cover
                 FROM daily_orders d
                 LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ?
                   AND " . $orgSql . "
                 GROUP BY d.product_id, part_name
                 HAVING demand_qty > 0
                 ORDER BY days_cover DESC, stock_qty DESC, part_name ASC
                 LIMIT 4",
                array_merge([$today], $orgParams)
            ) ?: [];
        }

        return ['strict_count' => (int)($countRow['c'] ?? 0), 'rows' => $rows];
    }

    /**
     * Waste total + top rows for a date (moved Pass 254;
     * dashboard-scope Pass 436 restricts to the actor's organizations).
     *
     * @param array<int,mixed> $organizationIds
     * @return array{total:float,rows:array<int,array<string,mixed>>}
     */
    public static function wasteInsights(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $totalRow = DB::fetchOne(
            "SELECT COALESCE(SUM(COALESCE(pe.rejected_qty, 0)), 0) AS total_waste
             FROM production_entries pe
             LEFT JOIN products p ON p.id = pe.product_id
             WHERE pe.production_date = ?
               AND " . $orgSql . "
               AND COALESCE(pe.rejected_qty, 0) > 0",
            array_merge([$today], $orgParams)
        ) ?: [];
        $rows = DB::fetchAll(
            "SELECT
                COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', pe.product_id)) AS part_name,
                COALESCE(SUM(COALESCE(pe.rejected_qty, 0)), 0) AS waste_qty
             FROM production_entries pe
             LEFT JOIN products p ON p.id = pe.product_id
             WHERE pe.production_date = ?
               AND " . $orgSql . "
               AND COALESCE(pe.rejected_qty, 0) > 0
             GROUP BY pe.product_id, part_name
             ORDER BY waste_qty DESC, part_name ASC
             LIMIT 4",
            array_merge([$today], $orgParams)
        ) ?: [];

        return ['total' => (float)($totalRow['total_waste'] ?? 0), 'rows' => $rows];
    }

    /**
     * Dispatch signal counts for a date (moved Pass 254;
     * dashboard-scope Pass 436 restricts to the actor's organizations).
     *
     * @param array<int,mixed> $organizationIds
     * @return array{delayed:int,postponed:int,cancelled:int,preponned:int}
     */
    public static function dispatchInsightCounts(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        $row = DB::fetchOne(
            "SELECT
                COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(de.dispatch_status, '')) IN ('hold', 'blocked')
                      OR LOWER(COALESCE(de.status_reason, '')) LIKE '%delay%'
                      OR LOWER(COALESCE(de.status_note, '')) LIKE '%delay%'
                      OR LOWER(COALESCE(de.remarks, '')) LIKE '%delay%'
                    THEN 1 ELSE 0 END), 0) AS delayed_count,
                COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(de.status_reason, '')) LIKE '%postpon%'
                      OR LOWER(COALESCE(de.status_note, '')) LIKE '%postpon%'
                      OR LOWER(COALESCE(de.remarks, '')) LIKE '%postpon%'
                    THEN 1 ELSE 0 END), 0) AS postponed_count,
                COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(de.dispatch_status, '')) IN ('cancelled', 'canceled')
                      OR LOWER(COALESCE(de.status_reason, '')) LIKE '%cancel%'
                      OR LOWER(COALESCE(de.status_note, '')) LIKE '%cancel%'
                      OR LOWER(COALESCE(de.remarks, '')) LIKE '%cancel%'
                    THEN 1 ELSE 0 END), 0) AS cancelled_count,
                COALESCE(SUM(CASE
                    WHEN LOWER(COALESCE(de.status_reason, '')) LIKE '%prepon%'
                      OR LOWER(COALESCE(de.status_note, '')) LIKE '%prepon%'
                      OR LOWER(COALESCE(de.remarks, '')) LIKE '%prepon%'
                    THEN 1 ELSE 0 END), 0) AS preponned_count
             FROM dispatch_entries de
             LEFT JOIN products p ON p.id = de.product_id
             WHERE de.dispatch_date = ?
               AND " . $orgSql,
            array_merge([$today], $orgParams)
        ) ?: [];

        return [
            'delayed' => (int)($row['delayed_count'] ?? 0),
            'postponed' => (int)($row['postponed_count'] ?? 0),
            'cancelled' => (int)($row['cancelled_count'] ?? 0),
            'preponned' => (int)($row['preponned_count'] ?? 0),
        ];
    }

    /**
     * Whether a queued (non-terminal) production plan exists for a
     * product from a date (moved Pass 255 from Shell PartPlan composer).
     */
    public static function hasQueuedProductionPlan(int $productId, string $fromDate): bool
    {
        try {
            $row = DB::fetchOne(
                "SELECT id
                 FROM production_plans
                 WHERE product_id = ?
                   AND plan_date >= ?
                   AND LOWER(COALESCE(status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                 ORDER BY plan_date ASC, id ASC
                 LIMIT 1",
                [$productId, $fromDate]
            );
        } catch (\Throwable) {
            return false;
        }

        return is_array($row) && (int)($row['id'] ?? 0) > 0;
    }

    /**
     * Whether a queued (open) QC plan exists for a product from a date
     * (moved Pass 255).
     */
    public static function hasQueuedQcPlan(int $productId, string $fromDate): bool
    {
        try {
            $row = DB::fetchOne(
                "SELECT id
                 FROM qc_plans
                 WHERE product_id = ?
                   AND plan_date >= ?
                   AND LOWER(COALESCE(status, 'open')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                 ORDER BY plan_date ASC, id ASC
                 LIMIT 1",
                [$productId, $fromDate]
            );
        } catch (\Throwable) {
            return false;
        }

        return is_array($row) && (int)($row['id'] ?? 0) > 0;
    }

    /**
     * Recent-activity entity summary row for Manufacturing entity
     * types (moved Pass 255; SQL verbatim). Returns shaped
     * {part_name, date, product_id} or null when not found.
     *
     * @return array{part_name:string,date:string,product_id:int}|null
     */
    public static function recentEntitySummaryRow(string $type, int $entityId): ?array
    {
        try {
            if ($type === 'production_plan') {
                $row = DB::fetchOne(
                    "SELECT
                        pp.plan_date,
                        pp.product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), CONCAT('Part #', pp.product_id)) AS part_name
                     FROM production_plans pp
                     LEFT JOIN products p ON p.id = pp.product_id
                     WHERE pp.id = ?
                     LIMIT 1",
                    [$entityId]
                );
                $dateKey = 'plan_date';
            } elseif ($type === 'qc_plan') {
                $row = DB::fetchOne(
                    "SELECT
                        qp.plan_date,
                        qp.product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), CONCAT('Part #', qp.product_id)) AS part_name
                     FROM qc_plans qp
                     LEFT JOIN products p ON p.id = qp.product_id
                     WHERE qp.id = ?
                     LIMIT 1",
                    [$entityId]
                );
                $dateKey = 'plan_date';
            } elseif ($type === 'daily_order') {
                $row = DB::fetchOne(
                    "SELECT
                        d.order_date,
                        d.product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), CONCAT('Part #', d.product_id)) AS part_name
                     FROM daily_orders d
                     LEFT JOIN products p ON p.id = d.product_id
                     WHERE d.id = ?
                     LIMIT 1",
                    [$entityId]
                );
                $dateKey = 'order_date';
            } else {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($row) || $row === []) {
            return null;
        }

        return [
            'part_name' => trim((string)($row['part_name'] ?? '')),
            'date' => (string)($row[$dateKey] ?? ''),
            'product_id' => (int)($row['product_id'] ?? 0),
        ];
    }

    /**
     * Organization predicate for scoped daily-order / material reads
     * (shared by the Pass 372 chart reads and the Pass 432 alert reads).
     *
     * Mirrors machineOptionsForScope(): member organizations plus legacy
     * NULL-organization rows; an empty (unresolved) membership set falls
     * back to legacy NULL-organization rows only — fail-closed, never global.
     *
     * @param array<int,mixed> $organizationIds
     * @return array{0:string,1:array<int,int>}
     */
    private static function dailyOrderChartOrganizationPredicate(string $alias, array $organizationIds): array
    {
        $orgIds = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $orgIds[$organizationId] = true;
            }
        }
        $column = $alias . '.organization_id';
        if ($orgIds === []) {
            return ['(' . $column . ' IS NULL)', []];
        }
        $ids = array_keys($orgIds);
        return ['(' . $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ') OR ' . $column . ' IS NULL)', $ids];
    }

    /**
     * Daily-order chart dates for scoped products (moved Pass 255; org-scoped Pass 372).
     *
     * Dates come from orders of products in the actor's organizations (plus
     * legacy NULL-organization products); unresolved memberships fail closed
     * to legacy-only instead of leaking global dates.
     *
     * @param array<int,mixed> $organizationIds
     * @return array<int,array<string,mixed>>
     */
    public static function dailyOrderChartDateRows(array $organizationIds = []): array
    {
        [$orgSql, $params] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            return DB::fetchAll(
                'SELECT DISTINCT order_date FROM daily_orders d JOIN products p ON p.id = d.product_id WHERE ' . $orgSql . ' ORDER BY order_date DESC LIMIT 60',
                $params
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Daily-order chart products within the actor's organizations (Pass 372).
     *
     * @param array<int,mixed> $organizationIds
     * @return array<int,array<string,mixed>>
     */
    public static function dailyOrderChartProductRows(array $organizationIds = []): array
    {
        [$orgSql, $params] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        try {
            return DB::fetchAll(
                "SELECT
                p.id AS product_id,
                COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', p.id)) AS product_name,
                COALESCE(
                    NULLIF(TRIM(p.model), ''),
                    CASE
                        WHEN INSTR(COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)), '-') > 0
                        THEN SUBSTRING_INDEX(COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)), '-', 1)
                        ELSE COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id))
                    END
                ) AS model_key,
                COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)) AS parts_number
             FROM products p
             WHERE " . $orgSql . "
             ORDER BY product_name ASC",
                $params
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Daily-order quantities for the given dates/products. Callers must pass
     * organization-scoped product ids (see dailyOrderChartProductRows), which
     * transitively scopes quantities; empty input returns no rows.
     *
     * @param array<int,string> $dates
     * @param array<int,int> $productIds
     * @return array<int,array<string,mixed>>
     */
    public static function dailyOrderChartQuantityRows(array $dates, array $productIds): array
    {
        if ($dates === [] || $productIds === []) {
            return [];
        }
        $datePlaceholders = implode(',', array_fill(0, count($dates), '?'));
        $productPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
        return DB::fetchAll(
            "SELECT
                order_date,
                product_id,
                COALESCE(SUM(COALESCE(qty, 0)), 0) AS total_qty
             FROM daily_orders
             WHERE order_date IN ({$datePlaceholders})
               AND product_id IN ({$productPlaceholders})
             GROUP BY order_date, product_id",
            array_merge($dates, $productIds)
        ) ?: [];
    }

    /**
     * Critical-parts detail rows for a date (moved Pass 256 from the
     * Shell surface composer; alert-scope Pass 432 restricts to the
     * actor's organizations via the ordered product — previously this
     * read was global and leaked other organizations' shortage rows
     * to every workspace user).
     *
     * @param array<int,mixed> $organizationIds
     * @return array<int,array<string,mixed>>
     */
    public static function criticalPartsDetailRows(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        return DB::fetchAll(
            "SELECT
                    d.product_id AS product_id,
                    COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                    COALESCE(SUM(GREATEST(COALESCE(d.shortage_qty, 0), 0)), 0) AS shortage_qty,
                    COALESCE(SUM(COALESCE(d.qty, 0)), 0) AS demand_qty,
                    COALESCE(MAX(COALESCE(d.usable_stock_qty, 0)), 0) AS stock_qty,
                    MIN(COALESCE(d.coverage_pct, 100)) AS min_coverage
                 FROM daily_orders d
                 LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ?
                   AND " . $orgSql . "
                 GROUP BY d.product_id, part_name
                 HAVING shortage_qty > 0 OR min_coverage < 100
                 ORDER BY shortage_qty DESC, min_coverage ASC, part_name ASC
                 LIMIT 8",
            array_merge([$today], $orgParams)
        );
    }

    /**
     * Material-shortage detail rows for a date (moved Pass 256;
     * alert-scope Pass 432 restricts to the actor's organizations via
     * the plan product, mirroring MaterialsAdapter visibility).
     *
     * @param array<int,mixed> $organizationIds
     * @return array<int,array<string,mixed>>
     */
    public static function materialShortageDetailRows(string $today, array $organizationIds = []): array
    {
        [$orgSql, $orgParams] = self::dailyOrderChartOrganizationPredicate('p', $organizationIds);
        return DB::fetchAll(
            "SELECT
                    m.id AS material_id,
                    COALESCE(NULLIF(TRIM(m.material_name), ''), CONCAT('Material #', m.id)) AS material_name,
                    COALESCE(SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100)), 0) AS required_qty,
                    COALESCE(led.on_hand_qty, 0) AS on_hand_qty,
                    COALESCE(res.reserved_qty, 0) AS reserved_qty,
                    GREATEST(
                        COALESCE(SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100)), 0)
                        - (COALESCE(led.on_hand_qty, 0) - COALESCE(res.reserved_qty, 0)),
                        0
                    ) AS shortage_qty,
                    COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom
                 FROM production_plans pp
                 INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                 INNER JOIN products p ON p.id = pp.product_id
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
                   AND " . $orgSql . "
                   AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                   AND COALESCE(pm.is_active, 1) = 1
                 GROUP BY m.id, material_name, uom, led.on_hand_qty, res.reserved_qty
                 HAVING shortage_qty > 0
                 ORDER BY shortage_qty DESC, material_name ASC
                 LIMIT 8",
            array_merge([$today], $orgParams)
        );
    }

    /**
     * Entry-form machine options for an actor scope (moved Pass 256
     * from Shell WorkEntryComposer; SQL verbatim).
     *
     * @param array<int,int> $organizationIds
     * @param array<int,int> $scopeIds
     * @return array<int,array<string,mixed>>
     */
    public static function machineOptionsForScope(array $organizationIds, array $scopeIds): array
    {
        $orgIds = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $orgIds[] = $organizationId;
            }
        }
        $params = [];
        if ($orgIds === []) {
            $orgSql = '(organization_id IS NULL)';
        } else {
            $orgSql = '(organization_id IN (' . implode(',', array_fill(0, count($orgIds), '?')) . ') OR organization_id IS NULL)';
            $params = $orgIds;
        }
        $ids = [];
        foreach ($scopeIds as $scopeId) {
            $scopeId = (int)$scopeId;
            if ($scopeId > 0) {
                $ids[] = $scopeId;
            }
        }
        $sql = $orgSql;
        if ($ids !== []) {
            $sql .= ' AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        }
        try {
            return DB::fetchAll(
                'SELECT id, machine_name, machine_no FROM machines WHERE ' . $sql . ' ORDER BY machine_name LIMIT 100',
                $params
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Pending dispatch entry options (moved Pass 256; SQL verbatim).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function pendingDispatchEntries(): array
    {
        try {
            return DB::fetchAll(
                "SELECT de.id, de.dispatch_date, de.approval_status, de.dispatch_status,
                        COALESCE(NULLIF(TRIM(p.parts_name),''), CONCAT('Part #',de.product_id)) AS part_name
                 FROM dispatch_entries de
                 LEFT JOIN products p ON p.id = de.product_id
                 WHERE de.approval_status IN ('Draft','Pending','draft','pending')
                 ORDER BY de.dispatch_date DESC, de.id DESC LIMIT 50"
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Open production entry options (moved Pass 256; SQL verbatim).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function openProductionEntries(): array
    {
        try {
            return DB::fetchAll(
                "SELECT pe.id, pe.production_date, pe.status, pe.produced_qty, pe.rejected_qty,
                        COALESCE(NULLIF(TRIM(p.parts_name),''), CONCAT('Part #',pe.product_id)) AS part_name
                 FROM production_entries pe
                 LEFT JOIN products p ON p.id = pe.product_id
                 WHERE pe.status IN ('Draft','In Progress','draft','in_progress')
                 ORDER BY pe.production_date DESC, pe.id DESC LIMIT 50"
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Delay-anchor plan options under caller-built scope predicates
     * (moved Pass 256; SQL verbatim). Scope fragments are built by
     * the caller from the established admission services.
     *
     * @param array<int,int> $scopeParams
     * @param array<int,int> $partParams
     * @return array<int,array<string,mixed>>
     */
    public static function delayPlanOptions(string $scopeSql, array $scopeParams, string $partSql, array $partParams): array
    {
        try {
            return DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status,
                        COALESCE(NULLIF(TRIM(pr.parts_name),''), CONCAT('Part #',pp.product_id)) AS part_name,
                        COALESCE(NULLIF(TRIM(m.machine_name),''), CONCAT('Machine #',pp.machine_id)) AS machine_name
                 FROM production_plans pp
                 LEFT JOIN products pr ON pr.id = pp.product_id
                 LEFT JOIN machines m ON m.id = pp.machine_id
                 WHERE " . $scopeSql . $partSql . "
                   AND LOWER(COALESCE(pp.status,'')) NOT IN ('completed','cancelled','canceled','closed')
                 ORDER BY pp.plan_date DESC, pp.id DESC LIMIT 100",
                array_merge($scopeParams, $partParams)
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Open daily-order options (moved Pass 256; SQL verbatim).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function openOrders(): array
    {
        try {
            return DB::fetchAll(
                "SELECT id, order_date, status FROM daily_orders
                 ORDER BY order_date DESC, id DESC LIMIT 50"
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Machine row by id for save-path admission checks (Pass 256;
     * moved from Shell Work Entry lookups).
     *
     * @return array<string,mixed>|null
     */
    public static function findMachineById(int $machineId): ?array
    {
        if ($machineId <= 0) {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT id, organization_id, is_active FROM machines WHERE id = ? LIMIT 1', [$machineId]);
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Machine row by machine number for import identity resolution
     * (Pass 313; mirrors findMachineById columns/semantics).
     *
     * @return array<string,mixed>|null
     */
    public static function findMachineByNo(string $machineNo): ?array
    {
        $machineNo = trim($machineNo);
        if ($machineNo === '') {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT id, organization_id, is_active FROM machines WHERE machine_no = ? LIMIT 1', [$machineNo]);
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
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
