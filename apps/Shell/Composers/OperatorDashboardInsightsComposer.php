<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\DB;

final class OperatorDashboardInsightsComposer
{
    /**
     * Eligible organization ids for the current actor (alert-scope
     * Pass 432, mirroring OperatorSurfaceComposer): unresolved
     * evidence yields [] and owning services fail closed to legacy
     * NULL-organization rows only. Memoized per request.
     *
     * @return array<int,int>
     */
    private static function resolveEligibleOrganizationIds(): array
    {
        static $organizationIds = null;
        if ($organizationIds !== null) {
            return $organizationIds;
        }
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

    public static function buildOrdersInsights(callable $tr): array
    {
        $today = new \DateTimeImmutable('today');
        $todayStr = $today->format('Y-m-d');

        try {
            $todayCount = self::countOrdersBetween($todayStr, $todayStr);
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildOrdersInsights: ' . $e->getMessage());
            return ['today' => '--', 'trends' => []];
        }

        $dayPrevDate = $today->modify('-1 day');
        $dayPrevCount = self::countOrdersBetween($dayPrevDate->format('Y-m-d'), $dayPrevDate->format('Y-m-d'));

        $weekStart = $today->modify('monday this week');
        $weekElapsedDays = (int)$today->diff($weekStart)->format('%a') + 1;
        $weekCurrentCount = self::countOrdersBetween($weekStart->format('Y-m-d'), $todayStr);
        $prevWeekStart = $weekStart->modify('-7 days');
        $prevWeekEnd = $prevWeekStart->modify('+' . ($weekElapsedDays - 1) . ' days');
        $weekPrevCount = self::countOrdersBetween($prevWeekStart->format('Y-m-d'), $prevWeekEnd->format('Y-m-d'));

        $monthStart = $today->modify('first day of this month');
        $monthCurrentCount = self::countOrdersBetween($monthStart->format('Y-m-d'), $todayStr);
        $monthDayIndex = (int)$today->format('j');
        $prevMonthStart = $monthStart->modify('-1 month');
        $prevMonthLastDay = (int)$prevMonthStart->format('t');
        $prevMonthDay = min($monthDayIndex, $prevMonthLastDay);
        $prevMonthEnd = $prevMonthStart->setDate((int)$prevMonthStart->format('Y'), (int)$prevMonthStart->format('m'), $prevMonthDay);
        $monthPrevCount = self::countOrdersBetween($prevMonthStart->format('Y-m-d'), $prevMonthEnd->format('Y-m-d'));

        $yearStart = $today->setDate((int)$today->format('Y'), 1, 1);
        $yearCurrentCount = self::countOrdersBetween($yearStart->format('Y-m-d'), $todayStr);
        $yearDayIndex = (int)$today->format('z');
        $prevYearStart = $yearStart->modify('-1 year');
        $prevYearEnd = $prevYearStart->modify('+' . $yearDayIndex . ' days');
        $yearPrevCount = self::countOrdersBetween($prevYearStart->format('Y-m-d'), $prevYearEnd->format('Y-m-d'));

        $barRaw = [
            ['period' => $tr('operator.dashboard.period_day', 'Day'), 'value' => self::sumOrderedPartsBetween($todayStr, $todayStr)],
            ['period' => $tr('operator.dashboard.period_week', 'Week'), 'value' => self::sumOrderedPartsBetween($weekStart->format('Y-m-d'), $todayStr)],
            ['period' => $tr('operator.dashboard.period_month', 'Month'), 'value' => self::sumOrderedPartsBetween($monthStart->format('Y-m-d'), $todayStr)],
            ['period' => $tr('operator.dashboard.period_year', 'Year'), 'value' => self::sumOrderedPartsBetween($yearStart->format('Y-m-d'), $todayStr)],
        ];
        $maxBarValue = 0;
        foreach ($barRaw as $barItem) {
            $maxBarValue = max($maxBarValue, (int)($barItem['value'] ?? 0));
        }
        $bars = [];
        foreach ($barRaw as $barItem) {
            $value = (int)($barItem['value'] ?? 0);
            $bars[] = [
                'period' => (string)($barItem['period'] ?? ''),
                'value' => $value,
                'value_label' => number_format($value, 0, '.', ''),
                'percent' => $maxBarValue > 0 ? round(($value / $maxBarValue) * 100, 2) : 0.0,
            ];
        }

        return [
            'today' => $todayCount,
            'trends' => [
                self::makeDeltaTrend($tr('operator.dashboard.period_day', 'Day'), $todayCount, $dayPrevCount),
                self::makeDeltaTrend($tr('operator.dashboard.period_week', 'Week'), $weekCurrentCount, $weekPrevCount),
                self::makeDeltaTrend($tr('operator.dashboard.period_month', 'Month'), $monthCurrentCount, $monthPrevCount),
                self::makeDeltaTrend($tr('operator.dashboard.period_year', 'Year'), $yearCurrentCount, $yearPrevCount),
            ],
            'bars' => $bars,
        ];
    }

    public static function buildPartsInsights(): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');

        try {
            $insights = \Apps\Manufacturing\Services\ProductionKpiReadService::criticalPartsInsights($today, self::resolveEligibleOrganizationIds());
            $countRow = ['c' => $insights['count']];
            $topRows = $insights['rows'];
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildPartsInsights: ' . $e->getMessage());
            return ['count' => '--', 'items' => []];
        }

        $items = [];
        foreach ((array)$topRows as $topRow) {
            $name = trim((string)($topRow['part_name'] ?? ''));
            if ($name !== '') {
                $items[] = $name;
            }
        }

        return ['count' => (int)($countRow['c'] ?? 0), 'items' => $items];
    }

