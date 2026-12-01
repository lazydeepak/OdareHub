<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use Apps\Platform\Services\OrganizationMembershipContext;
use App\Core\DB;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Organization-scoped IPM target and achievement reads.
 *
 * Only Posted linked entries contribute to official achievement. NULL-owned
 * legacy rows and all unlinked rows are intentionally outside this projection.
 */
final class ProductionEntryMonitoringService
{
    /**
     * @param array{production_date?:string,machine_id?:int,product_id?:int,status?:string,limit?:int} $filters
     * @return array<int,array<string,mixed>>
     */
    public static function entries(OrganizationMembershipContext $context, array $filters = []): array
    {
        $conditions = [
            'pe.organization_id = ?',
            'pe.production_plan_id IS NOT NULL',
        ];
        $params = [$context->organizationId()];

        $date = trim((string)($filters['production_date'] ?? ''));
        if ($date !== '') {
            $conditions[] = 'pe.production_date = ?';
            $params[] = $date;
        }
        $machineId = (int)($filters['machine_id'] ?? 0);
        if ($machineId > 0) {
            $conditions[] = 'pe.machine_id = ?';
            $params[] = $machineId;
        }
        $productId = (int)($filters['product_id'] ?? 0);
        if ($productId > 0) {
            $conditions[] = 'pe.product_id = ?';
            $params[] = $productId;
        }
        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '') {
            $conditions[] = 'pe.status = ?';
            $params[] = $status;
        }

        $limit = min(400, max(1, (int)($filters['limit'] ?? 400)));
        return DB::fetchAll(
            'SELECT pe.*, m.machine_no, m.machine_name, p.parts_name, p.parts_number
             FROM production_entries pe
             INNER JOIN products p ON p.id = pe.product_id
             LEFT JOIN machines m ON m.id = pe.machine_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY pe.production_date DESC, pe.id DESC LIMIT ' . $limit,
            $params
        ) ?: [];
    }

    /**
     * @return array{organization_id:int,plan_count:int,planned_qty:float,posted_good_qty:float,posted_rejected_qty:float,posted_entry_count:int,incomplete_entry_count:int,legacy_scope_state:string}
     */
    public static function summary(OrganizationMembershipContext $context, ?string $fromDate = null): array
    {
        $fromDate = $fromDate ?: date('Y-m-d', strtotime('-14 days'));
        $planRow = DB::fetchOne(
            'SELECT COUNT(*) AS plan_count, COALESCE(SUM(planned_qty), 0) AS planned_qty
             FROM production_plans
             WHERE organization_id=? AND mold_revision_id IS NOT NULL AND plan_date >= ?',
            [$context->organizationId(), $fromDate]
        ) ?: [];
        $entryRow = DB::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN status='Posted' AND good_qty IS NOT NULL THEN good_qty ELSE 0 END), 0) AS posted_good_qty,
                COALESCE(SUM(CASE WHEN status='Posted' AND rejected_qty IS NOT NULL THEN rejected_qty ELSE 0 END), 0) AS posted_rejected_qty,
                COALESCE(SUM(CASE WHEN status='Posted' THEN 1 ELSE 0 END), 0) AS posted_entry_count,
                COALESCE(SUM(CASE WHEN status='Posted' AND (produced_qty IS NULL OR good_qty IS NULL OR rejected_qty IS NULL) THEN 1 ELSE 0 END), 0) AS incomplete_entry_count
             FROM production_entries
             WHERE organization_id=? AND production_plan_id IS NOT NULL AND production_date >= ?",
            [$context->organizationId(), $fromDate]
        ) ?: [];

        return [
            'organization_id' => $context->organizationId(),
            'plan_count' => (int)($planRow['plan_count'] ?? 0),
            'planned_qty' => round((float)($planRow['planned_qty'] ?? 0), 2),
            'posted_good_qty' => round((float)($entryRow['posted_good_qty'] ?? 0), 2),
            'posted_rejected_qty' => round((float)($entryRow['posted_rejected_qty'] ?? 0), 2),
            'posted_entry_count' => (int)($entryRow['posted_entry_count'] ?? 0),
            'incomplete_entry_count' => (int)($entryRow['incomplete_entry_count'] ?? 0),
            'legacy_scope_state' => 'legacy_scope_unavailable',
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function targets(OrganizationMembershipContext $context, string $fromDate, string $toDate): array
    {
        return DB::fetchAll(
            "SELECT
                pp.id AS production_plan_id, pp.plan_date, pp.planned_qty, pp.status,
                pp.machine_id, pp.product_id, pp.organization_id,
                p.parts_name, p.parts_number,
                COALESCE(SUM(CASE WHEN pe.status='Posted' THEN pe.good_qty ELSE 0 END),0) AS posted_good_qty,
                COALESCE(SUM(CASE WHEN pe.status='Posted' THEN pe.rejected_qty ELSE 0 END),0) AS posted_rejected_qty,
                COALESCE(SUM(CASE WHEN pe.status='Posted' THEN 1 ELSE 0 END),0) AS posted_entry_count,
                COALESCE(SUM(CASE WHEN pe.status='Posted' AND (pe.produced_qty IS NULL OR pe.good_qty IS NULL OR pe.rejected_qty IS NULL) THEN 1 ELSE 0 END),0) AS incomplete_entry_count
             FROM production_plans pp
             INNER JOIN products p ON p.id=pp.product_id
             LEFT JOIN production_entries pe
               ON pe.production_plan_id=pp.id AND pe.organization_id=pp.organization_id
             WHERE pp.organization_id=? AND pp.mold_revision_id IS NOT NULL
               AND pp.plan_date BETWEEN ? AND ?
             GROUP BY pp.id, pp.plan_date, pp.planned_qty, pp.status, pp.machine_id, pp.product_id, pp.organization_id, p.parts_name, p.parts_number
             ORDER BY pp.plan_date ASC, pp.id ASC",
            [$context->organizationId(), $fromDate, $toDate]
        ) ?: [];
    }
}
