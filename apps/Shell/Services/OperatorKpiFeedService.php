<?php

declare(strict_types=1);

namespace Apps\Shell\Services;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';

/**
 * OperatorKpiFeedService
 *
 * Provides lightweight scalar KPI counts for the live-polling JSON endpoint
 * /u/kpi-feed. Mirrors the value returned by OperatorSurfaceComposer dashboard
 * tile builders but executes a single cheap query per metric.
 *
 * Used by: apps/Shell/routes.php GET /u/kpi-feed
 */
final class OperatorKpiFeedService
{
    /**
     * Return an array of {key, value} pairs for the six dashboard tiles.
     * All values are safe for JSON encoding. Queries are intentionally simple.
     *
     * @return array<int, array{key:string,value:string}>
     */
    public static function getKpis(): array
    {
        $today = date('Y-m-d');

        return [
            ['key' => 'orders',    'value' => (string)self::ordersToday($today)],
            ['key' => 'parts',     'value' => (string)self::criticalPartsToday($today)],
            ['key' => 'overstock', 'value' => (string)self::overstockToday($today)],
            ['key' => 'plans',     'value' => (string)self::wasteToday($today)],
            ['key' => 'processing','value' => (string)self::materialShortageToday($today)],
            ['key' => 'dispatch',  'value' => (string)self::dispatchProblemsToday($today)],
        ];
    }

    private static function ordersToday(string $today): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::ordersCountForDate($today);
    }

    private static function criticalPartsToday(string $today): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::criticalPartsCountForDate($today);
    }

    private static function overstockToday(string $today): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::overstockCountForDate($today);
    }

    private static function wasteToday(string $today): string
    {
        // Manufacturing-owned read (Pass 251): Shell no longer queries
        // production_entries directly for this KPI.
        return number_format(\Apps\Manufacturing\Services\ProductionKpiReadService::rejectedQuantityForDate($today), 0, '.', '');
    }

    private static function materialShortageToday(string $today): int
    {
        // Manufacturing-owned read (Pass 251): Shell no longer queries
        // material_ledger/plans directly for this KPI.
        return \Apps\Manufacturing\Services\ProductionKpiReadService::materialShortageCountForDate($today);
    }

    private static function dispatchProblemsToday(string $today): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::dispatchProblemsCountForDate($today);
    }
}
