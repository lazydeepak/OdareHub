<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\Auth;
use Apps\Manufacturing\Services\OperatorLayerAdapters\AssemblyAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\CoverageAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\DispatchAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MaterialsAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\QcAdapter;

/**
 * Responsibility: Runtime dataset loading for widget blueprints —
 * resolves a dataset key to its Manufacturing operator adapter
 * (coverage/dispatch/machines/materials/QC/assembly) and returns
 * pure data for widget rendering.
 * Layer: Apps\Manufacturing\Services
 * Dependencies: OperatorLayerAdapters (Coverage, Dispatch,
 * Machines, Materials, Qc, Assembly), App\Core\Auth.
 * Authorization: adapter actor scopes apply unchanged; unknown
 * dataset keys yield null, never fabricated data.
 * Key Side Effects: read-only.
 * Tables: via the delegated adapters only.
 */
final class WidgetBlueprintRuntimeContributionService
{
    /**
     * @return array<string,mixed>|null
     */
    public static function loadDataset(string $datasetKey): ?array
    {
        try {
            return match ($datasetKey) {
                'coverage.summary' => CoverageAdapter::getData(Auth::user()),
                'qc.status' => QcAdapter::getData(0),
                'dispatch.queue' => DispatchAdapter::getData(Auth::user()),
                'machines.workboard' => MachinesAdapter::getData(null, 'display'),
                'assembly.execution' => AssemblyAdapter::getData(0),
                'materials.pressure' => MaterialsAdapter::getData(Auth::user()),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<int,string>
     */
    public static function preferredMetricCandidates(string $datasetKey): array
    {
        return match ($datasetKey) {
            'coverage.summary' => ['summary.coverage_pct', 'summary.open_orders'],
            'qc.status' => ['kpi.pending_qc', 'kpi.run_now'],
            'dispatch.queue' => ['kpi.ready_now', 'kpi.blocked_hold'],
            'machines.workboard' => ['kpi.run_now', 'kpi.next_queue'],
            'assembly.execution' => ['kpi.in_progress', 'kpi.today_total'],
            'materials.pressure' => ['kpi.low_stock_count', 'kpi.critical_shortage'],
            default => [],
        };
    }
}
