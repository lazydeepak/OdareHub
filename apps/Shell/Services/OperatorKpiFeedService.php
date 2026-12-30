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
        $organizationIds = self::resolveEligibleOrganizationIds();

        return [
            ['key' => 'orders',    'value' => (string)self::ordersToday($today, $organizationIds)],
            ['key' => 'parts',     'value' => (string)self::criticalPartsToday($today, $organizationIds)],
            ['key' => 'overstock', 'value' => (string)self::overstockToday($today, $organizationIds)],
            ['key' => 'plans',     'value' => (string)self::wasteToday($today, $organizationIds)],
            ['key' => 'processing','value' => (string)self::materialShortageToday($today, $organizationIds)],
            ['key' => 'dispatch',  'value' => (string)self::dispatchProblemsToday($today, $organizationIds)],
        ];
    }

    /**
     * Eligible organization ids for the current actor (alert-scope
     * Pass 432): unresolved evidence yields [] and owning services
     * fail closed to legacy NULL-organization rows only.
     *
     * @return array<int,int>
     */
    private static function resolveEligibleOrganizationIds(): array
    {
        $organizationIds = [];
        try {
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
            if (($memberships['state'] ?? '') === 'ok') {
                foreach ((array)($memberships['ids'] ?? []) as $membershipId) {
                    $membershipId = (int)$membershipId;
                    if ($membershipId > 0) {
                        $organizationIds[] = $membershipId;
                    }
                }
            }
        } catch (\Throwable) {
            $organizationIds = [];
        }
        return $organizationIds;
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function ordersToday(string $today, array $organizationIds = []): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::ordersCountForDate($today, $organizationIds);
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function criticalPartsToday(string $today, array $organizationIds = []): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::criticalPartsCountForDate($today, $organizationIds);
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function overstockToday(string $today, array $organizationIds = []): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::overstockCountForDate($today, $organizationIds);
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function wasteToday(string $today, array $organizationIds = []): string
    {
        // Manufacturing-owned read (Pass 251): Shell no longer queries
        // production_entries directly for this KPI.
        return number_format(\Apps\Manufacturing\Services\ProductionKpiReadService::rejectedQuantityForDate($today, $organizationIds), 0, '.', '');
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function materialShortageToday(string $today, array $organizationIds = []): int
    {
        // Manufacturing-owned read (Pass 251): Shell no longer queries
        // material_ledger/plans directly for this KPI.
        return \Apps\Manufacturing\Services\ProductionKpiReadService::materialShortageCountForDate($today, $organizationIds);
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function dispatchProblemsToday(string $today, array $organizationIds = []): int
    {
        // Manufacturing-owned read (Pass 253): Shell KPI tiles delegate
        // to ProductionKpiReadService (no direct Manufacturing queries).
        return \Apps\Manufacturing\Services\ProductionKpiReadService::dispatchProblemsCountForDate($today, $organizationIds);
    }
}
