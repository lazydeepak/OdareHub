<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\Auth;
use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanFollowUpService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';

/**
 * Responsibility: explainable planning recommendations for the Production
 * Leader Workspace, composed from existing comparison, follow-up and
 * readiness evidence.
 * Layer: Manufacturing module service (ProductionPlans).
 * Dependencies: ProductionPlanningComparisonService, ProductionPlanFollowUpService,
 * ProductionPlanReadinessProjectionService, ProductOrganizationScope.
 * Key Side Effects: none (SELECT only).
 *
 * Recommendations are decision support only: each carries its reason,
 * supporting evidence, uncertainty and a link to an existing authorized
 * review surface. Nothing here creates, approves, allocates or releases a
 * plan, and unknown evidence yields investigation items, never critical
 * conclusions.
 */
final class ProductionPlanningRecommendationService
{
    public const DEFAULT_LIMIT = 20;
    public const MAX_LIMIT = 50;

    /** @var array<string,string> */
    private const TITLES = [
        'recorded_shortage' => 'module.production_plans.recommendations.kind.recorded_shortage',
        'overdue_demand' => 'module.production_plans.recommendations.kind.overdue_demand',
        'stock_conflict' => 'module.production_plans.recommendations.kind.stock_conflict',
        'followup_review' => 'module.production_plans.recommendations.kind.followup_review',
        'machine_disruption' => 'module.production_plans.recommendations.kind.machine_disruption',
        'machine_incompatibility' => 'module.production_plans.recommendations.kind.machine_incompatibility',
        'capacity_deficit' => 'module.production_plans.recommendations.kind.capacity_deficit',
        'missing_evidence' => 'module.production_plans.recommendations.kind.missing_evidence',
        'unsupported_demand' => 'module.production_plans.recommendations.kind.unsupported_demand',
        'replanning_review' => 'module.production_plans.recommendations.kind.replanning_review',
    ];

    private const SEVERITY_RANK = ['critical' => 0, 'attention' => 1, 'investigation' => 2];

    /**
     * @return array<string,mixed>
     */
    public static function forUser(?array $user = null, int $limit = self::DEFAULT_LIMIT): array
    {
        $user = $user ?? Auth::user();
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return self::outcome('unavailable', 'authenticated_identity_required');
        }
        $limit = max(1, min(self::MAX_LIMIT, $limit));

        $comparison = ProductionPlanningComparisonService::forUser($user);
        if (($comparison['state'] ?? '') !== 'available') {
            return self::outcome('unavailable', (string)($comparison['reason'] ?? 'comparison_unavailable'));
        }
        $followUp = ProductionPlanFollowUpService::forUser($user);
        if (($followUp['state'] ?? '') !== 'available') {
            return self::outcome('unavailable', (string)($followUp['reason'] ?? 'follow_up_unavailable'));
        }

        $rows = [];
        $complete = ($comparison['complete'] ?? true) === true && ($followUp['complete'] ?? true) === true;

        foreach ((array)($comparison['rows'] ?? []) as $productRow) {
            $productId = (int)($productRow['product_id'] ?? 0);
            $shortage = is_array($productRow['shortage_observation'] ?? null) ? $productRow['shortage_observation'] : [];
            $shortageValue = $shortage['value'] ?? null;
            if ($shortageValue !== null && is_numeric((string)$shortageValue) && (float)$shortageValue > 0) {
                $recorded = ($shortage['state'] ?? '') === 'recorded';
                $rows[] = self::row(
                    'recorded_shortage',
                    $recorded ? 'critical' : 'investigation',
                    $recorded ? 'recorded_shortage_on_open_orders' : 'shortage_partially_calculated',
                    ['shortage_qty' => (string)$shortageValue, 'shortage_state' => (string)($shortage['state'] ?? '')],
                    null,
                    $productId,
                    $recorded ? 'recorded_on_open_orders' : 'calculation_coverage_incomplete',
                    '/apps/manufacturing/production-plans'
                );
            }
            $overdue = (array)($productRow['demand_buckets']['overdue'] ?? []);
            if (($overdue['state'] ?? '') === 'recorded' && is_numeric((string)($overdue['value'] ?? '')) && (float)$overdue['value'] > 0) {
                $rows[] = self::row(
                    'overdue_demand',
                    'attention',
                    'overdue_open_demand_recorded',
                    ['overdue_qty' => (string)$overdue['value'], 'earliest_required_date' => (string)($productRow['urgency']['earliest_required_date'] ?? '')],
                    null,
                    $productId,
                    'descriptive_due_date_comparison',
                    '/apps/manufacturing/production-plans'
                );
            }
            $stock = is_array($productRow['stock_observation'] ?? null) ? $productRow['stock_observation'] : [];
            if (($stock['state'] ?? '') === 'conflicted') {
                $rows[] = self::row(
                    'stock_conflict',
                    'investigation',
                    'conflicting_stock_observations',
                    ['values' => implode(',', array_map(static fn (mixed $v): string => (string)$v, (array)($stock['values'] ?? [])))],
                    null,
                    $productId,
                    'conflicting_snapshot_evidence',
                    '/apps/manufacturing/production-plans'
                );
            }
        }