    public static function buildOverstockInsights(callable $tr): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $strictCount = 0;

        try {
            $insights = \Apps\Manufacturing\Services\ProductionKpiReadService::overstockInsights($today, self::resolveEligibleOrganizationIds());
            $strictCount = $insights['strict_count'];
            $topRows = $insights['rows'];
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildOverstockInsights: ' . $e->getMessage());
            return ['count' => '--', 'items' => []];
        }

        $items = [];
        foreach ((array)$topRows as $topRow) {
            $name = trim((string)($topRow['part_name'] ?? ''));
            $daysCover = (float)($topRow['days_cover'] ?? 0);
            if ($name === '') {
                continue;
            }
            $items[] = $name . ' (' . number_format($daysCover, 1, '.', '') . ' ' . $tr('operator.dashboard.days', 'days') . ')';
        }

        return [
            'count' => $strictCount > 0 ? $strictCount : count($items),
            'items' => $items,
        ];
    }

    public static function buildWasteInsights(): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');

        try {
            $insights = \Apps\Manufacturing\Services\ProductionKpiReadService::wasteInsights($today, self::resolveEligibleOrganizationIds());
            $totalRow = ['total_waste' => $insights['total']];
            $topRows = $insights['rows'];
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildWasteInsights: ' . $e->getMessage());
            return ['total' => '--', 'items' => []];
        }

        $items = [];
        foreach ((array)$topRows as $topRow) {
            $name = trim((string)($topRow['part_name'] ?? ''));
            $wasteQty = (float)($topRow['waste_qty'] ?? 0);
            if ($name === '' || $wasteQty <= 0) {
                continue;
            }
            $items[] = $name . ' (' . number_format($wasteQty, 0, '.', '') . ')';
        }

        return [
            'total' => (string)number_format((float)($totalRow['total_waste'] ?? 0), 0, '.', ''),
            'items' => $items,
        ];
    }

    public static function buildZairyoInsights(): array
    {
        try {
            // Manufacturing-owned read (Pass 252): Shell no longer
            // queries plans/materials/ledgers directly for this tile.
            require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
            $insights = \Apps\Manufacturing\Services\ProductionKpiReadService::materialShortageInsights(date('Y-m-d'), self::resolveEligibleOrganizationIds());
            $countRow = ['c' => $insights['count']];
            $rows = $insights['rows'];
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildZairyoInsights: ' . $e->getMessage());
            return ['count' => '--', 'items' => []];
        }

        $items = [];
        foreach ((array)$rows as $row) {
            $name = trim((string)($row['material_name'] ?? ''));
            $qty = (float)($row['shortage_qty'] ?? 0);
            $uom = trim((string)($row['uom'] ?? $row['unit'] ?? 'kg'));
            if ($name === '' || $qty <= 0.0001) {
                continue;
            }
            $items[] = $name . ' (' . number_format($qty, 2, '.', '') . ' ' . ($uom !== '' ? $uom : 'kg') . ')';
        }

        return [
            'count' => (int)($countRow['c'] ?? 0),
            'items' => $items,
        ];
    }

    public static function buildDispatchInsights(callable $tr): array
    {
        $today = date('Y-m-d');

        try {
            $counts = \Apps\Manufacturing\Services\ProductionKpiReadService::dispatchInsightCounts($today, self::resolveEligibleOrganizationIds());
            $row = [
                'delayed_count' => $counts['delayed'],
                'postponed_count' => $counts['postponed'],
                'cancelled_count' => $counts['cancelled'],
                'preponned_count' => $counts['preponned'],
            ];
        } catch (\Throwable $e) {
            error_log('OperatorDashboardInsightsComposer::buildDispatchInsights: ' . $e->getMessage());
            return ['total' => '--', 'items' => []];
        }

        $delayed = (int)($row['delayed_count'] ?? 0);
        $postponed = (int)($row['postponed_count'] ?? 0);
        $cancelled = (int)($row['cancelled_count'] ?? 0);
        $preponned = (int)($row['preponned_count'] ?? 0);

        $items = [
            $tr('operator.dashboard.dispatch_delayed', 'Delayed') . ' (' . $delayed . ')',
            $tr('operator.dashboard.dispatch_postponed', 'Postponed') . ' (' . $postponed . ')',
            $tr('operator.dashboard.dispatch_cancelled', 'Cancelled') . ' (' . $cancelled . ')',
            $tr('operator.dashboard.dispatch_preponned', 'Preponed') . ' (' . $preponned . ')',
        ];

        return [
            'total' => $delayed + $postponed + $cancelled + $preponned,
            'items' => $items,
        ];
    }

    private static function countOrdersBetween(string $fromDate, string $toDate): int
    {
        return \Apps\Manufacturing\Services\ProductionKpiReadService::ordersCountBetween($fromDate, $toDate, self::resolveEligibleOrganizationIds());
    }

    private static function sumOrderedPartsBetween(string $fromDate, string $toDate): int
    {
        return \Apps\Manufacturing\Services\ProductionKpiReadService::orderedPartsSumBetween($fromDate, $toDate, self::resolveEligibleOrganizationIds());
    }

    private static function makeDeltaTrend(string $period, int $current, int $previous): array
    {
        $delta = $current - $previous;
        $tone = $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat');

        if ($previous === 0) {
            $deltaPct = $current === 0 ? 0.0 : 100.0;
        } else {
            $deltaPct = ($delta / $previous) * 100;
        }

        return [
            'period' => $period,
            'delta_label' => sprintf('%+d (%0.1f%%)', $delta, $deltaPct),
            'tone' => $tone,
        ];
    }
}
