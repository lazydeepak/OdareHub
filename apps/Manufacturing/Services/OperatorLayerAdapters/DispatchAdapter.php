<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services\OperatorLayerAdapters;

use Plugins\DispatchEntries\Services\DispatchLeaderDashboardService;

/**
 * DispatchAdapter
 *
 * Data-only adapter for the /u/{operator}/dispatch view.
 * Delegates to DispatchLeaderDashboardService and returns pure data arrays — no HTML.
 */
final class DispatchAdapter
{
    /**
     * @return array{
     *   kpi: array<string,int>,
     *   ready_now: array<int,array<string,mixed>>,
     *   blocked_hold: array<int,array<string,mixed>>,
     *   partial_queue: array<int,array<string,mixed>>,
     *   aging_overdue: array<int,array<string,mixed>>,
     *   release_candidates: array<int,array<string,mixed>>,
     *   today: string,
     *   empty: bool,
     *   error: string
     * }
     */
    public static function getData(?array $user = null): array
    {
        $defaults = [
            'kpi' => [
                'ready_now'          => 0,
                'blocked_hold'       => 0,
                'partial_queue'      => 0,
                'aging_overdue'      => 0,
                'release_candidates' => 0,
                'urgent'             => 0,
            ],
            'ready_now'          => [],
            'blocked_hold'       => [],
            'partial_queue'      => [],
            'aging_overdue'      => [],
            'release_candidates' => [],
            'today'              => date('Y-m-d'),
            'empty'              => true,
            'error'              => '',
        ];

        // Read isolation: the leader dashboard service derives part scope
        // and task lanes from the actor context. An unresolved actor fails
        // closed instead of producing an unrestricted dataset.
        $actorId = is_array($user) ? ($user['id'] ?? $user['user_id'] ?? null) : null;
        if ((!is_int($actorId) && !is_string($actorId)) || filter_var($actorId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $defaults['error'] = 'operator.common.data_unavailable';
            return $defaults;
        }

        try {
            $result = DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], $user);
            $kpi = (array)($result['kpi'] ?? []);
            $defaults['kpi'] = [
                'ready_now'          => (int)($kpi['ready_now'] ?? 0),
                'blocked_hold'       => (int)($kpi['blocked_hold'] ?? 0),
                'partial_queue'      => (int)($kpi['partial_queue'] ?? 0),
                'aging_overdue'      => (int)($kpi['aging_overdue'] ?? 0),
                'release_candidates' => (int)($kpi['release_candidates'] ?? 0),
                'urgent'             => (int)($kpi['urgent'] ?? 0),
            ];
            $defaults['ready_now']          = (array)($result['ready_now'] ?? []);
            $defaults['blocked_hold']       = (array)($result['blocked_hold'] ?? []);
            $defaults['partial_queue']      = (array)($result['partial_queue'] ?? []);
            $defaults['aging_overdue']      = (array)($result['aging_overdue'] ?? []);
            $defaults['release_candidates'] = (array)($result['release_candidates'] ?? []);
            $defaults['today']              = (string)($result['today'] ?? date('Y-m-d'));
            $total = $defaults['kpi']['ready_now'] + $defaults['kpi']['blocked_hold'] + $defaults['kpi']['partial_queue'];
            $defaults['empty'] = ($total === 0);
        } catch (\Throwable $e) {
            error_log('DispatchAdapter::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.common.data_unavailable';
        }

        return $defaults;
    }
}
