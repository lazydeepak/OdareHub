<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\Auth;
use App\Core\DB;
use Plugins\Workflow\Services\WorkflowGovernance;
use Plugins\Workflow\Services\WorkflowPolicy;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowPolicy.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowGovernance.php';

/**
 * Responsibility: bounded, read-only leader follow-up queue for owned ProductionPlans.
 * Layer: Manufacturing module service (ProductionPlans).
 * Dependencies: ProductionPlanRecordAdmissionService, WorkflowPolicy, WorkflowGovernance.
 * Key Side Effects: none (SELECT only).
 *
 * This is not an approval inbox: it performs no transition, exposes only
 * permission-derived links into the existing plan edit surface, and keeps
 * assignment and organization admission identical to the plans index.
 *
 * Candidate selection pages deterministically over the admitted rows instead
 * of filtering a fixed pre-fetch. A bounded scan that cannot establish
 * completeness reports that explicitly.
 */
final class ProductionPlanFollowUpService
{
    public const DEFAULT_LIMIT = 20;
    public const MAX_LIMIT = 50;
    public const DEFAULT_SCAN_LIMIT = 2000;
    private const SCAN_BATCH = 200;

    /** @var array<string,string> */
    private const ACTION_LABELS = [
        'submit' => 'module.production_plans.follow_up.action.submit',
        'reopen' => 'module.production_plans.follow_up.action.reopen',
        'approve' => 'module.production_plans.follow_up.action.approve',
        'reject' => 'module.production_plans.follow_up.action.reject',
        'hold' => 'module.production_plans.follow_up.action.hold',
        'resume' => 'module.production_plans.follow_up.action.resume',
        'finalize' => 'module.production_plans.follow_up.action.finalize',
        'cancel' => 'module.production_plans.follow_up.action.cancel',
    ];

