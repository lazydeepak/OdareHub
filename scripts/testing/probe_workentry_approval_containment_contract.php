<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Production/Assembly Work Entry
 * approval containment.
 *
 * Asserts the removed paths cannot be reached (role maps, rendering,
 * loaders, POST dispatch, direct mutation methods/labels) while legitimate
 * recording, defect reporting and the untouched dispatch_request path
 * remain. No database is contacted; runtime crafted-request qualification
 * is prepared separately (probe_workentry_approval_route_database.php,
 * unexecuted pending Owner authorization).
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');

foreach ([
    "'production_plan'",
    "'assembly_plan'",
    "'plan_status'",
    'approval/production_plan',
    'approval/assembly_plan',
    'update/plan_status',
    'loadPendingProductionPlans',
    'loadPendingAssemblyPlans',
    'fieldsUpdatePlanStatus',
    'updatePlanStatus',
    "saveApproval('production_plans'",
    "saveApproval('assembly_plans'",
    'pending_production_plans',
    'pending_assembly_plans',
] as $needle) {
    $check(!str_contains($composer, $needle), 'removed path absent: ' . $needle);
}

$check(str_contains($composer, "saveApproval('dispatch_entries'"), 'dispatch_request approval path unchanged (excluded scope)');
$check(substr_count($composer, "'dispatch_request'") >= 3, 'dispatch_request remains in role maps/labels');
$check(str_contains($composer, 'function updateDispatchStatus'), 'dispatch_status update unchanged (excluded scope)');
$check(str_contains($composer, 'function saveReportDefect'), 'defect reporting preserved');
$check(str_contains($composer, 'PURPOSE_WORK_ENTRY_DEFECT'), 'defect submission-token consumption preserved');
$check(str_contains($composer, 'function updateProductionEntry'), 'production entry update/recording preserved');
$check(str_contains($composer, "'production_entry'"), 'production_entry recording types preserved');
$check(str_contains($composer, 'function fieldsApproval'), 'generic fieldsApproval helper retained for dispatch_request');
$check(str_contains($composer, 'function saveApproval'), 'generic saveApproval helper retained for dispatch_request only');

echo sprintf("WorkEntry approval containment contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