        foreach ((array)($comparison['rows'] ?? []) as $productRow) {
            $productId = (int)($productRow['product_id'] ?? 0);
            foreach (['overdue', 'in_window'] as $bucket) {
                $demandBucket = (array)($productRow['demand_buckets'][$bucket] ?? []);
                if (($demandBucket['state'] ?? '') !== 'recorded' || ($demandBucket['value'] ?? null) === null) {
                    continue;
                }
                $demandValue = (float)$demandBucket['value'];
                if ($demandValue <= 0) {
                    continue;
                }
                $timely = (array)($productRow['timely_intentions'][$bucket] ?? []);
                $late = (array)($productRow['late_intentions'][$bucket] ?? []);
                $timelyValue = ($timely['state'] ?? '') === 'recorded' ? (float)($timely['value'] ?? 0) : 0.0;
                $cutoff = (string)($timely['cutoff'] ?? '');
                if ($timelyValue < $demandValue) {
                    $rows[] = self::row(
                        'unsupported_demand',
                        $bucket === 'overdue' ? 'critical' : 'attention',
                        'timely_intentions_below_demand',
                        [
                            'bucket' => $bucket,
                            'demand_qty' => (string)$demandBucket['value'],
                            'timely_planned_qty' => $timelyValue > 0 ? (string)($timely['value'] ?? '0.00') : '0.00',
                            'cutoff_date' => $cutoff,
                        ],
                        null,
                        $productId,
                        'planned_intentions_are_not_guaranteed_supply',
                        '/apps/manufacturing/production-plans'
                    );
                }
                if (($late['state'] ?? '') === 'recorded' && (float)($late['value'] ?? 0) > 0) {
                    $rows[] = self::row(
                        'replanning_review',
                        'attention',
                        'production_intentions_after_required_date',
                        [
                            'bucket' => $bucket,
                            'late_planned_qty' => (string)$late['value'],
                            'cutoff_date' => $cutoff,
                        ],
                        null,
                        $productId,
                        'options_require_authorized_human_decision',
                        '/apps/manufacturing/production-plans'
                    );
                }
            }
        }

