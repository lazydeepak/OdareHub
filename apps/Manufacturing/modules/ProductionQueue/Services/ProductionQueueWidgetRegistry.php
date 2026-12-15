<?php
declare(strict_types=1);

namespace Plugins\ProductionQueue\Services;

use App\Core\DB;
use Apps\Manufacturing\Services\ModuleSurfaceWidgetFactory;
use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

/**
 * ProductionQueue widget (OH-MFG-WIDGET-SCOPE-01).
 *
 * Two responsibilities are kept separate:
 * - Scheduled-plan visibility is organization-admitted on the persisted
 *   production_plans.organization_id (explicit validated selection, else the
 *   single eligible membership; multiple memberships require selection via
 *   the admitted report; invalid/unavailable evidence fails closed with no
 *   global fallback).
 * - Recorded production evidence is attributed exactly by
 *   production_entries.production_plan_id + organization + Posted status.
 *   The previous machine/Product/date contextual aggregation is gone:
 *   distinct plans can never share attributed totals, and incomplete exact
 *   evidence (Posted rows with missing quantities) is presented as
 *   unavailable for that row instead of a fabricated zero-derived progress.
 *   Legacy/unlinked entries are never inferred onto a plan here.
 */
final class ProductionQueueWidgetRegistry
{
    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    public static function contribute(string $region, array $context = []): array
    {
        $scope = self::resolveWidgetScope($context);
        $organizationId = $scope['organization_id'];
        $ready = $scope['state'] === 'ready';
        $queueSummary = null;
        if ($ready) {
            try {
                $queueSummary = ProductionQueueReportService::summary($organizationId);
            } catch (\Throwable) {
                $queueSummary = null;
            }
        }
        $usable = $queueSummary !== null;
        $scopeText = match (true) {
            $usable => (string)t('production_queue.widget_scope_label') . ': #' . $organizationId,
            $scope['state'] === 'required' => (string)t('production_queue.widget_organization_required'),
            default => (string)t('production_queue.widget_organization_unavailable'),
        };

        return ModuleSurfaceWidgetFactory::build($region, $context, [
            'key' => 'production_queue',
            'title' => 'Production Queue',
            'url' => '/apps/manufacturing/production-queue'
                . ($usable ? '?organization_id=' . $organizationId : ''),
            'form_action' => '/apps/manufacturing/production-queue',
            'report_url' => '/apps/manufacturing/production-queue/report'
                . ($usable ? '?organization_id=' . $organizationId : ''),
            'export_url' => '/apps/manufacturing/production-queue/export'
                . ($usable ? '?organization_id=' . $organizationId : ''),
            'table' => 'production_entries',
            'priority' => 25,
            'include_summary' => true,
            'summary_value' => static fn (): int|string => $usable ? (int)$queueSummary['queued'] : '',
            'summary_meta' => static fn (): string => $usable
                ? $scopeText . ' · ' . (string)t('production_queue.report_today') . ': ' . (int)$queueSummary['today']
                    . ' · ' . (string)t('production_queue.report_tomorrow') . ': ' . (int)$queueSummary['tomorrow']
                : $scopeText,
            'summary_tone' => static fn (): string => $usable && ((int)$queueSummary['today'] > 0 || (int)$queueSummary['low_cov'] > 0) ? 'warn' : 'neutral',
            'summary_widget_type' => static fn (): string => $usable && ((int)$queueSummary['today'] > 0 || (int)$queueSummary['low_cov'] > 0) ? 'alert' : 'reference',
            'chart_empty_message' => $scopeText,
            'chart_rows' => static fn (): array => $usable ? [
                ['label' => (string)t('production_queue.report_today'), 'value' => (int)$queueSummary['today'], 'meta' => ''],
                ['label' => (string)t('production_queue.report_tomorrow'), 'value' => (int)$queueSummary['tomorrow'], 'meta' => ''],
                ['label' => (string)t('production_queue.report_due_7day'), 'value' => (int)$queueSummary['week'], 'meta' => ''],
                ['label' => (string)t('production_queue.report_low_coverage'), 'value' => (int)$queueSummary['low_cov'], 'meta' => ''],
                ['label' => (string)t('production_queue.report_full_coverage'), 'value' => (int)$queueSummary['full_cov'], 'meta' => ''],
            ] : [],
            'worker_title' => 'Production Queue · Live Lanes',
            'worker_description' => $scopeText,
            'worker_empty_message' => $scopeText,
            'worker_rows' => static fn (): array => $usable
                ? self::workerQueueRows($organizationId)
                : [[
                    'title' => $scopeText,
                    'subtitle' => '',
                    'meta' => '',
                    'status' => '',
                    'progress_pct' => 0.0,
                    'planned_qty' => 0.0,
                    'good_qty' => 0.0,
                    'rejected_qty' => 0.0,
                    'remaining_qty' => 0.0,
                    'entry_count' => 0,
                    'url' => '/apps/manufacturing/production-queue/report',
                    'cells' => [$scopeText, '', ''],
                ]],
        ]);
    }

