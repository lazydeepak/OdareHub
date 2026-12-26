<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Production Planning Slice 1:
 * Draft/overdue queue visibility + governed Draft submission in /u.
 *
 * Asserts queue predicate branches, terminal exclusion, workflow-state
 * derivation, can_submit composition, authorize/apply submit branch via
 * WorkflowTransitionEngine (no direct approval_status update), route
 * allowlist, view form + exact-context redirect, and lang keys. No
 * database is contacted; runtime route/workflow qualification is prepared
 * separately (probe_planning_draft_submit_route_database.php, unexecuted
 * pending Owner authorization).
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;
    return is_file($file) ? (string)file_get_contents($file) : '';
};

$service = $read('apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($service, "LOWER(pp.status) = 'draft'"), 'queue includes Drafts regardless of date');
$check(str_contains($service, "pp.plan_date < ? AND LOWER(pp.status) IN ('planned', 'inprogress')"), 'queue includes past-due Planned/InProgress');
$check(str_contains($service, "pp.plan_date >= ?"), 'queue preserves upcoming-plan visibility');
$check(str_contains($service, "NOT IN ('draft', 'completed', 'cancelled', 'canceled')"), 'terminal/cancelled excluded from actionable queue');
$check(str_contains($service, 'LIMIT 20') && str_contains($service, '$queueBranches'), 'queue uses bounded per-category partitions (Draft/overdue/upcoming cannot starve each other)');
$check(str_contains($service, 'pp.approval_status, pp.locked_at'), 'queue selects approval_status + locked_at for state derivation');
$check(str_contains($service, "\$row['can_submit']"), 'can_submit flag projected');
$check(str_contains($service, "self::productionWorkflowState(\$row) === 'draft'"), 'can_submit requires workflow draft state');
$check(str_contains($service, "can('workflow.production_plan.submit'"), 'submit permission gate uses established registry permission');
$check(str_contains($service, "if (\$target === 'Planned')"), 'authorize branch for governed submission');
$check(str_contains($service, 'WorkflowTransitionEngine::transition('), 'apply uses WorkflowTransitionEngine (no parallel transition implementation)');
$check(!str_contains($service, "'planned' => 'Planned'"), 'canonical operational statuses exclude Planned (submission is an explicit action, not a status target)');

$applyStart = strpos($service, 'function applyOperatorMutation');
$applyEnd = strpos($service, 'public static function authorizeOperatorCreate', $applyStart ?: 0);
$applyBody = ($applyStart !== false && $applyEnd !== false) ? substr($service, $applyStart, $applyEnd - $applyStart) : '';
$check($applyBody !== '' && !str_contains($applyBody, 'UPDATE production_plans SET approval_status'), 'applyOperatorMutation performs no direct approval_status update');
$check(str_contains($applyBody, "quickStatusUpdate"), 'Start/Complete quick path preserved');

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, "\$action === 'submit'") && str_contains($routes, "'InProgress', 'Completed'"), 'route dispatches explicit submit action separately from operational statuses');

$view = $read('apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, "!empty(\$planRow['can_submit'])"), 'view renders submit only when can_submit');
$check(str_contains($view, 'name="action" value="submit"'), 'submit form posts explicit submit action');
$check(str_contains($view, "?production_plan_id=' . \$planId"), 'submit returns to exact plan context');
$check(str_contains($view, "operator.production.workflow."), 'view displays workflow state when not draft');

$lang = $read('apps/Shell/Resources/lang/en.php');
$check(str_contains($lang, "'operator.production.action.submit'"), 'submit action lang key present');
$check(str_contains($lang, "'operator.production.workflow.submitted'"), 'submitted workflow lang key present');

echo sprintf("Planning draft lifecycle contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
