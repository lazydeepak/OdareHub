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
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id, pp.machine_id, pp.mold_id, pp.runtime, pp.organization_id,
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
        $qcEvidenceByPlan = self::qcEvidenceByPlan($planIds);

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
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'organization_id' => (int)($row['organization_id'] ?? 0),
                'mold_id' => (int)($row['mold_id'] ?? 0),
                'runtime_hours' => isset($row['runtime']) && is_numeric($row['runtime']) ? (float)$row['runtime'] : null,
                'checked_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0),
                'fail_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['fail'] ?? 0.0),
                'pending_qc_entries' => $qcEvidenceByPlan === null ? null : (int)(($qcEvidenceByPlan[$planId] ?? [])['pending_entries'] ?? 0),
                'pending_qc_qty' => $qcEvidenceByPlan === null ? null : max(0.0, $posted - (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0)),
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
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id, pp.machine_id, pp.mold_id, pp.runtime, pp.organization_id,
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
        $qcEvidenceByPlan = self::qcEvidenceByPlan($planIds);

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
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'organization_id' => (int)($row['organization_id'] ?? 0),
                'mold_id' => (int)($row['mold_id'] ?? 0),
                'runtime_hours' => isset($row['runtime']) && is_numeric($row['runtime']) ? (float)$row['runtime'] : null,
                'checked_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0),
                'fail_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['fail'] ?? 0.0),
                'pending_qc_entries' => $qcEvidenceByPlan === null ? null : (int)(($qcEvidenceByPlan[$planId] ?? [])['pending_entries'] ?? 0),
                'pending_qc_qty' => $qcEvidenceByPlan === null ? null : max(0.0, $posted - (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0)),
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
     * Unified read-only emergency impact for one selected resource
     * (machine, material, or mold). Dispatches to the existing
     * per-resource evidence above and enriches one deduplicated
     * affected-plan set with connected machines, molds, and material
     * exposure. Admission is re-established here from the actor's
     * membership evidence; nothing is mutated or reassigned.
     *
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>}|null $scope
     * @return array<string,mixed>
     */
    public static function forResource(string $resourceType, int $resourceId, ?array $user, ?array $scope): array
    {
        $resourceType = strtolower(trim($resourceType));
        if ($resourceId <= 0 || !in_array($resourceType, ['machine', 'material', 'mold'], true) || !is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return ['state' => 'unavailable'];
        }
        if (!is_array($scope) || !empty($scope['denied'])) {
            return ['state' => 'unavailable'];
        }
        $actorId = (int)$user['id'];
        $memberships = [];
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($actorId);
        } catch (\Throwable) {
            return ['state' => 'unavailable'];
        }
        $organizationIds = (($memberships['state'] ?? '') === 'ok') ? array_values(array_filter(array_map('intval', (array)($memberships['ids'] ?? [])))) : [];

        $base = null;
        $resource = ['type' => $resourceType, 'id' => $resourceId];
        if ($resourceType === 'machine') {
            $context = self::contextForResourceOrg($resourceId, 'machine', $user);
            if ($context === false) {
                return ['state' => 'unavailable'];
            }
            $base = self::forMachine($resourceId, $context, $scope);
            $resource = ['type' => 'machine'] + (array)($base['machine'] ?? ['id' => $resourceId]);
        } elseif ($resourceType === 'mold') {
            $context = self::contextForResourceOrg($resourceId, 'mold', $user);
            if ($context === false) {
                return ['state' => 'unavailable'];
            }
            $base = self::forMold($resourceId, $context, $scope);
            $resource = ['type' => 'mold'] + (array)($base['mold'] ?? ['id' => $resourceId]);
        } else {
            $base = self::forMaterial($resourceId, $organizationIds, true, $scope);
            $resource = ['type' => 'material'] + (array)($base['material'] ?? ['id' => $resourceId]);
        }
        if (($base['state'] ?? '') !== 'available') {
            return ['state' => 'unavailable'];
        }

        $plansById = [];
        foreach ((array)($base['plans'] ?? []) as $planRow) {
            if (is_array($planRow) && (int)($planRow['id'] ?? 0) > 0) {
                $plansById[(int)$planRow['id']] = $planRow;
            }
        }
        $plans = array_values($plansById);

        $remainingTotal = 0.0;
        $pendingQcTotal = 0.0;
        $pendingQcKnown = true;
        foreach ($plans as $planRow) {
            $remainingTotal += (float)($planRow['remaining_qty'] ?? 0);
            if (($planRow['pending_qc_qty'] ?? null) === null) {
                $pendingQcKnown = false;
            } else {
                $pendingQcTotal += (float)$planRow['pending_qc_qty'];
            }
        }

        $plans = self::enrichPlanWindows($plans, $user);
        $plans = self::enrichDownstream($plans);

        return [
            'state' => 'available',
            'resource' => $resource,
            'plans' => $plans,
            'totals' => [
                'affected_count' => count($plans),
                'remaining_qty' => round($remainingTotal, 2),
                'pending_qc_qty' => $pendingQcKnown ? round($pendingQcTotal, 2) : null,
            ],
            'machines' => self::connectedMachines($plans),
            'molds' => self::connectedMolds($plans),
            'materials' => $resourceType === 'material'
                ? [['material' => $base['material'] ?? [], 'required_qty' => (float)(($base['totals'] ?? [])['required_qty'] ?? 0), 'on_hand_qty' => ($base['totals'] ?? [])['on_hand_qty'] ?? null, 'shortfall_qty' => ($base['totals'] ?? [])['shortfall_qty'] ?? null]]
                : self::materialExposure($plans),
            'alternatives' => $resourceType === 'mold' ? (array)($base['alternatives'] ?? ['state' => 'unknown', 'machines' => []]) : ['state' => 'unknown', 'machines' => []],
            'people' => ['state' => 'unknown'],
        ];
    }

    /**
     * Combined impact for several simultaneously disrupted resources.
     * Each selection is admitted through the existing per-resource
     * contract; any inadmissible selection fails the whole view closed.
     * Affected plans are deduplicated by id across selections (listed
     * once, attributed to every disrupting resource) and combined
     * totals count each plan/quantity once. Per-selection breakdowns
     * keep their own (overlapping) totals visible for attribution.
     *
     * @param array<int,array{type:string,id:int}> $selections
     * @param array<string,mixed>|null $user
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>}|null $scope
     * @return array<string,mixed>
     */
    public static function forCombined(array $selections, ?array $user, ?array $scope): array
    {
        $normalized = [];
        $seenKeys = [];
        foreach ($selections as $selection) {
            if (!is_array($selection)) {
                continue;
            }
            $type = strtolower(trim((string)($selection['type'] ?? '')));
            $id = (int)($selection['id'] ?? 0);
            if (!in_array($type, ['machine', 'material', 'mold'], true) || $id <= 0) {
                return ['state' => 'unavailable'];
            }
            $key = $type . ':' . $id;
            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = true;
                $normalized[] = ['type' => $type, 'id' => $id];
            }
        }
        if ($normalized === []) {
            return ['state' => 'none'];
        }

        $plansById = [];
        $selectionSummaries = [];
        $alternatives = ['state' => 'unknown', 'machines' => []];
        $materialBase = null;
        foreach ($normalized as $selection) {
            $base = self::forResource($selection['type'], $selection['id'], $user, $scope);
            if (($base['state'] ?? '') !== 'available') {
                return ['state' => 'unavailable'];
            }
            $resourceLabel = self::resourceLabel($selection['type'], (array)($base['resource'] ?? []));
            $selectionPlans = (array)($base['plans'] ?? []);
            $selectionRemaining = 0.0;
            foreach ($selectionPlans as $planRow) {
                if (!is_array($planRow)) {
                    continue;
                }
                $selectionRemaining += (float)($planRow['remaining_qty'] ?? 0);
                $planId = (int)($planRow['id'] ?? 0);
                if ($planId <= 0) {
                    continue;
                }
                if (!isset($plansById[$planId])) {
                    $planRow['disrupted_by'] = [];
                    $plansById[$planId] = $planRow;
                }
                $plansById[$planId]['disrupted_by'][] = $resourceLabel;
            }
            $selectionSummaries[] = [
                'type' => $selection['type'],
                'id' => $selection['id'],
                'label' => $resourceLabel,
                'affected_count' => count($selectionPlans),
                'remaining_qty' => round($selectionRemaining, 2),
            ];
            if ($selection['type'] === 'material') {
                $materialBase = $base;
            }
            if ($selection['type'] === 'mold') {
                $alternatives = (array)($base['alternatives'] ?? $alternatives);
            }
        }

        $plans = array_values($plansById);
        usort($plans, static fn (array $a, array $b): int => [(string)($a['date'] ?? ''), (int)($a['id'] ?? 0)] <=> [(string)($b['date'] ?? ''), (int)($b['id'] ?? 0)]);

        $remainingTotal = 0.0;
        $pendingQcTotal = 0.0;
        $pendingQcKnown = true;
        foreach ($plans as $planRow) {
            $remainingTotal += (float)($planRow['remaining_qty'] ?? 0);
            if (($planRow['pending_qc_qty'] ?? null) === null) {
                $pendingQcKnown = false;
            } else {
                $pendingQcTotal += (float)$planRow['pending_qc_qty'];
            }
        }

        $materials = $materialBase !== null
            ? [[
                'material' => $materialBase['material'] ?? [],
                'required_qty' => (float)(($materialBase['totals'] ?? [])['required_qty'] ?? 0),
                'on_hand_qty' => ($materialBase['totals'] ?? [])['on_hand_qty'] ?? null,
                'shortfall_qty' => ($materialBase['totals'] ?? [])['shortfall_qty'] ?? null,
            ]]
            : self::materialExposure($plans);

        $plans = self::enrichPlanWindows($plans, $user);
        $plans = self::enrichDownstream($plans);

        return [
            'state' => 'available',
            'selections' => $selectionSummaries,
            'plans' => $plans,
            'totals' => [
                'affected_count' => count($plans),
                'remaining_qty' => round($remainingTotal, 2),
                'pending_qc_qty' => $pendingQcKnown ? round($pendingQcTotal, 2) : null,
            ],
            'machines' => self::connectedMachines($plans),
            'molds' => self::connectedMolds($plans),
            'materials' => $materials,
            'alternatives' => $alternatives,
            'people' => ['state' => 'unknown'],
        ];
    }

    /**
     * @param array<string,mixed> $resource
     */
    private static function resourceLabel(string $resourceType, array $resource): string
    {
        if ($resourceType === 'machine') {
            return trim((string)($resource['no'] ?? '') . ' - ' . trim((string)($resource['name'] ?? '')));
        }
        if ($resourceType === 'mold') {
            return trim((string)($resource['code'] ?? '') . ' - ' . trim((string)($resource['name'] ?? '')));
        }
        return trim((string)($resource['name'] ?? '') . ' (' . trim((string)($resource['code'] ?? '')) . ')');
    }

    /**
     * Per-plan scheduled-window intervention evidence. Each plan's
     * window is its plan date plus recorded runtime hours when present
     * (otherwise the calendar day), compared half-open against its own
     * machine's intervention history from the Machines-owned seam.
     * Owned machines resolve their organization context per machine;
     * legacy or unresolvable lanes stay unknown. Read-only.
     *
     * @param array<int,array<string,mixed>> $plans
     * @param array<string,mixed>|null $user
     * @return array<int,array<string,mixed>>
     */
    private static function enrichPlanWindows(array $plans, ?array $user): array
    {
        if ($plans === [] || !is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            foreach ($plans as &$planRow) {
                $planRow['window'] = ['start' => (string)($planRow['date'] ?? ''), 'end' => null, 'runtime_hours' => $planRow['runtime_hours'] ?? null, 'interventions_state' => 'unknown', 'interventions' => [], 'truncated' => false];
            }
            unset($planRow);
            return $plans;
        }

        $machineIds = [];
        foreach ($plans as $planRow) {
            if (is_array($planRow) && (int)($planRow['machine_id'] ?? 0) > 0) {
                $machineIds[(int)$planRow['machine_id']] = true;
            }
        }
        $historyByMachine = [];
        $contextByOrganization = [];
        foreach (array_keys($machineIds) as $machineId) {
            $historyByMachine[$machineId] = null;
            try {
                require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
                require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
                $machineRow = DB::fetchOne('SELECT organization_id FROM machines WHERE id = ? LIMIT 1', [$machineId]);
                if (!is_array($machineRow)) {
                    continue;
                }
                $organizationId = (int)($machineRow['organization_id'] ?? 0);
                if ($organizationId <= 0) {
                    continue;
                }
                if (!array_key_exists($organizationId, $contextByOrganization)) {
                    $contextByOrganization[$organizationId] = null;
                    $membership = \Plugins\Products\Services\ProductOrganizationScope::resolve($organizationId, static fn () => $user);
                    $resolved = $membership['context'] ?? null;
                    if (($membership['allowed'] ?? false) === true && $resolved instanceof OrganizationMembershipContext && $resolved->organizationId() === $organizationId) {
                        $contextByOrganization[$organizationId] = $resolved;
                    }
                }
                $context = $contextByOrganization[$organizationId];
                if ($context === null) {
                    continue;
                }
                $historyByMachine[$machineId] = \Plugins\Machines\Services\MachineOperationalStateService::listInterventions($machineId, $context, 50);
            } catch (\Throwable) {
                $historyByMachine[$machineId] = null;
            }
        }

        foreach ($plans as &$planRow) {
            if (!is_array($planRow)) {
                continue;
            }
            $planDate = trim((string)($planRow['date'] ?? ''));
            $runtimeHours = isset($planRow['runtime_hours']) && is_numeric($planRow['runtime_hours']) ? (float)$planRow['runtime_hours'] : null;
            $window = ['start' => $planDate, 'end' => null, 'runtime_hours' => $runtimeHours, 'interventions_state' => 'unknown', 'interventions' => [], 'truncated' => false];
            $machineId = (int)($planRow['machine_id'] ?? 0);
            $history = $machineId > 0 ? ($historyByMachine[$machineId] ?? null) : null;
            if (is_array($history) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) === 1) {
                $startTs = strtotime($planDate . ' 00:00:00');
                if ($startTs !== false) {
                    $endTs = $runtimeHours !== null && $runtimeHours > 0
                        ? $startTs + (int)round($runtimeHours * 3600)
                        : $startTs + 86400;
                    $window['end'] = date('Y-m-d H:i:s', $endTs);
                    $window['truncated'] = count($history) >= 50;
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
                        if ($openedTs < $endTs && ($closedTs === null || $closedTs > $startTs)) {
                            $overlapping[] = [
                                'reason_code' => (string)($historyRow['reason_code'] ?? ''),
                                'opened_at' => (string)($historyRow['opened_at'] ?? ''),
                                'closed_at' => $closedRaw === '' ? null : $closedRaw,
                                'open_ended' => $closedTs === null,
                            ];
                        }
                    }
                    $window['interventions'] = array_slice($overlapping, 0, 3);
                    $window['interventions_state'] = $overlapping !== [] ? 'confirmed_overlap' : 'none_recorded';
                }
            }
            $planRow['window'] = $window;
        }
        unset($planRow);

        return $plans;
    }

    /**
     * Resolve the organization context for a machine/mold resource, or
     * null for the legacy NULL-organization lane; false when the actor
     * has no admitted evidence for an owned resource.
     *
     * @param array<string,mixed> $user
     * @return OrganizationMembershipContext|false|null
     */
    private static function contextForResourceOrg(int $resourceId, string $resourceType, array $user)
    {
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
            if ($resourceType === 'machine') {
                $row = DB::fetchOne('SELECT organization_id FROM machines WHERE id = ? LIMIT 1', [$resourceId]);
            } else {
                $row = DB::fetchOne('SELECT organization_id FROM part_molds WHERE id = ? LIMIT 1', [$resourceId]);
            }
        } catch (\Throwable) {
            return false;
        }
        if (!is_array($row)) {
            return false;
        }
        $organizationId = (int)($row['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return null;
        }
        try {
            $membership = \Plugins\Products\Services\ProductOrganizationScope::resolve($organizationId, static fn () => $user);
        } catch (\Throwable) {
            return false;
        }
        $context = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true || !$context instanceof OrganizationMembershipContext || $context->organizationId() !== $organizationId) {
            return false;
        }
        return $context;
    }

    /**
     * Distinct machines involved in a plan set, with plan counts and
     * remaining quantities (catalog listing read, same layer as the
     * candidate enumeration in assessedMachines).
     *
     * @param array<int,array<string,mixed>> $plans
     * @return array<int,array<string,mixed>>
     */
    private static function connectedMachines(array $plans): array
    {
        $byId = [];
        foreach ($plans as $plan) {
            $machineId = (int)($plan['machine_id'] ?? 0);
            if ($machineId <= 0) {
                continue;
            }
            $byId[$machineId] ??= ['machine_id' => $machineId, 'machine_no' => '', 'machine_name' => '', 'plan_count' => 0, 'remaining_qty' => 0.0];
            $byId[$machineId]['plan_count']++;
            $byId[$machineId]['remaining_qty'] += (float)($plan['remaining_qty'] ?? 0);
        }
        if ($byId === []) {
            return [];
        }
        try {
            $ids = array_keys($byId);
            $rows = DB::fetchAll('SELECT id, machine_no, machine_name FROM machines WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) ?: [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($byId[(int)($row['id'] ?? 0)])) {
                    $byId[(int)$row['id']]['machine_no'] = (string)($row['machine_no'] ?? '');
                    $byId[(int)$row['id']]['machine_name'] = (string)($row['machine_name'] ?? '');
                }
            }
        } catch (\Throwable) {
            // Names stay blank; identity/count evidence remains.
        }
        $out = array_values($byId);
        foreach ($out as &$entry) {
            $entry['remaining_qty'] = round((float)$entry['remaining_qty'], 2);
        }
        unset($entry);
        return $out;
    }

    /**
     * Distinct pinned molds involved in a plan set.
     *
     * @param array<int,array<string,mixed>> $plans
     * @return array<int,array<string,mixed>>
     */
    private static function connectedMolds(array $plans): array
    {
        $byId = [];
        foreach ($plans as $plan) {
            $moldId = (int)($plan['mold_id'] ?? 0);
            if ($moldId <= 0) {
                continue;
            }
            $byId[$moldId] ??= ['mold_id' => $moldId, 'mold_code' => '', 'mold_name' => '', 'plan_count' => 0, 'remaining_qty' => 0.0];
            $byId[$moldId]['plan_count']++;
            $byId[$moldId]['remaining_qty'] += (float)($plan['remaining_qty'] ?? 0);
        }
        if ($byId === []) {
            return [];
        }
        try {
            $ids = array_keys($byId);
            $rows = DB::fetchAll('SELECT id, mold_code, mold_name FROM part_molds WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) ?: [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($byId[(int)($row['id'] ?? 0)])) {
                    $byId[(int)$row['id']]['mold_code'] = (string)($row['mold_code'] ?? '');
                    $byId[(int)$row['id']]['mold_name'] = (string)($row['mold_name'] ?? '');
                }
            }
        } catch (\Throwable) {
            // Names stay blank; identity/count evidence remains.
        }
        $out = array_values($byId);
        foreach ($out as &$entry) {
            $entry['remaining_qty'] = round((float)$entry['remaining_qty'], 2);
        }
        unset($entry);
        return $out;
    }

    /**
     * Material exposure for a plan set: active mappings of the affected
     * products, required quantities from remaining plan quantities,
     * against shared global-pool on-hand (estimated; unknown without
     * ledger evidence).
     *
     * @param array<int,array<string,mixed>> $plans
     * @return array<int,array<string,mixed>>
     */
    private static function materialExposure(array $plans): array
    {
        $remainingByProduct = [];
        foreach ($plans as $plan) {
            $productId = (int)($plan['product_id'] ?? 0);
            if ($productId > 0) {
                $remainingByProduct[$productId] = ($remainingByProduct[$productId] ?? 0.0) + (float)($plan['remaining_qty'] ?? 0);
            }
        }
        if ($remainingByProduct === []) {
            return [];
        }
        try {
            $productIds = array_keys($remainingByProduct);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $mappings = DB::fetchAll(
                "SELECT pm.product_id, pm.material_id,
                        COALESCE(NULLIF(m.material_number, ''), m.material_code, pm.material_code_snapshot) AS material_code,
                        COALESCE(m.material_name, pm.material_name_snapshot) AS material_name,
                        COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS usage_qty,
                        COALESCE(pm.uom, pm.usage_unit, m.uom, m.unit, 'kg') AS usage_unit
                 FROM part_material_map pm
                 LEFT JOIN materials m ON m.id = pm.material_id
                 WHERE pm.product_id IN ({$placeholders}) AND pm.is_active = 1",
                $productIds
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }

        $requiredByMaterial = [];
        foreach ($mappings as $mapping) {
            if (!is_array($mapping)) {
                continue;
            }
            $materialId = (int)($mapping['material_id'] ?? 0);
            $productId = (int)($mapping['product_id'] ?? 0);
            if ($materialId <= 0 || !isset($remainingByProduct[$productId])) {
                continue;
            }
            $required = round((float)($mapping['usage_qty'] ?? 0) * (float)$remainingByProduct[$productId], 2);
            if (!isset($requiredByMaterial[$materialId])) {
                $requiredByMaterial[$materialId] = [
                    'material_id' => $materialId,
                    'name' => (string)($mapping['material_name'] ?? ''),
                    'code' => (string)($mapping['material_code'] ?? ''),
                    'unit' => (string)($mapping['usage_unit'] ?? ''),
                    'required_qty' => 0.0,
                ];
            }
            $requiredByMaterial[$materialId]['required_qty'] += $required;
        }
        if ($requiredByMaterial === []) {
            return [];
        }

        $onHandByMaterial = null;
        try {
            $onHandByMaterial = [];
            foreach (DB::fetchAll('SELECT material_id, COALESCE(SUM(qty_delta), 0) AS on_hand_qty FROM material_ledger GROUP BY material_id') ?: [] as $stockRow) {
                if (is_array($stockRow)) {
                    $onHandByMaterial[(int)($stockRow['material_id'] ?? 0)] = (float)($stockRow['on_hand_qty'] ?? 0);
                }
            }
        } catch (\Throwable) {
            $onHandByMaterial = null;
        }

        $out = [];
        foreach ($requiredByMaterial as $materialId => $exposure) {
            $requiredQty = round((float)$exposure['required_qty'], 2);
            $onHand = $onHandByMaterial === null ? null : round((float)($onHandByMaterial[$materialId] ?? 0.0), 2);
            $out[] = [
                'material_id' => $materialId,
                'name' => $exposure['name'],
                'code' => $exposure['code'],
                'unit' => $exposure['unit'],
                'required_qty' => $requiredQty,
                'on_hand_qty' => $onHand,
                'shortfall_qty' => $onHand === null ? null : round(max(0.0, $requiredQty - $onHand), 2),
            ];
        }
        usort($out, static fn (array $a, array $b): int => ($b['shortfall_qty'] ?? -1.0) <=> ($a['shortfall_qty'] ?? -1.0));
        return $out;
    }

    /**
     * Scoped picker options for the unified workspace: machines and
     * molds in the actor's admitted organizations (plus legacy
     * NULL-organization rows), filtered by assignment scope. Materials
     * options come from the existing Materials adapter lists.
     *
     * @param array<string,mixed> $user
     * @param array{machine_ids?:array<int,int>,part_ids?:array<int,int>}|null $scope
     * @return array<string,mixed>
     */
    public static function listResourceOptions(array $user, ?array $scope): array
    {
        if (!is_array($scope) || !empty($scope['denied']) || (int)($user['id'] ?? 0) <= 0) {
            return ['machines' => [], 'molds' => []];
        }
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId((int)$user['id']);
        } catch (\Throwable) {
            return ['machines' => [], 'molds' => []];
        }
        $orgIds = (($memberships['state'] ?? '') === 'ok') ? array_values(array_filter(array_map('intval', (array)($memberships['ids'] ?? [])))) : [];
        $orgCondition = 'organization_id IS NULL';
        $orgParams = [];
        if ($orgIds !== []) {
            $orgCondition = '(organization_id IS NULL OR organization_id IN (' . implode(',', array_fill(0, count($orgIds), '?')) . '))';
            $orgParams = $orgIds;
        }
        $machineIds = array_values(array_filter(array_map('intval', (array)($scope['machine_ids'] ?? []))));
        $machineScopeSql = '';
        $machineParams = $orgParams;
        if ($machineIds !== []) {
            $machineScopeSql = ' AND id IN (' . implode(',', array_fill(0, count($machineIds), '?')) . ')';
            $machineParams = array_merge($machineParams, $machineIds);
        }
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? []))));
        $partScopeSql = '';
        $moldParams = $orgParams;
        if ($partIds !== []) {
            $partScopeSql = ' AND product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
            $moldParams = array_merge($moldParams, $partIds);
        }
        try {
            $machines = DB::fetchAll(
                "SELECT id, machine_no, machine_name FROM machines WHERE is_active = 1 AND {$orgCondition}{$machineScopeSql} ORDER BY machine_no ASC LIMIT 60",
                $machineParams
            ) ?: [];
            $molds = DB::fetchAll(
                "SELECT id, mold_code, mold_name, product_id FROM part_molds WHERE {$orgCondition}{$partScopeSql} ORDER BY mold_code ASC LIMIT 60",
                $moldParams
            ) ?: [];
        } catch (\Throwable) {
            return ['machines' => [], 'molds' => []];
        }
        return ['machines' => $machines, 'molds' => $molds];
    }

    /**
     * Recorded QC checked/fail quantities per plan, or null when the QC
     * evidence is unavailable (callers render pending-QC as unknown then).
     *
     * @param array<int,int> $planIds
     * @return array<int,array{checked:float,fail:float,pending_entries:int}>|null
     */
    private static function qcEvidenceByPlan(array $planIds): ?array
    {
        if ($planIds === []) {
            return [];
        }
        try {
            $qcEvidenceByPlan = [];
            $placeholders = implode(',', array_fill(0, count($planIds), '?'));
            foreach (DB::fetchAll("SELECT production_plan_id, COALESCE(SUM(checked_qty), 0) AS checked_qty, COALESCE(SUM(fail_qty), 0) AS fail_qty, COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('open', 'recheck') THEN 1 ELSE 0 END), 0) AS pending_entries FROM qc_entries WHERE production_plan_id IN ({$placeholders}) GROUP BY production_plan_id", $planIds) ?: [] as $qcRow) {
                if (is_array($qcRow)) {
                    $qcEvidenceByPlan[(int)($qcRow['production_plan_id'] ?? 0)] = [
                        'checked' => (float)($qcRow['checked_qty'] ?? 0),
                        'fail' => (float)($qcRow['fail_qty'] ?? 0),
                        'pending_entries' => (int)($qcRow['pending_entries'] ?? 0),
                    ];
                }
            }
            return $qcEvidenceByPlan;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Recorded-assignment people evidence for one affected plan
     * (Proposal B): SBAIO-owned read contract only, cached per
     * (organization, machine, date) within one enrichment. States:
     * recorded (explicit links exist), none_recorded (contract present,
     * no linked assignments), unknown (contract absent/unavailable).
     * Never certifies presence, qualification, or authorization.
     *
     * @param array<string,mixed> $planRow
     * @param array<string,array<string,mixed>> $cache
     * @return array<string,mixed>
     */
    private static function peopleLaneForPlan(array $planRow, array &$cache): array
    {
        $organizationId = (int)($planRow['organization_id'] ?? 0);
        $machineId = (int)($planRow['machine_id'] ?? 0);
        $date = trim((string)($planRow['date'] ?? ''));
        if ($machineId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return ['state' => 'unknown', 'reason' => 'personnel_link_contract_absent'];
        }
        $cacheKey = $organizationId . '|' . $machineId . '|' . $date;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }
        $lane = ['state' => 'unknown', 'reason' => 'personnel_link_contract_absent'];
        try {
            require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
            if (class_exists('\\Apps\\Hr\\Services\\StaffingAvailabilityReadService')) {
                $result = \Apps\Hr\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate(
                    $organizationId > 0 ? $organizationId : null,
                    $machineId,
                    $date
                );
                if (($result['state'] ?? '') === 'recorded') {
                    $lane = [
                        'state' => 'recorded',
                        'count' => (int)($result['count'] ?? 0),
                        'roles' => (array)($result['roles'] ?? []),
                    ];
                } elseif (($result['state'] ?? '') === 'none_recorded') {
                    $lane = ['state' => 'none_recorded', 'count' => 0, 'roles' => []];
                } elseif (trim((string)($result['reason'] ?? '')) !== '') {
                    $lane = ['state' => 'unknown', 'reason' => (string)$result['reason']];
                }
            }
        } catch (\Throwable) {
            $lane = ['state' => 'unknown', 'reason' => 'personnel_link_contract_absent'];
        }
        $cache[$cacheKey] = $lane;
        return $lane;
    }

    private static function assemblyLinkColumnAvailable(): bool
    {
        // Uncached deliberately: migrations applied mid-process must be
        // observed immediately (one metadata query per enrichment).
        try {
            return DB::fetchOne("SHOW COLUMNS FROM mfg_assembly_entries LIKE 'production_plan_id'") !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Downstream evidence per affected plan from owning-module records:
     * recorded dispatch commitments linked by production plan, and
     * product-level open-order shortage exposure (estimated delivery
     * risk; no delay inferred). Assembly evidence comes only from
     * explicitly captured production_plan_id links (Proposal A);
     * without the migrated column the lane is unknown with reason
     * no_production_plan_link, with the column but no linked rows it is
     * no_production_plan_link_recorded, and product/date matching is
     * never used as a substitute link.
     * Map failures
     * degrade that lane to null (unknown), never to zero.
     *
     * @param array<int,array<string,mixed>> $plans
     * @return array<int,array<string,mixed>>
     */
    private static function enrichDownstream(array $plans): array
    {
        if ($plans === []) {
            return $plans;
        }
        $planIds = [];
        $productIds = [];
        foreach ($plans as $planRow) {
            if (is_array($planRow)) {
                if ((int)($planRow['id'] ?? 0) > 0) {
                    $planIds[] = (int)$planRow['id'];
                }
                if ((int)($planRow['product_id'] ?? 0) > 0) {
                    $productIds[(int)$planRow['product_id']] = true;
                }
            }
        }
        $dispatchByPlan = null;
        try {
            $dispatchByPlan = [];
            if ($planIds !== []) {
                $placeholders = implode(',', array_fill(0, count($planIds), '?'));
                foreach (DB::fetchAll("SELECT production_plan_id, COUNT(*) AS n, COALESCE(SUM(dispatchable_qty), 0) AS qty FROM dispatch_entries WHERE production_plan_id IN ({$placeholders}) GROUP BY production_plan_id", $planIds) ?: [] as $dispatchRow) {
                    if (is_array($dispatchRow)) {
                        $dispatchByPlan[(int)($dispatchRow['production_plan_id'] ?? 0)] = [
                            'count' => (int)($dispatchRow['n'] ?? 0),
                            'qty' => round((float)($dispatchRow['qty'] ?? 0), 2),
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            $dispatchByPlan = null;
        }
        $ordersByProduct = null;
        try {
            $ordersByProduct = [];
            $productIdList = array_keys($productIds);
            if ($productIdList !== []) {
                $placeholders = implode(',', array_fill(0, count($productIdList), '?'));
                foreach (DB::fetchAll("SELECT product_id, COUNT(*) AS n, COALESCE(SUM(shortage_qty), 0) AS shortage_qty, MIN(COALESCE(required_date, order_date)) AS earliest_required FROM daily_orders WHERE product_id IN ({$placeholders}) AND LOWER(COALESCE(status, '')) NOT IN ('closed', 'completed', 'cancelled', 'canceled') AND COALESCE(shortage_qty, 0) > 0 GROUP BY product_id", $productIdList) ?: [] as $orderRow) {
                    if (is_array($orderRow)) {
                        $ordersByProduct[(int)($orderRow['product_id'] ?? 0)] = [
                            'count' => (int)($orderRow['n'] ?? 0),
                            'shortage_qty' => round((float)($orderRow['shortage_qty'] ?? 0), 2),
                            'earliest_required' => $orderRow['earliest_required'] === null ? null : (string)$orderRow['earliest_required'],
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            $ordersByProduct = null;
        }

        $peopleCache = [];

        // Assembly lane (Proposal A): explicit production-plan links
        // captured at execution time. Pre-migration installs (column
        // absent) keep the contract-absent unknown; migrated installs
        // without linked rows report link-not-recorded. Product/date
        // matching is never used as a substitute link.
        $assemblyLinkAvailable = self::assemblyLinkColumnAvailable();
        $assemblyByPlan = null;
        if ($assemblyLinkAvailable) {
            try {
                $assemblyByPlan = [];
                if ($planIds !== []) {
                    $assemblyPlaceholders = implode(',', array_fill(0, count($planIds), '?'));
                    $assemblyRows = DB::fetchAll(
                        "SELECT production_plan_id, COUNT(*) AS n,
                                COALESCE(SUM(planned_qty), 0) AS planned_qty,
                                COALESCE(SUM(completed_qty), 0) AS completed_qty,
                                COALESCE(SUM(rejected_qty), 0) AS rejected_qty,
                                GROUP_CONCAT(DISTINCT status SEPARATOR ',') AS statuses
                         FROM mfg_assembly_entries
                         WHERE production_plan_id IN ({$assemblyPlaceholders})
                           AND LOWER(COALESCE(status, '')) <> 'cancelled'
                         GROUP BY production_plan_id",
                        $planIds
                    ) ?: [];
                    foreach ($assemblyRows as $assemblyRow) {
                        if (is_array($assemblyRow)) {
                            $assemblyByPlan[(int)($assemblyRow['production_plan_id'] ?? 0)] = [
                                'entries' => (int)($assemblyRow['n'] ?? 0),
                                'planned_qty' => round((float)($assemblyRow['planned_qty'] ?? 0), 2),
                                'completed_qty' => round((float)($assemblyRow['completed_qty'] ?? 0), 2),
                                'rejected_qty' => round((float)($assemblyRow['rejected_qty'] ?? 0), 2),
                                'statuses' => array_values(array_filter(array_map('trim', explode(',', (string)($assemblyRow['statuses'] ?? ''))))),
                            ];
                        }
                    }
                }
            } catch (\Throwable) {
                $assemblyByPlan = null;
                $assemblyLinkAvailable = false;
            }
        }

        foreach ($plans as &$planRow) {
            if (!is_array($planRow)) {
                continue;
            }
            $planId = (int)($planRow['id'] ?? 0);
            $productId = (int)($planRow['product_id'] ?? 0);
            if (!$assemblyLinkAvailable) {
                $assemblyLane = ['state' => 'unknown', 'reason' => 'no_production_plan_link'];
            } elseif ($assemblyByPlan === null) {
                $assemblyLane = ['state' => 'unknown', 'reason' => 'no_production_plan_link'];
            } elseif (isset($assemblyByPlan[$planId])) {
                $assemblyLane = [
                    'state' => 'confirmed',
                    'entries' => $assemblyByPlan[$planId]['entries'],
                    'planned_qty' => $assemblyByPlan[$planId]['planned_qty'],
                    'completed_qty' => $assemblyByPlan[$planId]['completed_qty'],
                    'rejected_qty' => $assemblyByPlan[$planId]['rejected_qty'],
                    'statuses' => $assemblyByPlan[$planId]['statuses'],
                ];
            } else {
                $assemblyLane = ['state' => 'unknown', 'reason' => 'no_production_plan_link_recorded'];
            }
            $peopleLane = self::peopleLaneForPlan($planRow, $peopleCache);
            $planRow['downstream'] = [
                'dispatch' => $dispatchByPlan === null ? null : ($dispatchByPlan[$planId] ?? ['count' => 0, 'qty' => 0.0]),
                'orders' => $ordersByProduct === null ? null : ($ordersByProduct[$productId] ?? ['count' => 0, 'shortage_qty' => 0.0, 'earliest_required' => null]),
                'assembly' => $assemblyLane,
                'people' => $peopleLane,
            ];
        }
        unset($planRow);

        return $plans;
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
                "SELECT pp.id, pp.plan_date, pp.status, pp.planned_qty, pp.product_id, pp.mold_revision_id, pp.machine_id, pp.runtime, pp.organization_id,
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
        $qcEvidenceByPlan = self::qcEvidenceByPlan($planIds);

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
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'organization_id' => (int)($row['organization_id'] ?? 0),
                'runtime_hours' => isset($row['runtime']) && is_numeric($row['runtime']) ? (float)$row['runtime'] : null,
                'checked_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0),
                'fail_qty' => $qcEvidenceByPlan === null ? null : (float)(($qcEvidenceByPlan[$planId] ?? [])['fail'] ?? 0.0),
                'pending_qc_entries' => $qcEvidenceByPlan === null ? null : (int)(($qcEvidenceByPlan[$planId] ?? [])['pending_entries'] ?? 0),
                'pending_qc_qty' => $qcEvidenceByPlan === null ? null : max(0.0, $posted - (float)(($qcEvidenceByPlan[$planId] ?? [])['checked'] ?? 0.0)),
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