    /**
     * Resolve the widget organization scope (see DailyOrderWidgetRegistry
     * for the shared contract): validated explicit candidate, else the
     * single eligible membership, else required/unavailable — never global.
     *
     * @param array<string,mixed> $context
     * @return array{state:string,organization_id:int}
     */
    private static function resolveWidgetScope(array $context): array
    {
        $candidate = $context['organization_id'] ?? null;
        if ($candidate !== null && $candidate !== '') {
            $parsed = OrganizationSelectionInput::parse($candidate);
            $selectedId = OrganizationSelectionInput::selectedId($parsed);
            if ($selectedId !== null) {
                $scope = ProductOrganizationScope::resolve($selectedId);
                $resolvedContext = $scope['context'] ?? null;
                if (($scope['allowed'] ?? false) === true
                    && $resolvedContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    && $resolvedContext->organizationId() === $selectedId) {
                    return ['state' => 'ready', 'organization_id' => $selectedId];
                }

                return ['state' => 'unavailable', 'organization_id' => 0];
            }
            if (OrganizationSelectionInput::isInvalid($parsed)) {
                return ['state' => 'unavailable', 'organization_id' => 0];
            }
        }

        $memberships = ProductionQueueReportService::eligibleMembershipsForCurrentUser();
        if ($memberships['state'] !== 'ok') {
            return ['state' => 'unavailable', 'organization_id' => 0];
        }
        $ids = $memberships['ids'];
        if (count($ids) === 1) {
            return ['state' => 'ready', 'organization_id' => (int)$ids[0]];
        }

        return ['state' => $ids === [] ? 'unavailable' : 'required', 'organization_id' => 0];
    }