        $contexts = [];
        $followRows = (array)($followUp['rows'] ?? []);
        // The follow-up queue surfaces workflow-attention plans; disruption
        // and incompatibility evidence can also sit on recent admitted
        // plans, so merge a bounded recent-candidate scan under the same
        // organization predicate and assignment scope.
        $seenPlanIds = [];
        foreach ($followRows as $followRow) {
            $seenPlanIds[(int)($followRow['id'] ?? 0)] = true;
        }
        [$candidateIds, $candidateScanFailed] = self::recentCandidatePlanIds($user, $limit, $seenPlanIds);
        if ($candidateScanFailed) {
            $complete = false;
        }
        foreach ($candidateIds as $candidateId) {
            $followRows[] = ['id' => $candidateId, 'actions' => []];
        }
        foreach ($followRows as $followRow) {
            $planId = (int)($followRow['id'] ?? 0);
            if ($planId <= 0) {
                continue;
            }
            $actions = (array)($followRow['actions'] ?? []);
            if ($actions !== []) {
                $rows[] = self::row(
                    'followup_review',
                    'attention',
                    'workflow_action_available',
                    ['workflow_state' => (string)($followRow['workflow_state'] ?? ''), 'approval_status' => (string)($followRow['approval_status'] ?? '')],
                    $planId,
                    null,
                    'authorized_action_from_workflow_policy',
                    '/apps/manufacturing/production-plans/edit?id=' . $planId
                );
            }

            $context = self::contextForPlan($planId, $user, $contexts);
            if (!$context instanceof OrganizationMembershipContext) {
                continue;
            }
            $readiness = ProductionPlanReadinessProjectionService::build($planId, $context);
            if (($readiness['state'] ?? '') !== 'available') {
                continue;
            }
            $resources = (array)($readiness['resources'] ?? []);
            $availability = (array)($resources['machine_availability'] ?? []);
            $availabilityReason = (string)($availability['reason'] ?? '');
            if (($availability['state'] ?? '') === 'unavailable'
                && in_array($availabilityReason, ['machine_unavailable_down', 'machine_unavailable_maintenance', 'open_machine_intervention'], true)) {
                $rows[] = self::row(
                    'machine_disruption',
                    'critical',
                    $availabilityReason,
                    ['operational_state' => (string)($availability['operational_state'] ?? '')],
                    $planId,
                    null,
                    'observed_operational_evidence',
                    '/apps/manufacturing/production-plans/edit?id=' . $planId
                );
            }
            $compatibility = (array)($resources['machine_compatibility'] ?? []);
            if (($compatibility['state'] ?? '') === 'confirmed_incompatible') {
                $rows[] = self::row(
                    'machine_incompatibility',
                    'critical',
                    'represented_engineering_contradiction',
                    ['reason' => (string)($compatibility['reason'] ?? '')],
                    $planId,
                    null,
                    'represented_engineering_checks_only',
                    '/apps/manufacturing/production-plans/edit?id=' . $planId
                );
            }
            $liveCapacity = (array)($resources['production_capacity_live'] ?? []);
            $liveCalc = (array)($liveCapacity['calculation'] ?? []);
            if (($liveCalc['margin_state'] ?? null) === 'deficit') {
                $rows[] = self::row(
                    'capacity_deficit',
                    'attention',
                    'capacity_margin_deficit_under_recorded_assumption',
                    ['margin_hours' => (string)($liveCalc['margin_hours'] ?? ''), 'total_hours' => (string)($liveCalc['total_hours'] ?? '')],
                    $planId,
                    null,
                    'recorded_scenario_assumption_only',
                    '/apps/manufacturing/production-plans/edit?id=' . $planId
                );
            }
            $missing = [];
            if (in_array((string)($resources['material_requirements']['state'] ?? ''), ['unresolved', 'unavailable'], true)) {
                $missing[] = 'material_evidence';
            }
            if ((string)($liveCapacity['labor']['state'] ?? '') === 'unavailable') {
                $missing[] = 'staffing_assumption';
            }
            if (($availability['state'] ?? '') === 'unresolved') {
                $missing[] = 'operational_state';
            }
            if ($missing !== []) {
                $rows[] = self::row(
                    'missing_evidence',
                    'investigation',
                    'evidence_incomplete',
                    ['missing' => implode(',', $missing)],
                    $planId,
                    null,
                    'unknown_is_not_zero',
                    '/apps/manufacturing/production-plans/edit?id=' . $planId
                );
            }
        }

        $kindRank = [
            'recorded_shortage' => 0, 'overdue_demand' => 0, 'stock_conflict' => 1,
            'machine_disruption' => 0, 'machine_incompatibility' => 0, 'capacity_deficit' => 1,
            'followup_review' => 2, 'unsupported_demand' => 1, 'replanning_review' => 1, 'missing_evidence' => 3,
        ];
        $productLabels = [];
        foreach ((array)($comparison['rows'] ?? []) as $productRow) {
            $productLabels[(int)($productRow['product_id'] ?? 0)] = trim((string)($productRow['product_name'] ?? '') . ' (' . (string)($productRow['product_number'] ?? '') . ')');
        }
        $followLabels = [];
        foreach ((array)($followUp['rows'] ?? []) as $followRow) {
            $followLabels[(int)($followRow['id'] ?? 0)] = [
                trim((string)($followRow['product_name'] ?? '') . ' (' . (string)($followRow['product_number'] ?? '') . ')'),
                (string)($followRow['plan_date'] ?? ''),
            ];
        }
        foreach ($rows as &$recommendationRow) {
            $planIdForLabel = (int)($recommendationRow['plan_id'] ?? 0);
            if ($planIdForLabel > 0 && isset($followLabels[$planIdForLabel])) {
                $recommendationRow['product_label'] = $followLabels[$planIdForLabel][0];
                $recommendationRow['plan_date'] = $followLabels[$planIdForLabel][1];
            } elseif ((int)($recommendationRow['product_id'] ?? 0) > 0) {
                $recommendationRow['product_label'] = $productLabels[(int)$recommendationRow['product_id']] ?? '';
            }
        }
        unset($recommendationRow);

        usort($rows, static function (array $left, array $right) use ($kindRank): int {
            $rank = (self::SEVERITY_RANK[$left['severity']] ?? 9) <=> (self::SEVERITY_RANK[$right['severity']] ?? 9);
            if ($rank !== 0) {
                return $rank;
            }
            $kind = ($kindRank[$left['kind']] ?? 9) <=> ($kindRank[$right['kind']] ?? 9);
            if ($kind !== 0) {
                return $kind;
            }
            return ($left['plan_id'] ?? PHP_INT_MAX) <=> ($right['plan_id'] ?? PHP_INT_MAX);
        });
        if (count($rows) > $limit) {
            $rows = array_slice($rows, 0, $limit);
            $complete = false;
        }

