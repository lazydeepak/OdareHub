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
 * dataset keys yield null, never fabricated data. A missing actor
 * fails closed to null for every dataset (Pass 434): QC/assembly/
 * machine adapters previously received a null actor here and
 * skipped their organization/assignment scoping entirely.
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
            $actor = Auth::user();
            if (!is_array($actor) || (int)($actor['id'] ?? $actor['user_id'] ?? 0) <= 0) {
                return null;
            }
            return match ($datasetKey) {
                'coverage.summary' => CoverageAdapter::getData($actor),
                'qc.status' => QcAdapter::getData(0, $actor),
                'dispatch.queue' => DispatchAdapter::getData($actor),
                // Dashboard widgets are operator-surface reads; the
                // display surface keeps its own authorized kiosk path
                // in MachinesAdapter and is not reused here (Pass 434).
                'machines.workboard' => MachinesAdapter::getData($actor, 'operator'),
                'assembly.execution' => AssemblyAdapter::getData(0, $actor),
                'materials.pressure' => MaterialsAdapter::getData($actor),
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