    /**
     * Today's admitted plans with exact linked Posted evidence per plan.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function workerQueueRows(int $organizationId): array
    {
        if (!self::tableExists('production_plans') || !self::tableExists('products') || !self::tableExists('machines')) {
            return [];
        }

        $today = date('Y-m-d');

        try {
            $rows = DB::fetchAll(
                "SELECT
                    pp.id,
                    pp.machine_id,
                    pp.planned_qty,
                    pp.status,
                    m.machine_no,
                    m.machine_name,
                    p.parts_name,
                    p.parts_number,
                    COALESCE(pe.good_qty, 0) AS good_qty,
                    COALESCE(pe.rejected_qty, 0) AS rejected_qty,
                    COALESCE(pe.entry_count, 0) AS entry_count,
                    COALESCE(pe.incomplete_count, 0) AS incomplete_count
                FROM production_plans pp
                LEFT JOIN machines m ON m.id = pp.machine_id
                LEFT JOIN products p ON p.id = pp.product_id
                LEFT JOIN (
                    SELECT
                        production_plan_id,
                        SUM(good_qty) AS good_qty,
                        SUM(rejected_qty) AS rejected_qty,
                        COUNT(*) AS entry_count,
                        SUM(CASE WHEN good_qty IS NULL OR rejected_qty IS NULL THEN 1 ELSE 0 END) AS incomplete_count
                    FROM production_entries
                    WHERE organization_id = ?
                      AND production_plan_id IS NOT NULL
                      AND status = 'Posted'
                    GROUP BY production_plan_id
                ) pe ON pe.production_plan_id = pp.id
                WHERE pp.organization_id = ?
                  AND pp.plan_date = ?
                ORDER BY m.machine_no ASC, pp.sequence_no ASC, pp.id ASC
                LIMIT 8",
                [$organizationId, $organizationId, $today]
            );
        } catch (\Throwable) {
            return [];
        }

        $mapped = [];
        foreach ($rows as $row) {
            $plannedQty = max(0.0, (float)($row['planned_qty'] ?? 0.0));
            $incomplete = (int)($row['incomplete_count'] ?? 0) > 0;
            $goodQty = $incomplete ? null : max(0.0, (float)($row['good_qty'] ?? 0.0));
            $rejectedQty = $incomplete ? null : max(0.0, (float)($row['rejected_qty'] ?? 0.0));
            $remainingQty = $goodQty === null ? null : max(0.0, $plannedQty - $goodQty);
            $progressPct = $goodQty !== null && $plannedQty > 0
                ? min(100.0, round(($goodQty / $plannedQty) * 100, 1))
                : 0.0;

            $machineLabel = trim((string)($row['machine_no'] ?? ''));
            $machineName = trim((string)($row['machine_name'] ?? ''));
            $partName = trim((string)($row['parts_name'] ?? ''));
            $partNumber = trim((string)($row['parts_number'] ?? ''));

            $title = $machineLabel !== '' ? $machineLabel : ('Machine #' . (int)($row['machine_id'] ?? 0));
            if ($machineName !== '') {
                $title .= ' - ' . $machineName;
            }

            $subtitle = $partName;
            if ($partNumber !== '') {
                $subtitle .= ($subtitle !== '' ? ' ' : '') . $partNumber;
            }

            $mappedRow = [
                'title' => $title,
                'subtitle' => $subtitle,
                'meta' => 'Plan #' . (int)($row['id'] ?? 0)
                    . ($incomplete ? ' · ' . (string)t('production_queue.widget_evidence_unavailable') : ''),
                'status' => self::normalizeStatus((string)($row['status'] ?? '')),
                'progress_pct' => $progressPct,
                'planned_qty' => round($plannedQty, 0),
                'good_qty' => $goodQty === null ? null : round($goodQty, 0),
                'rejected_qty' => $rejectedQty === null ? null : round($rejectedQty, 0),
                'remaining_qty' => $remainingQty === null ? null : round($remainingQty, 0),
                'entry_count' => (int)($row['entry_count'] ?? 0),
                'url' => '/apps/manufacturing/production-queue?date=' . rawurlencode($today)
                    . '&machine_id=' . (int)($row['machine_id'] ?? 0)
                    . '&organization_id=' . $organizationId,
                'cells' => [
                    $title,
                    $subtitle,
                    $incomplete
                        ? (string)t('production_queue.widget_evidence_unavailable')
                        : number_format($progressPct, 1) . '%',
                ],
            ];
            // Never present incomplete evidence as 0% progress: omit the
            // indicator entirely so the renderer shows no progress value.
            if ($incomplete) {
                unset($mappedRow['progress_pct']);
            }
            $mapped[] = $mappedRow;
        }

        return $mapped;
    }

    private static function normalizeStatus(string $status): string
    {
        $normalized = strtolower(trim($status));
        return match ($normalized) {
            'in progress', 'in_progress' => 'In Progress',
            'completed', 'complete' => 'Completed',
            'planned' => 'Planned',
            'released' => 'Released',
            default => $status !== '' ? ucfirst($status) : 'Queued',
        };
    }

    private static function tableExists(string $table): bool
    {
        try {
            return DB::fetchOne(
                'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
                [$table]
            ) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
