<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use App\Core\DB;
use App\Core\HandoffEngine;

/**
 * Responsibility: QC leader dashboard datasets — run-now plans,
 * pending quantities, failed/recheck queue, ready-to-dispatch and
 * backlog evidence, scoped by actor part/organization predicates.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: App\Core\DB, HandoffEngine ownership board,
 * platform user-context contract (scope resolution).
 * Authorization: scope is resolved before any query; owned products
 * require membership, legacy NULL-org products follow the documented
 * legacy lane; recorded quantities are evidence only and never
 * certify approval, readiness, or release authority.
 * Key Side Effects: read-only; optional exact-plan filter narrows
 * every dataset for drill-downs (Pass 307).
 * Tables: qc_plans, qc_entries, production_entries, daily_orders,
 * dispatch_entries (reads).
 */
final class QcLeaderDashboardService
{
    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed>|null $user
     * @return array<string,mixed>
     */
    public static function build(array $input, ?array $user = null): array
    {
        $today = date('Y-m-d');
        $date = self::normalizeDate((string)($input['date'] ?? $today), $today);
        $priority = trim((string)($input['priority'] ?? ''));
        $ctx = platform_user_context_contract()->resolveUserContext($user);
        $scope = (array)($ctx['scope'] ?? []);
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? [])), static fn (int $v): bool => $v > 0));
        $taskTypes = array_values(array_filter(array_map(static fn (string $v): string => strtolower(trim($v)), (array)($scope['task_types'] ?? [])), static fn (string $v): bool => $v !== ''));
        $allowQcTasks = empty($taskTypes)
            || in_array('qc', $taskTypes, true)
            || in_array('qc_check', $taskTypes, true)
            || in_array('quality', $taskTypes, true);

        if (!$allowQcTasks) {
            $partIds = [-1];
        }

        $productionPlanId = (int)($input['production_plan_id'] ?? 0);
        $runNow = self::fetchRunNow($date, $priority, $partIds, $user);
        if ($productionPlanId > 0) {
            $runNow = array_values(array_filter($runNow, static fn (array $row): bool => (int)($row['production_plan_id'] ?? 0) === $productionPlanId));
        }
        $pendingQc = self::fetchPendingQc($date, $partIds, $user, $productionPlanId);
        $failedQueue = self::fetchFailedQueue($date, $partIds, $user, $productionPlanId);
        if ($productionPlanId > 0) {
            $failedQueue = array_values(array_filter($failedQueue, static fn (array $row): bool => (int)($row['production_plan_id'] ?? 0) === $productionPlanId));
        }
        $readyDispatch = self::fetchReadyForDispatch($partIds, $user, $productionPlanId);
        $backlog = self::fetchBacklogByPriority($date, $partIds, $user);

        $urgentCount = 0;
        foreach ($runNow as $row) {
            if ((bool)($row['is_overdue'] ?? false)) {
                $urgentCount++;
            }
        }
        foreach ($failedQueue as $row) {
            if ((float)($row['fail_qty'] ?? 0) > 0 || strtolower((string)($row['status'] ?? '')) === 'recheck') {
                $urgentCount++;
            }
        }

        $sla = self::buildSlaIndicators($date, $runNow, $pendingQc, $failedQueue);

        $kpi = [
            'run_now' => count($runNow),
            'pending_qc' => count($pendingQc),
            'failed_recheck' => count($failedQueue),
            'ready_dispatch' => count($readyDispatch),
            'urgent' => $urgentCount,
            'overdue' => (int)($sla['overdue_plans'] ?? 0),
        ];

        return [
            'today' => $today,
            'date' => $date,
            'priority' => $priority,
            'filters' => [
                'priorities' => self::priorityOptions(),
            ],
            'kpi' => $kpi,
            'run_now' => $runNow,
            'pending_qc' => $pendingQc,
            'failed_recheck' => $failedQueue,
            'ready_dispatch' => $readyDispatch,
            'backlog_by_priority' => $backlog,
            'sla' => $sla,
            'production_plan_id' => $productionPlanId,
            'role_slug' => strtolower(trim((string)($user['role'] ?? ''))),
            'scope' => $scope,
            'ownership_board' => HandoffEngine::workboardForOwner('QC Leader'),
        ];
    }

    /**
     * Accept only strict Y-m-d calendar dates (round-trip formatted).
     *
     * Empty/malformed values fall back so dashboard filters never query
     * with a partially parsed date.
     */
    private static function normalizeDate(string $date, string $fallback): string
    {
        if ($date === '') {
            return $fallback;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            return $fallback;
        }
        return $date;
    }

    /**
     * @return array<int,string>
     */
    private static function priorityOptions(): array
    {
        return ['Critical', 'High', 'Normal', 'Low'];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function fetchRunNow(string $date, string $priority, array $partIds, ?array $user = null): array
    {
        $params = [$date, $date];
        $prioritySql = '';
        if ($priority !== '') {
            $prioritySql = ' AND q.priority = ?';
            $params[] = $priority;
        }
        $partScopeSql = self::partScopeSql('q.product_id', $partIds, $params);
        $orgPredicate = self::productOrgPredicate($user, 'p.organization_id', $params);

        $rows = DB::fetchAll(
            "SELECT
                q.id,
                q.plan_date,
                q.required_date,
                q.priority,
                q.status,
                q.product_id,
                q.daily_order_id,
                q.production_entry_id,
                q.planned_qty,
                p.parts_name,
                p.parts_number,
                COALESCE(qc.checked_qty, 0) AS checked_qty,
                COALESCE(qc.pass_qty, 0) AS pass_qty,
                COALESCE(qc.fail_qty, 0) AS fail_qty,
                COALESCE(qc.open_entry_count, 0) AS open_entry_count,
                qc.open_entry_id,
                COALESCE(d.coverage_pct, 100) AS coverage_pct,
                COALESCE(d.shortage_qty, 0) AS shortage_qty,
                CASE
                    WHEN COALESCE(q.required_date, q.plan_date) < ? THEN 1
                    ELSE 0
                END AS is_overdue
            FROM qc_plans q
            INNER JOIN products p ON p.id = q.product_id
            LEFT JOIN daily_orders d ON d.id = q.daily_order_id
            LEFT JOIN (
                SELECT
                    qc_plan_id,
                    SUM(checked_qty) AS checked_qty,
                    SUM(pass_qty) AS pass_qty,
                    SUM(fail_qty) AS fail_qty,
                    SUM(CASE WHEN LOWER(COALESCE(status, '')) = 'open' THEN 1 ELSE 0 END) AS open_entry_count,
                    MIN(CASE WHEN LOWER(COALESCE(status, '')) = 'open' THEN id ELSE NULL END) AS open_entry_id
                FROM qc_entries
                GROUP BY qc_plan_id
            ) qc ON qc.qc_plan_id = q.id
            WHERE LOWER(COALESCE(q.status, '')) NOT IN ('closed', 'completed', 'cancelled', 'canceled')
              AND q.plan_date <= ?
                            {$partScopeSql}{$orgPredicate}
              {$prioritySql}
            ORDER BY
                is_overdue DESC,
                CASE LOWER(COALESCE(q.priority, 'normal'))
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'low' THEN 4
                    ELSE 5
                END ASC,
                COALESCE(q.required_date, q.plan_date) ASC,
                q.id ASC",
            $params
        );

        foreach ($rows as &$row) {
            $planned = (float)($row['planned_qty'] ?? 0);
            $checked = (float)($row['checked_qty'] ?? 0);
            $remaining = max(0.0, $planned - $checked);
            $row['remaining_qty'] = round($remaining, 2);
            $row['is_urgent'] = (int)($row['is_overdue'] ?? 0) === 1 || strtolower((string)($row['priority'] ?? '')) === 'critical';
            $row['production_plan_id'] = self::resolveRunNowProductionPlanId($row);
        }
        unset($row);

        return array_values(array_filter($rows, static function (array $r): bool {
            return (float)($r['remaining_qty'] ?? 0) > 0 || (int)($r['open_entry_count'] ?? 0) > 0;
        }));
    }

    /**
     * Resolve the production plan an exact inspection should be recorded
     * against for RunNow context propagation: the QC plan's pinned
     * production entry first, then the latest linked inspection entry's
     * plan, then the earliest plan referencing the QC plan's daily order.
     * Read-only navigation aid; recording admission revalidates
     * server-side against the locked entry chain.
     *
     * @param array<string,mixed> $row
     */
    private static function resolveRunNowProductionPlanId(array $row): int
    {
        $entryId = (int)($row['production_entry_id'] ?? 0);
        if ($entryId > 0) {
            $planId = (int)(DB::fetchOne('SELECT production_plan_id FROM production_entries WHERE id = ? LIMIT 1', [$entryId])['production_plan_id'] ?? 0);
            if ($planId > 0) {
                return $planId;
            }
        }
        $qcPlanId = (int)($row['id'] ?? 0);
        if ($qcPlanId > 0) {
            $planId = (int)(DB::fetchOne('SELECT production_plan_id FROM qc_entries WHERE qc_plan_id = ? AND production_plan_id IS NOT NULL ORDER BY id DESC LIMIT 1', [$qcPlanId])['production_plan_id'] ?? 0);
            if ($planId > 0) {
                return $planId;
            }
        }
        $dailyOrderId = (int)($row['daily_order_id'] ?? 0);
        if ($dailyOrderId > 0) {
            $planId = (int)(DB::fetchOne("SELECT id FROM production_plans WHERE reference_doctype = 'DailyOrder' AND reference_name = ? ORDER BY plan_date ASC, id ASC LIMIT 1", [(string)$dailyOrderId])['id'] ?? 0);
            if ($planId > 0) {
                return $planId;
            }
        }
        return 0;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function fetchPendingQc(string $date, array $partIds, ?array $user = null, int $productionPlanId = 0): array
    {
        $params = [$date];
        $partScopeSql = self::partScopeSql('pe.product_id', $partIds, $params);
        $orgPredicate = self::productOrgPredicate($user, 'p.organization_id', $params);
        $planSql = '';
        if ($productionPlanId > 0) {
            $planSql = ' AND pe.production_plan_id = ?';
            $params[] = $productionPlanId;
        }
        return DB::fetchAll(
            "SELECT
                pe.id AS production_entry_id,
                pe.production_plan_id,
                pe.production_date,
                pe.product_id,
                pe.good_qty,
                pe.machine_id,
                COALESCE(NULLIF(TRIM(m.machine_name), ''), COALESCE(NULLIF(TRIM(m.machine_no), ''), '-')) AS machine_label,
                p.parts_name,
                p.parts_number,
                COALESCE(qe.checked_qty, 0) AS checked_qty,
                GREATEST(pe.good_qty - COALESCE(qe.checked_qty, 0), 0) AS pending_qty,
                COALESCE(d.coverage_pct, 100) AS coverage_pct,
                COALESCE(d.shortage_qty, 0) AS shortage_qty,
                CASE
                    WHEN pe.production_date < ? THEN 1
                    ELSE 0
                END AS is_overdue
            FROM production_entries pe
            INNER JOIN products p ON p.id = pe.product_id
            LEFT JOIN machines m ON m.id = pe.machine_id
            LEFT JOIN (
                SELECT product_id, DATE(created_at) AS qc_date, SUM(checked_qty) AS checked_qty
                FROM qc_entries
                GROUP BY product_id, DATE(created_at)
            ) qe ON qe.product_id = pe.product_id
               AND qe.qc_date = pe.production_date
            LEFT JOIN (
                SELECT product_id, MIN(COALESCE(coverage_pct, 100)) AS coverage_pct, SUM(COALESCE(shortage_qty, 0)) AS shortage_qty
                FROM daily_orders
                WHERE LOWER(COALESCE(status, '')) NOT IN ('closed', 'completed', 'cancelled', 'canceled')
                GROUP BY product_id
            ) d ON d.product_id = pe.product_id
            WHERE pe.good_qty > COALESCE(qe.checked_qty, 0)
                            {$partScopeSql}{$orgPredicate}{$planSql}
            ORDER BY is_overdue DESC, pe.production_date ASC, pe.id ASC
            LIMIT 200",
            $params
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function fetchFailedQueue(string $date, array $partIds, ?array $user = null, int $productionPlanId = 0): array
    {
        $params = [$date];
        $partScopeSql = self::partScopeSql('q.product_id', $partIds, $params);
        $orgPredicate = self::productOrgPredicate($user, 'p.organization_id', $params);
        $planSql = '';
        if ($productionPlanId > 0) {
            // Rows without a persisted plan link may still resolve to the
            // plan (qc_plan/daily_order chain) after fetch; build()
            // post-filters those by the resolved production_plan_id.
            $planSql = ' AND (q.production_plan_id = ? OR q.production_plan_id IS NULL)';
            $params[] = $productionPlanId;
        }
        $rows = DB::fetchAll(
            "SELECT
                q.id,
                q.product_id,
                q.qc_plan_id,
                q.production_plan_id,
                q.daily_order_id,
                q.checked_qty,
                q.pass_qty,
                q.fail_qty,
                q.status,
                q.approval_status,
                q.remarks,
                q.updated_at,
                pe.machine_id,
                COALESCE(NULLIF(TRIM(m.machine_name), ''), COALESCE(NULLIF(TRIM(m.machine_no), ''), '-')) AS machine_label,
                p.parts_name,
                p.parts_number,
                COALESCE(d.coverage_pct, 100) AS coverage_pct,
                COALESCE(d.shortage_qty, 0) AS shortage_qty,
                CASE
                    WHEN DATE(COALESCE(q.updated_at, q.created_at)) < ? THEN 1
                    ELSE 0
                END AS stale
            FROM qc_entries q
            INNER JOIN products p ON p.id = q.product_id
            LEFT JOIN production_entries pe ON pe.id = q.production_entry_id
            LEFT JOIN machines m ON m.id = pe.machine_id
            LEFT JOIN daily_orders d ON d.id = q.daily_order_id
                WHERE (q.fail_qty > 0
                    OR LOWER(COALESCE(q.status, '')) IN ('recheck', 'failed', 'hold'))
                            {$partScopeSql}{$orgPredicate}{$planSql}
            ORDER BY stale DESC, q.fail_qty DESC, q.id DESC
            LIMIT 200",
            $params
        ) ?: [];

        foreach ($rows as &$failedRow) {
            if ((int)($failedRow['production_plan_id'] ?? 0) <= 0) {
                $failedRow['production_plan_id'] = self::resolveRunNowProductionPlanId([
                    'production_entry_id' => 0,
                    'id' => (int)($failedRow['qc_plan_id'] ?? 0),
                    'daily_order_id' => (int)($failedRow['daily_order_id'] ?? 0),
                ]);
            }
        }
        unset($failedRow);

        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function fetchBacklogByPriority(string $date, array $partIds, ?array $user = null): array
    {
        $params = [$date];
        $partScopeSql = self::partScopeSql('q.product_id', $partIds, $params);
        $orgPredicate = self::productOrgPredicate($user, '(SELECT p2.organization_id FROM products p2 WHERE p2.id = q.product_id)', $params);
        return DB::fetchAll(
            "SELECT
                q.priority,
                COUNT(*) AS open_plans,
                SUM(GREATEST(q.planned_qty - COALESCE(qc.checked_qty, 0), 0)) AS pending_qty,
                SUM(CASE WHEN COALESCE(q.required_date, q.plan_date) < ? THEN 1 ELSE 0 END) AS overdue_plans
            FROM qc_plans q
            LEFT JOIN (
                SELECT qc_plan_id, SUM(checked_qty) AS checked_qty
                FROM qc_entries
                GROUP BY qc_plan_id
            ) qc ON qc.qc_plan_id = q.id
            WHERE LOWER(COALESCE(q.status, '')) NOT IN ('closed', 'completed', 'cancelled', 'canceled')
                            {$partScopeSql}{$orgPredicate}
            GROUP BY q.priority
            ORDER BY
                CASE LOWER(COALESCE(q.priority, 'normal'))
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'low' THEN 4
                    ELSE 5
                END ASC",
            $params
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function fetchReadyForDispatch(array $partIds, ?array $user = null, int $productionPlanId = 0): array
    {
        $params = [];
        $partScopeSql = self::partScopeSql('q.product_id', $partIds, $params);
        $orgPredicate = self::productOrgPredicate($user, 'p.organization_id', $params);
        $planSql = '';
        if ($productionPlanId > 0) {
            $planSql = ' AND q.production_plan_id = ?';
            $params[] = $productionPlanId;
        }
        return DB::fetchAll(
            "SELECT
                q.id AS qc_entry_id,
                q.product_id,
                q.daily_order_id,
                p.parts_name,
                p.parts_number,
                q.pass_qty,
                COALESCE(disp.dispatched_qty, 0) AS dispatched_qty,
                GREATEST(q.pass_qty - COALESCE(disp.dispatched_qty, 0), 0) AS ready_qty,
                q.status,
                q.updated_at
            FROM qc_entries q
            INNER JOIN products p ON p.id = q.product_id
            LEFT JOIN (
                SELECT qc_entry_id, SUM(dispatchable_qty) AS dispatched_qty
                FROM dispatch_entries
                GROUP BY qc_entry_id
            ) disp ON disp.qc_entry_id = q.id
            WHERE q.pass_qty > COALESCE(disp.dispatched_qty, 0)
              AND LOWER(COALESCE(q.status, '')) NOT IN ('cancelled', 'canceled')
              {$partScopeSql}{$orgPredicate}{$planSql}
            ORDER BY ready_qty DESC, q.id DESC
            LIMIT 200",
            $params
        );
    }

    /**
     * Product-organization admission for leader datasets (Pass 18):
     * owned products require membership; legacy null-owned products
     * remain visible (documented legacy policy). A null user (display
     * and legacy callers) keeps the previous unfiltered behavior.
     *
     * @param array<int,mixed> $params
     */
    private static function productOrgPredicate(?array $user, string $orgColumn, array &$params): string
    {
        if ($user === null) {
            return '';
        }
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        } catch (\Throwable) {
            return ' AND (' . $orgColumn . ' IS NULL)';
        }
        $ids = [];
        if (($memberships['state'] ?? '') === 'ok') {
            foreach ((array)($memberships['ids'] ?? []) as $membershipId) {
                $membershipId = (int)$membershipId;
                if ($membershipId > 0) {
                    $ids[] = $membershipId;
                }
            }
        }
        if ($ids === []) {
            return ' AND (' . $orgColumn . ' IS NULL)';
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach ($ids as $id) {
            $params[] = $id;
        }
        return ' AND (' . $orgColumn . " IN ({$placeholders}) OR {$orgColumn} IS NULL)";
    }

    /**
     * Append a parameterized part-id predicate, or no predicate when unrestricted.
     *
     * Empty $partIds intentionally means "no part restriction" for this
     * dashboard scope; callers must not use this helper to encode a deny.
     * Parameters are appended by reference.
     */
    private static function partScopeSql(string $column, array $partIds, array &$params): string
    {
        if (empty($partIds)) {
            return '';
        }

        $placeholders = implode(',', array_fill(0, count($partIds), '?'));
        foreach ($partIds as $partId) {
            $params[] = (int)$partId;
        }
        return " AND {$column} IN ({$placeholders})";
    }

    /**
     * @param array<int,array<string,mixed>> $runNow
     * @param array<int,array<string,mixed>> $pendingQc
     * @param array<int,array<string,mixed>> $failedQueue
     * @return array<string,mixed>
     */
    private static function buildSlaIndicators(string $date, array $runNow, array $pendingQc, array $failedQueue): array
    {
        $overduePlans = 0;
        foreach ($runNow as $row) {
            if ((int)($row['is_overdue'] ?? 0) === 1) {
                $overduePlans++;
            }
        }

        $pendingOverdue = 0;
        foreach ($pendingQc as $row) {
            if ((int)($row['is_overdue'] ?? 0) === 1) {
                $pendingOverdue++;
            }
        }

        $staleFailures = 0;
        foreach ($failedQueue as $row) {
            if ((int)($row['stale'] ?? 0) === 1) {
                $staleFailures++;
            }
        }

        return [
            'date' => $date,
            'overdue_plans' => $overduePlans,
            'pending_overdue' => $pendingOverdue,
            'stale_failures' => $staleFailures,
        ];
    }
}
