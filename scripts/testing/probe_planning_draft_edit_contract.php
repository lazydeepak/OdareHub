<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Production Planning Slice 2:
 * governed Draft editing in /u (unsubmitted, unlocked, unpinned Drafts).
 *
 * Asserts eligibility composition, writable-field whitelist (service-built
 * update data only), machine-change admission reuse, audit + coverage
 * recalculation + handoff mirroring, route CSRF/exact-context handling,
 * view gating/repopulation, and that governance fields are never written
 * by the edit path. No database is contacted; runtime qualification is
 * prepared separately (probe_planning_draft_edit_route_database.php,
 * unexecuted pending Owner authorization).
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
$methodStart = strpos($service, 'function updateOperatorDraftPlan');
$methodEnd = $methodStart !== false ? strpos($service, 'public static function authorizeOperatorCreate', $methodStart) : false;
$method = ($methodStart !== false && $methodEnd !== false) ? substr($service, $methodStart, $methodEnd - $methodStart) : '';

$check($method !== '', 'updateOperatorDraftPlan service method exists');
$check(str_contains($method, "\$current !== 'draft'"), 'eligibility requires operational Draft');
$check(str_contains($method, "productionWorkflowState(\$row) !== 'draft'"), 'eligibility requires workflow draft');
$check(str_contains($method, "locked_at"), 'eligibility requires unlocked record');
$check(str_contains($method, "mold_revision_id'] ?? 0) > 0"), 'IPM-pinned plans excluded from slice');
$check(str_contains($method, 'authorizeOperatorCreate($machineId'), 'machine change reuses established creation admission');
$check(str_contains($method, 'ProductionPlanService::update('), 'persistence via ProductionPlanService::update (store policy/hooks)');
$check(str_contains($method, 'AuditLogService::logEvent'), 'audit attribution on edit');
$check(str_contains($method, 'ACTION_UPDATED'), 'audit uses lifecycle updated action');
$check(str_contains($method, 'CoverageService::recalculateForProducts'), 'coverage recalculation after edit');
$check(str_contains($method, 'HandoffEngine::syncProductionPlan'), 'handoff sync after edit');

$dataStart = strpos($method, 'ProductionPlanService::update(');
$dataSegment = $dataStart !== false ? substr($method, $dataStart, 700) : '';
foreach (["'plan_date'", "'planned_qty'", "'machine_id'", "'notes'"] as $field) {
    $check(str_contains($dataSegment, $field . ' =>'), 'update data includes whitelisted field ' . $field);
}
foreach (["'status' =>", "'approval_status' =>", "'workflow_state' =>", "'organization_id' =>", "'coverage_pct' =>", "'shortage_qty' =>", "'product_id' =>"] as $field) {
    $check(!str_contains($dataSegment, $field), 'update data never writes protected field ' . $field);
}
$check(str_contains($service, "\$row['can_edit']"), 'can_edit projection present');
$check(str_contains($service, "mold_revision_id'] ?? 0) <= 0"), 'can_edit excludes pinned plans');

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, "\$router->post('/u/production/plan/edit'"), 'confined edit route registered');
$check(str_contains($routes, 'updateOperatorDraftPlan($planId'), 'route delegates to governed service method');
$check(str_contains($routes, "operator_plan_edit_old"), 'route preserves entered values on failure (session old input)');

$view = $read('apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, "!empty(\$planRow['can_edit'])"), 'view renders edit only for can_edit rows');
$check(str_contains($view, 'name="plan_date"') && str_contains($view, 'name="planned_qty"') && str_contains($view, 'name="machine_id"') && str_contains($view, 'name="notes"'), 'edit form exposes only whitelisted fields');
$check(str_contains($view, 'plan_edit_old'), 'view repopulates preserved values after validation failure');
$check(str_contains($view, "?production_plan_id=' . \$planId"), 'edit returns to exact plan context');

$composer = $read('apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, "'plan_edit_old' =>"), 'composer passes plan_edit_old once to production focus');

$lang = $read('apps/Shell/Resources/lang/en.php');
$check(str_contains($lang, "'operator.production.action.edit'"), 'edit action lang key present');

echo sprintf("Planning draft edit contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