        return [
            'state' => 'available',
            'reason' => $complete ? '' : 'scan_limit_reached',
            'semantics' => 'decision_support_only',
            'safety_certified' => false,
            'complete' => $complete,
            'rows' => $rows,
        ];
    }


    /**
     * Bounded recent admitted plans (newest first) for readiness-based
     * recommendations, under the same organization predicate and
     * assignment scope as the plans index.
     *
     * @param array<int,bool> $exclude
     * @return array{0:array<int,int>,1:bool}
     */
    private static function recentCandidatePlanIds(array $user, int $limit, array $exclude): array
    {
        try {
            $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($user);
            if (!is_array($scope) || ($scope['denied'] ?? false)) {
                return [[], false];
            }
            $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
            $organization = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
                $memberships['state'],
                $memberships['ids']
            );
            [$partSql, $partParams] = self::scopeFilter('pp', 'product_id', (array)($scope['part_ids'] ?? []));
            [$machineSql, $machineParams] = self::scopeFilter('pp', 'machine_id', (array)($scope['machine_ids'] ?? []));
            $rows = DB::fetchAll(
                "SELECT pp.id FROM production_plans pp
                 WHERE pp.organization_id IS NOT NULL
                   AND {$partSql} AND {$machineSql} AND {$organization['sql']}
                   AND LOWER(COALESCE(pp.status,'')) NOT IN ('cancelled','canceled','completed','closed')
                 ORDER BY pp.plan_date DESC, pp.id DESC
                 LIMIT " . ($limit + count($exclude)),
                array_merge($partParams, $machineParams, $organization['params'])
            );
        } catch (\Throwable) {
            return [[], true];
        }
        $ids = [];
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id > 0 && !isset($exclude[$id])) {
                $ids[] = $id;
                $exclude[$id] = true;
                if (count($ids) >= $limit) {
                    break;
                }
            }
        }
        return [$ids, false];
    }

    /** @return array{0:string,1:array<int,int>} */
    private static function scopeFilter(string $alias, string $column, array $ids): array
    {
        if ($ids === []) {
            return ['1=1', []];
        }
        return [
            $alias . '.' . $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            $ids,
        ];
    }

    /**
     * @param array<string,mixed> $evidence
     * @return array<string,mixed>
     */
    private static function row(
        string $kind,
        string $severity,
        string $reason,
        array $evidence,
        ?int $planId,
        ?int $productId,
        string $uncertainty,
        string $url
    ): array {
        $summaryParts = [];
        foreach ($evidence as $evidenceKey => $evidenceValue) {
            $summaryParts[] = $evidenceKey . '=' . (is_array($evidenceValue) ? implode(',', array_map(static fn (mixed $v): string => (string)$v, $evidenceValue)) : (string)$evidenceValue);
        }

        return [
            'kind' => $kind,
            'title_key' => self::TITLES[$kind] ?? '',
            'severity' => $severity,
            'reason' => $reason,
            'evidence' => $evidence,
            'evidence_summary' => implode(' · ', $summaryParts),
            'plan_id' => $planId,
            'product_id' => $productId,
            'uncertainty' => $uncertainty,
            'next_action' => ['label_key' => 'module.production_plans.recommendations.review', 'url' => $url],
        ];
    }

    /**
     * @param array<int,OrganizationMembershipContext|null> $cache
     */
    private static function contextForPlan(int $planId, array $user, array &$cache): ?OrganizationMembershipContext
    {
        try {
            $plan = DB::fetchOne('SELECT organization_id FROM production_plans WHERE id=? LIMIT 1', [$planId]);
        } catch (\Throwable) {
            return null;
        }
        $organizationId = (int)($plan['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return null;
        }
        if (!array_key_exists($organizationId, $cache)) {
            try {
                $resolved = ProductOrganizationScope::resolve($organizationId, static fn (): array => $user);
                $candidate = $resolved['context'] ?? null;
                $cache[$organizationId] = (($resolved['allowed'] ?? false) === true
                    && $candidate instanceof OrganizationMembershipContext
                    && $candidate->organizationId() === $organizationId) ? $candidate : null;
            } catch (\Throwable) {
                $cache[$organizationId] = null;
            }
        }
        return $cache[$organizationId];
    }

    /** @return array<string,mixed> */
    private static function outcome(string $state, string $reason): array
    {
        return [
            'state' => $state,
            'reason' => $reason,
            'semantics' => 'decision_support_only',
            'safety_certified' => false,
            'complete' => $state === 'available',
            'rows' => [],
        ];
    }
}
