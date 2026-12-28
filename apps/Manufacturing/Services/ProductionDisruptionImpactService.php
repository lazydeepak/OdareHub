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
                'machine_id' => $machineId,
                'mold_id' => $moldId,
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

    /**
     * Resource-centric impact for one machine: every active plan assigned
     * to it within the caller's organization/scope evidence, with posted
     * and remaining quantities plus recorded pending-QC quantity.
     * Owned machines require a matching organization context; legacy
     * NULL-organization machines use the legacy lane (plans with NULL
     * organization) and require a null context from the caller.
     *
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>} $scope
     * @return array<string,mixed>
     */
    public static function forMachine(int $machineId, ?OrganizationMembershipContext $context, array $scope = []): array
    {
        if ($machineId <= 0) {
            return ['state' => 'unavailable'];
        }
        try {
            $machine = DB::fetchOne('SELECT id, machine_no, machine_name, organization_id FROM machines WHERE id = ? AND is_active = 1 LIMIT 1', [$machineId]);
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($machine)) {
            return ['state' => 'unavailable'];
        }
        $machineOrganizationId = (int)($machine['organization_id'] ?? 0);
        if ($machineOrganizationId > 0) {
            if ($context === null || $context->organizationId() !== $machineOrganizationId) {
                return ['state' => 'unavailable'];
            }
        } elseif ($context !== null) {
            return ['state' => 'unavailable'];
        }

        $machineScope = array_values(array_filter(array_map('intval', (array)($scope['machine_ids'] ?? []))));
        if ($machineScope !== [] && !in_array($machineId, $machineScope, true)) {
            return ['state' => 'unavailable'];
        }
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));

        $orgCondition = $machineOrganizationId > 0 ? 'pp.organization_id = ?' : 'pp.organization_id IS NULL';
        $orgParams = $machineOrganizationId > 0 ? [$machineOrganizationId] : [];
        $entryOrgCondition = $machineOrganizationId > 0 ? 'AND organization_id = ?' : 'AND organization_id IS NULL';
        $entryOrgParams = $machineOrganizationId > 0 ? [$machineOrganizationId] : [];
        $partScopeSql = '';
        $partScopeParams = [];
        if ($partIds !== []) {
            $partScopeSql = ' AND pp.product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
            $partScopeParams = $partIds;
        }

        try {
            $rows = DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id,
                        p.parts_name, p.parts_number,
                        COALESCE(posted.posted_good_qty, 0) AS posted_good_qty
                 FROM production_plans pp
                 INNER JOIN products p ON p.id = pp.product_id AND p.organization_id <=> pp.organization_id
                 LEFT JOIN (
                     SELECT production_plan_id, SUM(good_qty) AS posted_good_qty
                     FROM production_entries
                     WHERE status = 'Posted' {$entryOrgCondition}
                     GROUP BY production_plan_id
                 ) posted ON posted.production_plan_id = pp.id
                 WHERE {$orgCondition}
                   AND pp.machine_id = ?
                   AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                   {$partScopeSql}
                 ORDER BY pp.plan_date ASC, pp.id ASC
                 LIMIT 20",
                array_merge($orgParams, $entryOrgParams, [$machineId], $partScopeParams)
            ) ?: [];
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }

        $planIds = [];
        foreach ($rows as $row) {
            if (is_array($row) && (int)($row['id'] ?? 0) > 0) {
                $planIds[] = (int)$row['id'];
            }
        }
        $checkedByPlan = self::checkedByPlan($planIds);

        $plans = [];
        $remainingTotal = 0.0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $planned = (float)($row['planned_qty'] ?? 0);
            $posted = (float)($row['posted_good_qty'] ?? 0);
            $remaining = max(0.0, $planned - $posted);
            $remainingTotal += $remaining;
            $planId = (int)($row['id'] ?? 0);
            $plans[] = [
                'id' => $planId,
                'date' => (string)($row['plan_date'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'product_name' => (string)($row['parts_name'] ?? ''),
                'product_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => $planned,
                'posted_good_qty' => $posted,
                'remaining_qty' => $remaining,
                'pending_qc_qty' => $checkedByPlan === null ? null : max(0.0, $posted - ($checkedByPlan[$planId] ?? 0.0)),
            ];
        }

        return [
            'state' => 'available',
            'machine' => [
                'id' => $machineId,
                'no' => (string)($machine['machine_no'] ?? ''),
                'name' => (string)($machine['machine_name'] ?? ''),
                'organization_id' => $machineOrganizationId,
            ],
            'plans' => $plans,
            'totals' => [
                'affected_count' => count($plans),
                'remaining_qty' => round($remainingTotal, 2),
            ],
            'people' => ['state' => 'unknown'],
            'alternatives' => ['state' => 'unknown'],
        ];
    }

    /**
     * Material-centric impact: active plans whose product consumes the
     * material (active mapping rows), within the admitted organizations
     * (plus the legacy NULL-organization lane when requested) and the
     * caller's part scope. Required quantities are estimates from
     * usage-per-part x remaining quantity; on-hand is the global-pool
     * ledger balance shared across every affected plan, so the
     * aggregate shortfall is computed once against total required.
     *
     * @param array<int,int> $organizationIds
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>} $scope
     * @return array<string,mixed>
     */
    public static function forMaterial(int $materialId, array $organizationIds, bool $includeLegacy, array $scope = []): array
    {
        if ($materialId <= 0) {
            return ['state' => 'unavailable'];
        }
        try {
            $material = DB::fetchOne(
                "SELECT id,
                        COALESCE(NULLIF(material_number, ''), material_code) AS material_code,
                        material_name,
                        COALESCE(uom, unit, 'kg') AS unit
                 FROM materials
                 WHERE id = ?
                 LIMIT 1",
                [$materialId]
            );
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($material)) {
            return ['state' => 'unavailable'];
        }

        $orgIds = array_values(array_unique(array_filter(array_map('intval', $organizationIds), static fn (int $v): bool => $v > 0)));
        $orgParts = [];
        $orgParams = [];
        if ($orgIds !== []) {
            $orgParts[] = 'pp.organization_id IN (' . implode(',', array_fill(0, count($orgIds), '?')) . ')';
            $orgParams = $orgIds;
        }
        if ($includeLegacy) {
            $orgParts[] = 'pp.organization_id IS NULL';
        }
        if ($orgParts === []) {
            return ['state' => 'unavailable'];
        }
        $orgCondition = '(' . implode(' OR ', $orgParts) . ')';

        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));
        $partScopeSql = '';
        $partScopeParams = [];
        if ($partIds !== []) {
            $partScopeSql = ' AND pp.product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
            $partScopeParams = $partIds;
        }

        try {
            $rows = DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id,
                        p.parts_name, p.parts_number,
                        COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS usage_qty,
                        COALESCE(posted.posted_good_qty, 0) AS posted_good_qty
                 FROM production_plans pp
                 INNER JOIN products p ON p.id = pp.product_id AND p.organization_id <=> pp.organization_id
                 INNER JOIN part_material_map pm ON pm.product_id = pp.product_id AND pm.material_id = ? AND pm.is_active = 1
                 LEFT JOIN (
                     SELECT production_plan_id, SUM(good_qty) AS posted_good_qty
                     FROM production_entries
                     WHERE status = 'Posted'
                     GROUP BY production_plan_id
                 ) posted ON posted.production_plan_id = pp.id
                 WHERE {$orgCondition}
                   AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                   {$partScopeSql}
                 ORDER BY pp.plan_date ASC, pp.id ASC
                 LIMIT 20",
                array_merge([$materialId], $orgParams, $partScopeParams)
            ) ?: [];
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }

        $planIds = [];
        foreach ($rows as $row) {
            if (is_array($row) && (int)($row['id'] ?? 0) > 0) {
                $planIds[] = (int)$row['id'];
            }
        }
        $checkedByPlan = self::checkedByPlan($planIds);

        $onHand = null;
        try {
            $stockRow = DB::fetchOne('SELECT COALESCE(SUM(qty_delta), 0) AS on_hand_qty FROM material_ledger WHERE material_id = ?', [$materialId]);
            $onHand = is_array($stockRow) ? round((float)($stockRow['on_hand_qty'] ?? 0), 2) : null;
        } catch (\Throwable) {
            $onHand = null;
        }

        $plans = [];
        $requiredTotal = 0.0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $planned = (float)($row['planned_qty'] ?? 0);
            $posted = (float)($row['posted_good_qty'] ?? 0);
            $remaining = max(0.0, $planned - $posted);
            $required = round((float)($row['usage_qty'] ?? 0) * $remaining, 2);
            $requiredTotal += $required;
            $planId = (int)($row['id'] ?? 0);
            $plans[] = [
                'id' => $planId,
                'date' => (string)($row['plan_date'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'product_name' => (string)($row['parts_name'] ?? ''),
                'product_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => $planned,
                'posted_good_qty' => $posted,
                'remaining_qty' => $remaining,
                'required_qty' => $required,
                'pending_qc_qty' => $checkedByPlan === null ? null : max(0.0, $posted - ($checkedByPlan[$planId] ?? 0.0)),
            ];
        }

        return [
            'state' => 'available',
            'material' => [
                'id' => $materialId,
                'code' => (string)($material['material_code'] ?? ''),
                'name' => (string)($material['material_name'] ?? ''),
                'unit' => (string)($material['unit'] ?? ''),
            ],
            'plans' => $plans,
            'totals' => [
                'affected_count' => count($plans),
                'required_qty' => round($requiredTotal, 2),
                'on_hand_qty' => $onHand,
                'shortfall_qty' => $onHand === null ? null : round(max(0.0, $requiredTotal - $onHand), 2),
            ],
            'people' => ['state' => 'unknown'],
            'alternatives' => ['state' => 'unknown'],
        ];
    }

    /**
     * Recorded checked quantities per plan, or null when the QC evidence
     * is unavailable (callers render pending-QC as unknown then).
     *
     * @param array<int,int> $planIds
     * @return array<int,float>|null
     */
    private static function checkedByPlan(array $planIds): ?array
    {
        if ($planIds === []) {
            return [];
        }
        try {
            $checkedByPlan = [];
            $placeholders = implode(',', array_fill(0, count($planIds), '?'));
            foreach (DB::fetchAll("SELECT production_plan_id, COALESCE(SUM(checked_qty), 0) AS checked_qty FROM qc_entries WHERE production_plan_id IN ({$placeholders}) GROUP BY production_plan_id", $planIds) ?: [] as $qcRow) {
                if (is_array($qcRow)) {
                    $checkedByPlan[(int)($qcRow['production_plan_id'] ?? 0)] = (float)($qcRow['checked_qty'] ?? 0);
                }
            }
            return $checkedByPlan;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Mold-centric impact: active plans pinned to the mold within the
     * caller's organization/scope evidence. Changeover exposure is the
     * pinned revision's configured duration per affected plan
     * (estimated; unknown where the revision carries none). Alternative
     * machines are product-machine eligibility evidence only
     * (PartMachineEligibilityReadService semantics) — mold-fit and
     * scheduling feasibility are not assessed here and remain unknown.
     *
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>} $scope
     * @return array<string,mixed>
     */
    public static function forMold(int $moldId, ?OrganizationMembershipContext $context, array $scope = []): array
    {
        if ($moldId <= 0) {
            return ['state' => 'unavailable'];
        }
        try {
            $mold = DB::fetchOne(
                'SELECT id, product_id, mold_code, mold_name, organization_id, status FROM part_molds WHERE id = ? LIMIT 1',
                [$moldId]
            );
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($mold)) {
            return ['state' => 'unavailable'];
        }
        $moldOrganizationId = (int)($mold['organization_id'] ?? 0);
        if ($moldOrganizationId > 0) {
            if ($context === null || $context->organizationId() !== $moldOrganizationId) {
                return ['state' => 'unavailable'];
            }
        } elseif ($context !== null) {
            return ['state' => 'unavailable'];
        }
        $productId = (int)($mold['product_id'] ?? 0);
        if ($productId <= 0) {
            return ['state' => 'unavailable'];
        }
        try {
            $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id = ? LIMIT 1', [$productId]);
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($product) || (int)($product['organization_id'] ?? 0) !== $moldOrganizationId) {
            return ['state' => 'unavailable'];
        }

        $orgCondition = $moldOrganizationId > 0 ? 'pp.organization_id = ?' : 'pp.organization_id IS NULL';
        $orgParams = $moldOrganizationId > 0 ? [$moldOrganizationId] : [];
        $entryOrgCondition = $moldOrganizationId > 0 ? 'AND organization_id = ?' : 'AND organization_id IS NULL';
        $entryOrgParams = $moldOrganizationId > 0 ? [$moldOrganizationId] : [];
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));
        $partScopeSql = '';
        $partScopeParams = [];
        if ($partIds !== []) {
            $partScopeSql = ' AND pp.product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
            $partScopeParams = $partIds;
        }

        try {
            $rows = DB::fetchAll(
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id, pp.mold_revision_id,
                        p.parts_name, p.parts_number,
                        COALESCE(posted.posted_good_qty, 0) AS posted_good_qty
                 FROM production_plans pp
                 INNER JOIN products p ON p.id = pp.product_id AND p.organization_id <=> pp.organization_id
                 LEFT JOIN (
                     SELECT production_plan_id, SUM(good_qty) AS posted_good_qty
                     FROM production_entries
                     WHERE status = 'Posted' {$entryOrgCondition}
                     GROUP BY production_plan_id
                 ) posted ON posted.production_plan_id = pp.id
                 WHERE {$orgCondition}
                   AND pp.mold_id = ?
                   AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                   {$partScopeSql}
                 ORDER BY pp.plan_date ASC, pp.id ASC
                 LIMIT 20",
                array_merge($orgParams, $entryOrgParams, [$moldId], $partScopeParams)
            ) ?: [];
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }

        $planIds = [];
        $revisionIds = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ((int)($row['id'] ?? 0) > 0) {
                $planIds[] = (int)$row['id'];
            }
            if ((int)($row['mold_revision_id'] ?? 0) > 0) {
                $revisionIds[] = (int)$row['mold_revision_id'];
            }
        }
        $checkedByPlan = self::checkedByPlan($planIds);

        $changeoverByRevision = null;
        if ($revisionIds !== []) {
            try {
                $changeoverByRevision = [];
                $placeholders = implode(',', array_fill(0, count($revisionIds), '?'));
                foreach (DB::fetchAll("SELECT revision_id, mold_changeover_duration_sec FROM ipm_mold_revisions WHERE revision_id IN ({$placeholders})", $revisionIds) ?: [] as $revRow) {
                    if (is_array($revRow)) {
                        $changeoverByRevision[(int)($revRow['revision_id'] ?? 0)] = $revRow['mold_changeover_duration_sec'] ?? null;
                    }
                }
            } catch (\Throwable) {
                $changeoverByRevision = null;
            }
        }

        $plans = [];
        $remainingTotal = 0.0;
        $changeoverTotalSec = 0.0;
        $changeoverKnown = 0;
        $changeoverUnknown = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $planned = (float)($row['planned_qty'] ?? 0);
            $posted = (float)($row['posted_good_qty'] ?? 0);
            $remaining = max(0.0, $planned - $posted);
            $remainingTotal += $remaining;
            $planId = (int)($row['id'] ?? 0);
            $revisionId = (int)($row['mold_revision_id'] ?? 0);
            $changeoverSec = null;
            if ($revisionId > 0 && $changeoverByRevision !== null) {
                $rawChangeover = $changeoverByRevision[$revisionId] ?? null;
                $changeoverSec = $rawChangeover === null ? null : (float)$rawChangeover;
            }
            if ($changeoverSec === null) {
                $changeoverUnknown++;
            } else {
                $changeoverKnown++;
                $changeoverTotalSec += $changeoverSec;
            }
            $plans[] = [
                'id' => $planId,
                'date' => (string)($row['plan_date'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'product_name' => (string)($row['parts_name'] ?? ''),
                'product_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => $planned,
                'posted_good_qty' => $posted,
                'remaining_qty' => $remaining,
                'pending_qc_qty' => $checkedByPlan === null ? null : max(0.0, $posted - ($checkedByPlan[$planId] ?? 0.0)),
                'changeover_sec' => $changeoverSec === null ? null : round($changeoverSec, 2),
            ];
        }

        $alternatives = ['state' => 'unknown', 'machines' => []];
        if ($context !== null) {
            $assessmentRevisionId = 0;
            foreach ($rows as $row) {
                if (is_array($row) && (int)($row['mold_revision_id'] ?? 0) > 0) {
                    $assessmentRevisionId = (int)$row['mold_revision_id'];
                    break;
                }
            }
            $windowFrom = null;
            $windowTo = null;
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $planDate = trim((string)($row['plan_date'] ?? ''));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) !== 1) {
                    continue;
                }
                $windowFrom = $windowFrom === null || $planDate < $windowFrom ? $planDate : $windowFrom;
                $windowTo = $windowTo === null || $planDate > $windowTo ? $planDate : $windowTo;
            }
            $alternatives = $assessmentRevisionId > 0
                ? self::assessedMachines($moldId, $assessmentRevisionId, $productId, $context, $scope, $windowFrom, $windowTo)
                : self::eligibleMachines($productId, $context);
        }

        return [
            'state' => 'available',
            'mold' => [
                'id' => $moldId,
                'code' => (string)($mold['mold_code'] ?? ''),
                'name' => (string)($mold['mold_name'] ?? ''),
                'product_id' => $productId,
                'organization_id' => $moldOrganizationId,
                'status' => (string)($mold['status'] ?? ''),
            ],
            'plans' => $plans,
            'totals' => [
                'affected_count' => count($plans),
                'remaining_qty' => round($remainingTotal, 2),
                'changeover_known_count' => $changeoverKnown,
                'changeover_unknown_count' => $changeoverUnknown,
                'changeover_total_sec' => round($changeoverTotalSec, 2),
            ],
            'alternatives' => $alternatives,
            'people' => ['state' => 'unknown'],
        ];
    }

    /**
     * Compatibility-assessed machines for one pinned mold revision,
     * using the InjectionMolding-owned evidence service with full
     * machine engineering snapshots. Classification distinguishes
     * confirmed incompatibility, represented-checks-passed, and
     * unresolved (missing/unrepresented evidence); product eligibility
     * is reported alongside, never conflated with fit. Operational
     * availability (window-scoped read service) and existing workload
     * commitments are reported as their own lanes; scheduling
     * feasibility is still not assessed.
     *
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>} $scope
     * @return array<string,mixed>
     */
    private static function assessedMachines(int $moldId, int $revisionId, int $productId, OrganizationMembershipContext $context, array $scope, ?string $windowFrom = null, ?string $windowTo = null): array
    {
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
            require_once APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php';
            $machineScope = array_values(array_filter(array_map('intval', (array)($scope['machine_ids'] ?? []))));
            $scopeSql = '';
            $params = [$context->organizationId()];
            if ($machineScope !== []) {
                $scopeSql = ' AND id IN (' . implode(',', array_fill(0, count($machineScope), '?')) . ')';
                $params = array_merge($params, $machineScope);
            }
            $machines = DB::fetchAll(
                "SELECT id, machine_no, machine_name, clamping_force_ton, shot_capacity_g,
                        tie_bar_spacing_mm, platen_size_mm, min_mold_height_mm, max_mold_height_mm, capacity_per_hour
                 FROM machines
                 WHERE organization_id = ? AND is_active = 1{$scopeSql}
                 ORDER BY machine_no ASC
                 LIMIT 60",
                $params
            ) ?: [];
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php';
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
        } catch (\Throwable) {
            return ['state' => 'unknown', 'machines' => []];
        }

        // Existing commitments per candidate machine (one batched query):
        // active plans in scope, remaining quantities, and overlap with
        // the affected-plans window.
        $workloadByMachine = [];
        $candidateIds = [];
        foreach ($machines as $machine) {
            if (is_array($machine) && (int)($machine['id'] ?? 0) > 0) {
                $candidateIds[] = (int)$machine['id'];
            }
        }
        if ($candidateIds !== []) {
            try {
                $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));
                $partScopeSql = '';
                $workloadParams = [$context->organizationId()];
                $workloadParams = array_merge($workloadParams, $candidateIds);
                if ($partIds !== []) {
                    $partScopeSql = ' AND pp.product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
                    $workloadParams = array_merge($workloadParams, $partIds);
                }
                $idPlaceholders = implode(',', array_fill(0, count($candidateIds), '?'));
                $workloadRows = DB::fetchAll(
                    "SELECT pp.machine_id, pp.id, pp.plan_date, pp.planned_qty,
                            COALESCE(posted.posted_good_qty, 0) AS posted_good_qty
                     FROM production_plans pp
                     LEFT JOIN (
                         SELECT production_plan_id, SUM(good_qty) AS posted_good_qty
                         FROM production_entries
                         WHERE status = 'Posted'
                         GROUP BY production_plan_id
                     ) posted ON posted.production_plan_id = pp.id
                     WHERE pp.organization_id = ?
                       AND pp.machine_id IN ({$idPlaceholders})
                       AND LOWER(COALESCE(pp.status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')
                       {$partScopeSql}",
                    $workloadParams
                ) ?: [];
                $capacityByMachine = [];
                foreach ($machines as $capacityMachine) {
                    if (is_array($capacityMachine) && (int)($capacityMachine['id'] ?? 0) > 0) {
                        $rawCapacity = $capacityMachine['capacity_per_hour'] ?? null;
                        $capacityByMachine[(int)$capacityMachine['id']] = is_numeric($rawCapacity) ? (float)$rawCapacity : 0.0;
                    }
                }
                foreach ($workloadRows as $workloadRow) {
                    if (!is_array($workloadRow)) {
                        continue;
                    }
                    $wlMachineId = (int)($workloadRow['machine_id'] ?? 0);
                    $wlDate = trim((string)($workloadRow['plan_date'] ?? ''));
                    $wlRemaining = max(0.0, (float)($workloadRow['planned_qty'] ?? 0) - (float)($workloadRow['posted_good_qty'] ?? 0));
                    $entry = $workloadByMachine[$wlMachineId] ?? ['active_count' => 0, 'remaining_qty' => 0.0, 'overlap_count' => 0, 'earliest_date' => null, 'latest_date' => null, 'plans' => [], 'overlap_est_hours' => 0.0, 'duration_known_count' => 0, 'duration_unknown_count' => 0];
                    $entry['active_count']++;
                    $entry['remaining_qty'] += $wlRemaining;
                    $wlValidDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $wlDate) === 1;
                    $wlOverlapping = $wlValidDate && $windowFrom !== null && $windowTo !== null && $wlDate >= $windowFrom && $wlDate <= $windowTo;
                    if ($wlValidDate) {
                        $entry['earliest_date'] = $entry['earliest_date'] === null || $wlDate < $entry['earliest_date'] ? $wlDate : $entry['earliest_date'];
                        $entry['latest_date'] = $entry['latest_date'] === null || $wlDate > $entry['latest_date'] ? $wlDate : $entry['latest_date'];
                    }
                    $wlCapacity = (float)($capacityByMachine[$wlMachineId] ?? 0.0);
                    $wlEstHours = $wlCapacity > 0 ? round($wlRemaining / $wlCapacity, 2) : null;
                    if ($wlOverlapping) {
                        $entry['overlap_count']++;
                        if ($wlEstHours !== null) {
                            $entry['overlap_est_hours'] += $wlEstHours;
                            $entry['duration_known_count']++;
                        } else {
                            $entry['duration_unknown_count']++;
                        }
                    }
                    $entry['plans'][] = [
                        'id' => (int)($workloadRow['id'] ?? 0),
                        'date' => $wlDate,
                        'remaining_qty' => round($wlRemaining, 2),
                        'est_hours' => $wlEstHours,
                        'overlapping' => $wlOverlapping,
                    ];
                    $workloadByMachine[$wlMachineId] = $entry;
                }
                foreach ($workloadByMachine as &$workloadEntry) {
                    $workloadEntry['remaining_qty'] = round((float)$workloadEntry['remaining_qty'], 2);
                    if ($windowFrom === null || $windowTo === null) {
                        $workloadEntry['overlap_count'] = null;
                        $workloadEntry['overlap_est_hours'] = null;
                    } else {
                        $workloadEntry['overlap_est_hours'] = (int)$workloadEntry['overlap_count'] === 0
                            ? 0.0
                            : ((int)$workloadEntry['duration_known_count'] > 0 ? round((float)$workloadEntry['overlap_est_hours'], 2) : null);
                    }
                    usort($workloadEntry['plans'], static fn (array $a, array $b): int => [$a['date'], $a['id']] <=> [$b['date'], $b['id']]);
                    $workloadEntry['plans'] = array_slice($workloadEntry['plans'], 0, 5);
                }
                unset($workloadEntry);
            } catch (\Throwable) {
                $workloadByMachine = [];
            }
        }

        $unrepresented = [
            'opening_stroke_not_represented' => true,
            'ejection_requirements_not_represented' => true,
            'injection_unit_compatibility_not_represented' => true,
            'auxiliary_equipment_not_represented' => true,
        ];
        $out = [];
        foreach ($machines as $machine) {
            if (!is_array($machine)) {
                continue;
            }
            $machineId = (int)($machine['id'] ?? 0);
            if ($machineId <= 0) {
                continue;
            }
            try {
                // Admitted snapshot via the Machines-owned evidence seam
                // (same boundary the readiness projection uses); a
                // missing/unadmitted snapshot stays unresolved below.
                $catalog = \Plugins\Machines\Services\MachineEvidenceReadService::findForOrganization($machineId, $context);
                $snapshot = (($catalog['state'] ?? '') === 'available' && is_array($catalog['machine'] ?? null)) ? (array)$catalog['machine'] : null;
                $assessment = \Plugins\InjectionMolding\Services\MoldMachineCompatibilityEvidenceService::assess($revisionId, $moldId, $context, $snapshot);
                $eligibility = \Plugins\PartMachineMap\Services\PartMachineEligibilityReadService::forProductMachine($productId, $machineId, $context);
            } catch (\Throwable) {
                continue;
            }
            $availability = ['state' => 'unresolved', 'reason' => 'availability_evidence_unavailable', 'open_intervention' => null];
            try {
                $availabilityRaw = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineId, $context, $windowFrom, $windowTo);
                $availability = [
                    'state' => (string)($availabilityRaw['state'] ?? 'unresolved'),
                    'reason' => (string)($availabilityRaw['reason'] ?? ''),
                    'open_intervention' => is_array($availabilityRaw['open_intervention'] ?? null) ? [
                        'reason_code' => (string)(($availabilityRaw['open_intervention'] ?? [])['reason_code'] ?? ''),
                        'opened_at' => (string)(($availabilityRaw['open_intervention'] ?? [])['opened_at'] ?? ''),
                    ] : null,
                    'operational_state_stale' => $availabilityRaw['operational_state_stale'] ?? null,
                ];
            } catch (\Throwable) {
                // Keep the unresolved default: missing evidence is never available.
            }
            // Intervention-window overlap via the Machines-owned history
            // seam (no direct table access). Half-open window semantics:
            // [windowFrom, windowTo + 1 day) vs [opened_at, closed_at);
            // open-ended interventions overlap; a closure exactly at
            // window start does not.
            $interventions = [
                'state' => 'unknown',
                'window' => ['from' => $windowFrom, 'to' => $windowTo],
                'overlapping' => [],
                'truncated' => false,
            ];
            if ($windowFrom !== null && $windowTo !== null && $availability['reason'] !== 'intervention_evidence_unavailable') {
                try {
                    $history = \Plugins\Machines\Services\MachineOperationalStateService::listInterventions($machineId, $context, 50);
                    $interventions['truncated'] = count($history) >= 50;
                    $fromTs = strtotime($windowFrom . ' 00:00:00');
                    $toExclusiveTs = strtotime($windowTo . ' 00:00:00');
                    if ($fromTs !== false && $toExclusiveTs !== false) {
                        $toExclusiveTs += 86400;
                        $overlapping = [];
                        foreach ($history as $historyRow) {
                            if (!is_array($historyRow)) {
                                continue;
                            }
                            $openedTs = strtotime(trim((string)($historyRow['opened_at'] ?? '')));
                            if ($openedTs === false) {
                                continue;
                            }
                            $closedRaw = trim((string)($historyRow['closed_at'] ?? ''));
                            $closedTs = $closedRaw === '' ? null : strtotime($closedRaw);
                            if ($closedRaw !== '' && $closedTs === false) {
                                continue;
                            }
                            if ($openedTs < $toExclusiveTs && ($closedTs === null || $closedTs > $fromTs)) {
                                $overlapping[] = [
                                    'reason_code' => (string)($historyRow['reason_code'] ?? ''),
                                    'opened_at' => (string)($historyRow['opened_at'] ?? ''),
                                    'closed_at' => $closedRaw === '' ? null : $closedRaw,
                                    'open_ended' => $closedTs === null,
                                ];
                            }
                        }
                        $interventions['overlapping'] = array_slice($overlapping, 0, 5);
                        $interventions['state'] = $overlapping !== [] ? 'confirmed_overlap' : 'none_recorded';
                    }
                } catch (\Throwable) {
                    // Keep unknown: missing evidence is never "no overlap".
                }
            }
            $reasons = array_values(array_map('strval', (array)($assessment['reasons'] ?? [])));
            if ($snapshot === null) {
                $classification = 'unresolved';
                if (!in_array('machine_engineering_snapshot_not_supplied', $reasons, true)) {
                    $reasons[] = 'machine_engineering_snapshot_not_supplied';
                }
            } elseif (($assessment['state'] ?? '') === 'confirmed_incompatible') {
                $classification = 'incompatible';
            } else {
                $extraReasons = array_values(array_filter($reasons, static fn (string $r): bool => !isset($unrepresented[$r])));
                $classification = ($assessment['state'] ?? '') !== 'unavailable' && $extraReasons === []
                    ? 'compatible_represented'
                    : 'unresolved';
            }
            $out[] = [
                'machine_id' => $machineId,
                'machine_no' => (string)($machine['machine_no'] ?? ''),
                'machine_name' => (string)($machine['machine_name'] ?? ''),
                'classification' => $classification,
                'state' => (string)($assessment['state'] ?? ''),
                'reasons' => $reasons,
                'eligible' => ($eligibility['state'] ?? '') === 'eligible',
                'setup_duration_sec' => $assessment['setup_duration_sec'] ?? null,
                'mold_changeover_duration_sec' => $assessment['mold_changeover_duration_sec'] ?? null,
                'availability' => $availability,
                'interventions' => $interventions,
                'workload' => $workloadByMachine[$machineId] ?? ['active_count' => 0, 'remaining_qty' => 0.0, 'overlap_count' => ($windowFrom === null || $windowTo === null) ? null : 0, 'earliest_date' => null, 'latest_date' => null, 'plans' => [], 'overlap_est_hours' => ($windowFrom === null || $windowTo === null) ? null : 0.0, 'duration_known_count' => 0, 'duration_unknown_count' => 0],
            ];
            if (count($out) >= 20) {
                break;
            }
        }

        // Transparent presentation ordering (evidence only, never a
        // feasibility claim): compatible tier first, then availability
        // state, then fewest overlapping commitments, then machine no.
        $rankTier = static function (array $row): int {
            $classification = (string)($row['classification'] ?? 'unresolved');
            if ($classification === 'compatible_represented') {
                $availState = (string)(($row['availability'] ?? [])['state'] ?? '');
                return $availState === 'available' ? 0 : ($availState === 'unresolved' ? 1 : 2);
            }
            return $classification === 'incompatible' ? 4 : 3;
        };
        usort($out, static function (array $a, array $b) use ($rankTier): int {
            $tierCmp = $rankTier($a) <=> $rankTier($b);
            if ($tierCmp !== 0) {
                return $tierCmp;
            }
            $overlapA = $a['workload']['overlap_count'] ?? null;
            $overlapB = $b['workload']['overlap_count'] ?? null;
            if ($overlapA === null || $overlapB === null) {
                if ($overlapA !== $overlapB) {
                    return $overlapA === null ? 1 : -1;
                }
            } elseif ((int)$overlapA !== (int)$overlapB) {
                return (int)$overlapA <=> (int)$overlapB;
            }
            return strcasecmp((string)($a['machine_no'] ?? ''), (string)($b['machine_no'] ?? ''));
        });
        foreach ($out as $rankIndex => &$rankedRow) {
            $rankedRow['rank'] = $rankIndex + 1;
        }
        unset($rankedRow);

        return ['state' => 'assessed', 'revision_id' => $revisionId, 'machines' => $out];
    }

    /**
     * Product-eligible machines in the context organization (eligibility
     * evidence only; mold-fit and scheduling feasibility not assessed).
     *
     * @return array<string,mixed>
     */
    private static function eligibleMachines(int $productId, OrganizationMembershipContext $context): array
    {
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';
            $machines = DB::fetchAll(
                'SELECT id, machine_no, machine_name FROM machines WHERE organization_id = ? AND is_active = 1 ORDER BY machine_no ASC LIMIT 60',
                [$context->organizationId()]
            ) ?: [];
        } catch (\Throwable) {
            return ['state' => 'unknown', 'machines' => []];
        }
        $out = [];
        foreach ($machines as $machine) {
            if (!is_array($machine)) {
                continue;
            }
            $machineId = (int)($machine['id'] ?? 0);
            if ($machineId <= 0) {
                continue;
            }
            try {
                $eligibility = \Plugins\PartMachineMap\Services\PartMachineEligibilityReadService::forProductMachine($productId, $machineId, $context);
            } catch (\Throwable) {
                continue;
            }
            if (($eligibility['state'] ?? '') === 'eligible') {
                $out[] = [
                    'machine_id' => $machineId,
                    'machine_no' => (string)($machine['machine_no'] ?? ''),
                    'machine_name' => (string)($machine['machine_name'] ?? ''),
                    'semantics' => (string)($eligibility['semantics'] ?? ''),
                ];
            }
            if (count($out) >= 20) {
                break;
            }
        }
        return ['state' => 'estimated', 'machines' => $out];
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
