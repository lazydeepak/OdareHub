<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

/**
 * Read-only disruption impact projection for one admitted production plan.
 *
 * Answers "what else is affected if a key resource for this plan becomes
 * unavailable" from persisted evidence only:
 *  - machine/mold: sibling active plans sharing the resource (confirmed);
 *  - materials: usage-per-part requirements for the plan's remaining
 *    quantity against global-pool on-hand (estimated);
 *  - people and alternatives: explicitly unknown — scheduled-staff counts
 *    are descriptive only and never certify sufficiency, and no feasible
 *    alternative is claimed without compatibility/authorization
 *    re-evaluation.
 *
 * The caller owns admission (organization membership context + assignment
 * scope); every query re-applies the organization parity predicate and
 * the caller's scope limits. This service grants nothing and mutates
 * nothing.
 */
final class ProductionDisruptionImpactService
{
    /**
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>} $scope Assignment scope; empty lists keep their unrestricted meaning.
     * @return array<string,mixed>
     */
    public static function build(int $planId, OrganizationMembershipContext $context, array $scope = []): array
    {
        if ($planId <= 0 || $context->organizationId() <= 0) {
            return ['state' => 'unavailable'];
        }
        $organizationId = $context->organizationId();

        try {
            $plan = DB::fetchOne(
                'SELECT id, plan_date, status, planned_qty, machine_id, product_id, mold_id
                 FROM production_plans
                 WHERE id = ? AND organization_id = ?
                 LIMIT 1',
                [$planId, $organizationId]
            );
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($plan)) {
            return ['state' => 'unavailable'];
        }

        $machineId = (int)($plan['machine_id'] ?? 0);
        $productId = (int)($plan['product_id'] ?? 0);
        $moldId = (int)($plan['mold_id'] ?? 0);
        $plannedQty = (float)($plan['planned_qty'] ?? 0);
        $postedGood = self::postedGoodQty($planId, $organizationId);
        $remainingQty = max(0.0, $plannedQty - $postedGood);

        $partScopeSql = '';
        $partScopeParams = [];
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));
        if ($partIds !== []) {
            $partScopeSql = ' AND pp.product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
            $partScopeParams = $partIds;
        }

        $machineSiblings = $machineId > 0
            ? self::siblingPlans('pp.machine_id = ?', [$organizationId, $machineId, $planId], $partScopeSql, $partScopeParams)
            : [];
        $moldSiblings = $moldId > 0
            ? self::siblingPlans('pp.mold_id = ?', [$organizationId, $moldId, $planId], $partScopeSql, $partScopeParams)
            : [];

        return [
            'state' => 'available',
            'plan' => [
                'id' => $planId,
                'date' => (string)($plan['plan_date'] ?? ''),
                'status' => (string)($plan['status'] ?? ''),
                'planned_qty' => $plannedQty,
                'posted_good_qty' => $postedGood,
                'remaining_qty' => $remainingQty,
            ],
            'machine' => [
                'state' => $machineSiblings !== [] ? 'confirmed' : 'none',
                'siblings' => $machineSiblings,
            ],
            'mold' => [
                'state' => $moldId <= 0 ? 'not_pinned' : ($moldSiblings !== [] ? 'confirmed' : 'none'),
                'siblings' => $moldSiblings,
            ],
            'materials' => self::materialImpact($productId, $remainingQty),
            'people' => ['state' => 'unknown'],
            'alternatives' => ['state' => 'unknown'],
        ];
    }

    private static function postedGoodQty(int $planId, int $organizationId): float
    {
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(good_qty), 0) AS posted_good_qty
                 FROM production_entries
                 WHERE production_plan_id = ? AND organization_id = ? AND status = 'Posted'",
                [$planId, $organizationId]
            );
            return (float)($row['posted_good_qty'] ?? 0);
        } catch (\Throwable) {
            return 0.0;
        }
    }

    /**
     * @param array<int,int> $params Organization id first, then resource value, then excluded plan id
     * @param array<int,int> $partScopeParams
     * @return array<int,array<string,mixed>>
     */
    private static function siblingPlans(string $resourceCondition, array $params, string $partScopeSql, array $partScopeParams): array
    {
        try {
            $rows = DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id,
                        p.parts_name, p.parts_number,
                        COALESCE(posted.posted_good_qty, 0) AS posted_good_qty
                 FROM production_plans pp
                 INNER JOIN products p ON p.id = pp.product_id AND p.organization_id = pp.organization_id
                 LEFT JOIN (
                     SELECT production_plan_id, SUM(good_qty) AS posted_good_qty
                     FROM production_entries
                     WHERE status = 'Posted'
                     GROUP BY production_plan_id
                 ) posted ON posted.production_plan_id = pp.id
                 WHERE pp.organization_id = ?
                   AND {$resourceCondition}
                   AND pp.id <> ?
                   AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                   {$partScopeSql}
                 ORDER BY pp.plan_date ASC, pp.id ASC
                 LIMIT 20",
                array_merge($params, $partScopeParams)
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $planned = (float)($row['planned_qty'] ?? 0);
            $posted = (float)($row['posted_good_qty'] ?? 0);
            $out[] = [
                'id' => (int)($row['id'] ?? 0),
                'date' => (string)($row['plan_date'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'product_name' => (string)($row['parts_name'] ?? ''),
                'product_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => $planned,
                'posted_good_qty' => $posted,
                'remaining_qty' => max(0.0, $planned - $posted),
            ];
        }
        return $out;
    }

    /**
     * @return array<string,mixed>
     */
    private static function materialImpact(int $productId, float $remainingQty): array
    {
        if ($productId <= 0) {
            return ['state' => 'unavailable', 'rows' => []];
        }
        try {
            $rows = DB::fetchAll(
                "SELECT pm.material_id,
                        COALESCE(NULLIF(m.material_number, ''), m.material_code, pm.material_code_snapshot) AS material_code,
                        COALESCE(m.material_name, pm.material_name_snapshot) AS material_name,
                        COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS usage_qty,
                        COALESCE(pm.uom, pm.usage_unit, m.uom, m.unit, 'kg') AS usage_unit
                 FROM part_material_map pm
                 LEFT JOIN materials m ON m.id = pm.material_id
                 WHERE pm.product_id = ?
                 ORDER BY pm.is_active DESC, pm.sequence_no ASC, pm.id ASC",
                [$productId]
            ) ?: [];
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'rows' => []];
        }

        // Global-pool on-hand (material_ledger basis, as on the operator
        // Materials surface). Unavailable ledger degrades rows to null
        // on-hand (unknown) instead of failing the whole projection.
        $onHandByMaterial = null;
        try {
            $onHandByMaterial = [];
            foreach (DB::fetchAll('SELECT material_id, COALESCE(SUM(qty_delta), 0) AS on_hand_qty FROM material_ledger GROUP BY material_id') ?: [] as $stockRow) {
                $onHandByMaterial[(int)($stockRow['material_id'] ?? 0)] = (float)($stockRow['on_hand_qty'] ?? 0);
            }
        } catch (\Throwable) {
            $onHandByMaterial = null;
        }

        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $usage = (float)($row['usage_qty'] ?? 0);
            $required = round($usage * $remainingQty, 2);
            $materialId = (int)($row['material_id'] ?? 0);
            $onHand = $onHandByMaterial === null ? null : ($onHandByMaterial[$materialId] ?? 0.0);
            $out[] = [
                'material_id' => $materialId,
                'name' => (string)($row['material_name'] ?? ''),
                'code' => (string)($row['material_code'] ?? ''),
                'usage_qty' => $usage,
                'unit' => (string)($row['usage_unit'] ?? ''),
                'required_qty' => $required,
                'on_hand_qty' => $onHand === null ? null : round((float)$onHand, 2),
                'shortfall_qty' => $onHand === null ? null : round(max(0.0, $required - (float)$onHand), 2),
            ];
            if (count($out) >= 20) {
                break;
            }
        }

        return ['state' => 'estimated', 'rows' => $out];
    }
}
