<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\DB;
use App\Core\View;
use Apps\Manufacturing\Services\StageTransitionService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once __DIR__ . '/OrganizationSelectionInput.php';

/**
 * Responsibility: Renders the shared stage queue board (production/QC/assembly workload by part).
 * Layer: Apps\Manufacturing\Services
 * Dependencies: StageTransitionService, Plugins\Products\Services\ProductOrganizationScope.
 * Key Side Effects: Read-mostly rendering; no direct writes.
 */
final class QueueBoardService
{
    public static function render(View $view, string $viewName = 'manufacturing::production_queue/index.php'): void
    {
        $today = date('Y-m-d');
        $date = (string)($_GET['date'] ?? $today);
        $machineId = (int)($_GET['machine_id'] ?? 0);
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $organizationId = OrganizationSelectionInput::selectedId($organizationInput) ?? 0;
        $organizationInvalid = OrganizationSelectionInput::isInvalid($organizationInput);
        $organizationDenied = false;

        $cond = 'pp.plan_date = ?';
        $params = [$date];
        if ($organizationId > 0) {
            $scope = ProductOrganizationScope::resolve($organizationId);
            $context = $scope['context'] ?? null;
            if (($scope['allowed'] ?? false) !== true
                || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                || $context->organizationId() !== $organizationId) {
                $organizationDenied = true;
                $cond .= ' AND 1=0';
            } else {
                $cond .= ' AND pp.organization_id = ?';
                $params[] = $context->organizationId();
            }
        } elseif (OrganizationSelectionInput::allowsLegacyBranch($organizationInput)) {
            // Legacy planning rows remain available; organization-owned IPM
            // plans require explicit authenticated organization context.
            $cond .= ' AND pp.mold_revision_id IS NULL';
        } else {
            // Invalid explicit selection never becomes a legacy selection.
            $cond .= ' AND 1=0';
        }
        if ($machineId > 0) {
            $cond .= ' AND pp.machine_id = ?';
            $params[] = $machineId;
        }

        $rows = DB::fetchAll(
            "SELECT
                pp.id, pp.plan_date, pp.planned_qty, pp.sequence_no, pp.runtime,
                pp.status, pp.plan_type, pp.notes,
                pp.organization_id, pp.mold_revision_id,
                m.id AS machine_id, m.machine_no, m.machine_name, m.section,
                p.id AS product_id, p.parts_name, p.parts_number, p.model, p.cycle_time,
                p.supply_mode, p.requires_ipm_qc, p.requires_assembly, p.dispatch_as_is, p.fulfillment_mode, p.activity_type,
                CASE WHEN COALESCE(pe_agg.incomplete_entry_count, 0) > 0 THEN NULL ELSE COALESCE(pe_agg.produced_qty, 0) END AS produced_qty,
                CASE WHEN COALESCE(pe_agg.incomplete_entry_count, 0) > 0 THEN NULL ELSE COALESCE(pe_agg.rejected_qty, 0) END AS rejected_qty,
                CASE WHEN COALESCE(pe_agg.incomplete_entry_count, 0) > 0 THEN NULL ELSE COALESCE(pe_agg.good_qty, 0) END AS good_qty,
                 COALESCE(pe_agg.entry_count, 0)   AS entry_count,
                 COALESCE(pe_agg.incomplete_entry_count, 0) AS incomplete_entry_count
            FROM production_plans pp
            JOIN machines  m ON m.id = pp.machine_id
            JOIN products  p ON p.id = pp.product_id
            LEFT JOIN (
                 SELECT production_plan_id, organization_id, machine_id, product_id, production_date,
                        SUM(produced_qty) AS produced_qty,
                       SUM(rejected_qty) AS rejected_qty,
                       SUM(good_qty)     AS good_qty,
                        COUNT(*)          AS entry_count,
                        SUM(CASE WHEN (production_plan_id IS NOT NULL AND status = 'Posted' OR production_plan_id IS NULL)
                                      AND (produced_qty IS NULL OR good_qty IS NULL OR rejected_qty IS NULL)
                                 THEN 1 ELSE 0 END) AS incomplete_entry_count
                FROM production_entries
                 WHERE production_date = ?
                   AND (production_plan_id IS NULL OR status = 'Posted')
                 GROUP BY production_plan_id, organization_id, machine_id, product_id, production_date
             ) pe_agg ON pe_agg.machine_id = pp.machine_id
                      AND pe_agg.product_id = pp.product_id
                      AND pe_agg.production_date = pp.plan_date
                      AND (
                          (
                              pe_agg.production_plan_id = pp.id
                              AND pe_agg.organization_id = pp.organization_id
                          )
                          OR (
                              pp.mold_revision_id IS NULL
                              AND pe_agg.production_plan_id IS NULL
                          )
                      )
            WHERE {$cond}
            ORDER BY m.machine_no ASC, pp.sequence_no ASC, pp.id ASC",
            array_merge([$date], $params)
        );

        $machines = DB::fetchAll('SELECT id, machine_no, machine_name FROM machines WHERE is_active=1 ORDER BY machine_no ASC');

        $demandMap = $organizationInvalid ? [] : DemandExecutionService::productionDemandMapByDate($date);
        $stageReadinessMap = $organizationInvalid ? [] : StageTransitionService::computeForDate($date);

        $totalPlanned  = 0.0;
        $totalProduced = 0.0;
        $totalEffectiveDemand  = 0.0;
        $totalApprovedDemand   = 0.0;
        $totalRemainingDemand  = 0.0;
        $blockedCount          = 0;
        $incompleteQueueCount  = 0;
        $stageReadyForQC       = 0;
        $stageReadyForAssembly = 0;
        $stageReadyForPackaging = 0;
        $stageReadyForDispatch = 0;
        foreach ($rows as $r) {
            $totalPlanned  += (float)$r['planned_qty'];
            if ((int)($r['incomplete_entry_count'] ?? 0) > 0) {
                $incompleteQueueCount++;
            } else {
                $totalProduced += (float)$r['good_qty'];
            }

            $d = $demandMap[(int)$r['product_id']] ?? null;
            if ($d) {
                $totalEffectiveDemand += (float)($d['effective_qty'] ?? 0.0);
                $totalApprovedDemand  += (float)($d['approved_qty'] ?? 0.0);
                $totalRemainingDemand += (float)($d['remaining_qty'] ?? 0.0);
                if (!empty($d['blocked'])) {
                    $blockedCount++;
                }
            }

            $sr = $stageReadinessMap[(int)$r['product_id']] ?? null;
            if ($sr) {
                foreach ((array)($sr['can_release_to'] ?? []) as $rel) {
                    if ($rel === 'assembly') {
                        $stageReadyForAssembly++;
                    } elseif ($rel === 'qc') {
                        $stageReadyForQC++;
                    } elseif ($rel === 'packaging') {
                        $stageReadyForPackaging++;
                    } elseif ($rel === 'dispatch') {
                        $stageReadyForDispatch++;
                    }
                }
            }
        }
        if ($incompleteQueueCount > 0) {
            $totalProduced = null;
        }

        foreach ($rows as &$row) {
            $d = $demandMap[(int)$row['product_id']] ?? null;
            $row['demand_execution'] = $d ?? [
                'system_qty'       => 0.0,
                'adjusted_qty'     => null,
                'approved_qty'     => null,
                'effective_qty'    => 0.0,
                'remaining_qty'    => 0.0,
                'status'           => 'calculated',
                'source_pre_qty'   => 0.0,
                'source_daily_qty' => 0.0,
                'blocked'          => false,
                'blocked_reasons'  => ['No demand row for selected date'],
            ];
            $row['stage_readiness'] = $stageReadinessMap[(int)$row['product_id']] ?? null;
        }
        unset($row);

        $view->render($viewName, [
            'pageTitle' => 'Production Queue',
            'rows' => $rows,
            'machines' => $machines,
            'date' => $date,
            'today' => $today,
            'machine_id' => $machineId,
            'organization_id' => $organizationId,
            'organization_denied' => $organizationDenied,
            'organization_invalid' => $organizationInvalid,
            'totalPlanned' => $totalPlanned,
            'totalProduced' => $totalProduced,
            'incompleteQueueCount' => $incompleteQueueCount,
            'totalEffectiveDemand'  => $totalEffectiveDemand,
            'totalApprovedDemand'   => $totalApprovedDemand,
            'totalRemainingDemand'  => $totalRemainingDemand,
            'blockedCount'          => $blockedCount,
            'stageReadyForQC'        => $stageReadyForQC,
            'stageReadyForAssembly'  => $stageReadyForAssembly,
            'stageReadyForPackaging' => $stageReadyForPackaging,
            'stageReadyForDispatch'  => $stageReadyForDispatch,
        ]);
    }
}