    /**
     * @return array{state:string,reason:string,rows:array<int,array<string,mixed>>,complete:bool,truncated:bool,scanned:int}
     */
    public static function forUser(
        ?array $user = null,
        int $limit = self::DEFAULT_LIMIT,
        int $scanLimit = self::DEFAULT_SCAN_LIMIT
    ): array {
        $user = $user ?? Auth::user();
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return self::outcome('unavailable', 'authenticated_identity_required');
        }
        $limit = max(1, min(self::MAX_LIMIT, $limit));
        $scanLimit = max(1, min(self::DEFAULT_SCAN_LIMIT, $scanLimit));
        $scope = self::assignmentScope($user);
        if ($scope === null) {
            return self::outcome('unavailable', 'assignment_scope_unavailable');
        }
        if ($scope['denied']) {
            return self::outcome('available', '');
        }

        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $organization = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            $memberships['state'],
            $memberships['ids']
        );
        [$partSql, $partParams] = self::scopeFilter('pp', 'product_id', $scope['part_ids']);
        [$machineSql, $machineParams] = self::scopeFilter('pp', 'machine_id', $scope['machine_ids']);

        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? '')));
        $supervisory = ['approve', 'reject', 'hold', 'resume', 'finalize', 'cancel'];
        $queue = [];
        $scanned = 0;
        $complete = false;
        $truncated = false;
        $cursorDate = null;
        $cursorId = null;

        try {
            while ($scanned < $scanLimit) {
                $batch = min(self::SCAN_BATCH, $scanLimit - $scanned);
                $cursorSql = '';
                $cursorParams = [];
                if ($cursorId !== null) {
                    $cursorSql = ' AND (pp.plan_date > ? OR (pp.plan_date = ? AND pp.id > ?))';
                    $cursorParams = [$cursorDate, $cursorDate, $cursorId];
                }
                $rows = DB::fetchAll(
                    "SELECT pp.id, pp.plan_date, pp.planned_qty, pp.status, pp.approval_status,
                            pp.locked_at, pp.organization_id, pp.product_id, pp.machine_id,
                            p.parts_name, p.parts_number, m.machine_no, m.machine_name
                     FROM production_plans pp
                     LEFT JOIN products p ON p.id = pp.product_id
                     LEFT JOIN machines m ON m.id = pp.machine_id
                     WHERE {$partSql} AND {$machineSql} AND {$organization['sql']}{$cursorSql}
                     ORDER BY pp.plan_date ASC, pp.id ASC
                     LIMIT " . $batch,
                    array_merge($partParams, $machineParams, $organization['params'], $cursorParams)
                );
                if ($rows === []) {
                    $complete = true;
                    break;
                }
                foreach ($rows as $row) {
                    $scanned++;
                    $cursorDate = (string)($row['plan_date'] ?? '');
                    $cursorId = (int)($row['id'] ?? 0);

                    $row = WorkflowGovernance::withDefaults($row);
                    $actions = [];
                    foreach (array_keys(self::ACTION_LABELS) as $action) {
                        if ($authorityRole === 'app_user' && in_array($action, $supervisory, true)) {
                            continue;
                        }
                        if (WorkflowPolicy::canTransitionApproval(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $row, $action, $user)) {
                            $actions[] = [
                                'key' => $action,
                                'label_key' => self::ACTION_LABELS[$action],
                                'url' => '/apps/manufacturing/production-plans/edit?id=' . (int)($row['id'] ?? 0),
                            ];
                        }
                    }
                    $workflowState = \Plugins\Workflow\Services\WorkflowTransitionEngine::currentState(
                        WorkflowPolicy::MODULE_PRODUCTION_PLAN,
                        $row
                    );
                    $approvalState = strtolower(trim((string)($row['approval_status'] ?? '')));
                    $needsAttention = $actions !== []
                        || in_array($workflowState, ['submitted', 'rejected', 'reopened'], true)
                        || in_array($approvalState, ['pending approval', 'rejected', 'reopened'], true);
                    if (!$needsAttention) {
                        continue;
                    }
                    $queue[] = [
                        'id' => (int)($row['id'] ?? 0),
                        'plan_date' => (string)($row['plan_date'] ?? ''),
                        'product_name' => (string)($row['parts_name'] ?? ''),
                        'product_number' => (string)($row['parts_number'] ?? ''),
                        'machine_label' => trim((string)($row['machine_no'] ?? '') . ' - ' . (string)($row['machine_name'] ?? ''), ' -'),
                        'planned_qty' => (string)($row['planned_qty'] ?? ''),
                        'status' => (string)($row['status'] ?? ''),
                        'approval_status' => (string)($row['approval_status'] ?? ''),
                        'workflow_state' => $workflowState,
                        'locked' => trim((string)($row['locked_at'] ?? '')) !== '',
                        'actions' => $actions,
                    ];
                    if (count($queue) >= $limit) {
                        $truncated = true;
                        $complete = true;
                        break 2;
                    }
                }
                if (count($rows) < $batch) {
                    $complete = true;
                    break;
                }
            }
        } catch (\Throwable) {
            return self::outcome('unavailable', 'follow_up_read_unavailable');
        }

        return [
            'state' => 'available',
            'reason' => $complete ? '' : 'scan_limit_reached',
            'rows' => $queue,
            'complete' => $complete,
            'truncated' => $truncated,
            'scanned' => $scanned,
        ];
    }

    /**
     * @return array{state:string,reason:string,rows:array<int,array<string,mixed>>,complete:bool,truncated:bool,scanned:int}
     */
    private static function outcome(string $state, string $reason): array
    {
        return [
            'state' => $state,
            'reason' => $reason,
            'rows' => [],
            'complete' => $state === 'available',
            'truncated' => false,
            'scanned' => 0,
        ];
    }

    /**
     * @return array{machine_ids:array<int,int>,part_ids:array<int,int>,denied:bool}|null
     */
    private static function assignmentScope(array $user): ?array
    {
        if (!function_exists('platform_user_context_contract')) {
            return null;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $raw = (array)($context['scope'] ?? []);
            $denied = false;
            $out = [];
            foreach (['machine_ids', 'part_ids'] as $key) {
                if (!array_key_exists($key, $raw) || !is_array($raw[$key])) {
                    return null;
                }
                $values = [];
                foreach ($raw[$key] as $value) {
                    if ((string)$value === '-1') {
                        $denied = true;
                        continue;
                    }
                    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) {
                        return null;
                    }
                    $values[] = (int)$id;
                }
                $out[$key] = array_values(array_unique($values));
            }
            return ['machine_ids' => $out['machine_ids'], 'part_ids' => $out['part_ids'], 'denied' => $denied];
        } catch (\Throwable) {
            return null;
        }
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
}
