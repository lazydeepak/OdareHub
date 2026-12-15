<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-EXECUTION-NAV-01.
 *
 * Exercises the pure form-context resolution and recordable-plan predicate
 * plus the shift-exception consolidation, then asserts the source contracts
 * for canonical routes, exact-plan filtering, admitted plan-detail links
 * and operator confinement. No database is contacted; authenticated and
 * rendered behaviour remains deferred qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReferenceService.php';
require_once $root . '/apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php';

use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService as PlanRef;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

// --- Form-context resolution (actual pure function) ---
$sessionOld = [
    'production_plan_id' => 11,
    'organization_id' => 5,
    'submission_identity' => 'ipm-abc',
    'submission_fingerprint' => 'fp-1',
    'product_id' => 21,
    'machine_id' => 3,
    'produced_qty' => '10',
];
$context = PlanRef::resolveFormContext($sessionOld, []);
$check($context['old'] === $sessionOld && $context['explicit_plan_invalid'] === false,
    'no explicit navigation preserves rejected-input state unchanged');
$context = PlanRef::resolveFormContext($sessionOld, ['production_plan_id' => 11, 'organization_id' => 5]);
$check($context['old'] === $sessionOld && $context['explicit_plan_invalid'] === false,
    'same-plan retry preserves session state including submission identity');
$context = PlanRef::resolveFormContext($sessionOld, ['production_plan_id' => 12, 'organization_id' => 5]);
$check($context['old'] === [] && $context['explicit_plan_invalid'] === false,
    'different explicit plan drops all previous-attempt values and the stale submission identity');
$context = PlanRef::resolveFormContext($sessionOld, ['production_plan_id' => 'abc']);
$check($context['explicit_plan_invalid'] === true && $context['old'] === ['production_plan_id' => 'abc'],
    'malformed explicit plan is flagged invalid and retained raw so submission fails closed');
$context = PlanRef::resolveFormContext($sessionOld, ['production_plan_id' => '05']);
$check($context['explicit_plan_invalid'] === true,
    'non-canonical explicit plan reference is invalid, never silently downgraded');
$context = PlanRef::resolveFormContext($sessionOld, ['production_plan_id' => 0]);
$check($context['explicit_plan_invalid'] === false
    && !isset($context['old']['production_plan_id'])
    && !isset($context['old']['submission_identity'])
    && ($context['old']['produced_qty'] ?? null) === '10',
    'explicit zero plan drops plan-bound state but keeps typed generic values');
$context = PlanRef::resolveFormContext($sessionOld, ['organization_id' => 6]);
$check(!isset($context['old']['organization_id'])
    && !isset($context['old']['submission_identity'])
    && ($context['old']['production_plan_id'] ?? null) === 11,
    'organization switch drops organization-bound identity while keeping the plan for fail-closed resolution');
$context = PlanRef::resolveFormContext($sessionOld, ['organization_id' => 'x']);
$check(!isset($context['old']['organization_id']) && !isset($context['old']['submission_identity']),
    'malformed explicit organization drops organization-bound state');

// --- Recordable-plan predicate (actual pure function) ---
$recordable = [
    'id' => 11,
    'organization_id' => 5,
    'product_id' => 21,
    'machine_id' => 3,
    'mold_id' => 31,
    'mold_revision_id' => 41,
    'mold_revision_no' => 2,
    'status' => 'InProgress',
    'ipm_contract_version' => 'ipm-036-v1',
    'ipm_engineering_snapshot' => '{"target":1}',
    'ipm_assumptions_snapshot' => '{"a":1}',
    'ipm_calculation_snapshot' => '{"c":1}',
    'planned_qty' => '100.00',
];
$check(PlanRef::isRecordablePlan($recordable) === true, 'complete in-progress pinned plan is recordable');
$variant = $recordable;
$variant['status'] = 'Planned';
$check(PlanRef::isRecordablePlan($variant) === false, 'not-yet-in-progress plan is not recordable');
$variant = $recordable;
$variant['ipm_engineering_snapshot'] = '';
$check(PlanRef::isRecordablePlan($variant) === false, 'incomplete engineering snapshot is not recordable');
$variant = $recordable;
$variant['ipm_contract_version'] = 'other';
$check(PlanRef::isRecordablePlan($variant) === false, 'foreign contract version is not recordable');
$variant = $recordable;
$variant['planned_qty'] = '0.00';
$check(PlanRef::isRecordablePlan($variant) === false, 'zero planned quantity is not recordable');
$variant = $recordable;
$variant['organization_id'] = null;
$check(PlanRef::isRecordablePlan($variant) === false, 'legacy organization-less plan is not link-recordable');

// --- Shift-exception consolidation carries exact plan identity ---
$planRow = static fn(int $id): array => [
    'id' => $id,
    'machine_id' => 1,
    'machine_no' => 'M1',
    'product_name' => 'Part A',
    'parts_name' => 'Part A',
    'planned_qty' => 50,
    'produced_qty' => 0,
    'pending_qc_qty' => 0,
    'status' => 'InProgress',
];
$exceptions = MachinesAdapter::buildShiftExceptions([$planRow(101), $planRow(102)], [$planRow(103)], []);
$check(count($exceptions) === 3, 'distinct exact plans are never collapsed into one another');
$check(($exceptions[0]['production_plan_id'] ?? null) === 101 && ($exceptions[2]['production_plan_id'] ?? null) === 103,
    'exact plan identity is carried through consolidation');
$contextual = MachinesAdapter::buildShiftExceptions(
    [['machine_id' => 1, 'product_name' => 'Part A', 'planned_qty' => 50]],
    [['machine_id' => 1, 'product_name' => 'Part A', 'planned_qty' => 50]],
    []
);
$check(count($contextual) === 1 && ($contextual[0]['production_plan_id'] ?? null) === 0,
    'contextual rows without plan identity keep the existing dedupe and fabricate none');

// --- Controller source contracts ---
$entriesController = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(str_contains($entriesController, 'ProductionEntryPlanReferenceService::resolveFormContext'),
    'addForm resolves explicit navigation context before rendering');
$check(str_contains($entriesController, "t('production_entries.plan_reference_invalid')"),
    'malformed explicit plan context surfaces the invalid-reference error');
$recordingSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php');
$check(str_contains($recordingSource, 'ProductionEntrySubmissionIdentityService::fingerprint'),
    'submission identity fingerprint binding remains in the recording operation');
$check(str_contains($entriesController, "'production_plan_filter_state'"),
    'index exposes the exact-plan filter state to the view');
$check(str_contains($entriesController, "'AND pe.production_plan_id = ?'") || str_contains($entriesController, 'AND pe.production_plan_id = ?'),
    'index enforces the exact plan predicate when admitted');
$check(substr_count($entriesController, 'AND 1=0') >= 2,
    'index fails closed for unadmitted organization and unadmitted plan filters');

$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/routes.php');
$check(str_contains($routes, "'/apps/manufacturing/production-entries'")
    && str_contains($routes, "'/apps/manufacturing/production-entries/add'"),
    'canonical production-entries index and add routes are registered');
$check(str_contains($routes, "header('Location: ' . \$target, true, 302)"),
    'short-path GET aliases redirect to canonical destinations');
$check(str_contains($routes, "'/production-entries/add'"),
    'existing POST form target registration is retained');

$plansController = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$check(str_contains($plansController, "'execution_navigation' => \$executionNavigation")
    || str_contains($plansController, "'execution_navigation'"),
    'plan detail computes execution navigation');
$check(str_contains($plansController, 'ProductionEntryPlanReferenceService::isRecordablePlan'),
    'recording link visibility reuses the recordable-plan predicate');
$check(str_contains($plansController, 'VERDICT_MEMBER'),
    'execution navigation requires admitted membership verdict');

$editView = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/edit.php');
$check(str_contains($editView, '/apps/manufacturing/production-entries/add?production_plan_id=')
    && str_contains($editView, '&organization_id=')
    && str_contains($editView, '&redirect='),
    'record link carries exact plan, organization and safe return context');
$check(str_contains($editView, '/apps/manufacturing/production-entries?production_plan_id='),
    'review-entries link carries the exact plan filter context');
$check(str_contains($editView, "executionNavigation['recordable']"),
    'record link is gated on the recordable predicate, not mere plan existence');

$machinesView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/machines.php');
$check(str_contains($machinesView, '/qc') && str_contains($machinesView, "mchExceptionKind === 'waiting_qc'"),
    'waiting-QC exceptions link to the confined operator QC surface');
$check(!str_contains($machinesView, '/apps/manufacturing/production-plans'),
    'operator exception board never escapes to administrative plan destinations');

// --- Controller-to-view form contract (bounded correction) ---
$addView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/add.php');
$check(str_contains($entriesController, "'linked_context_failed' => \$linkedContextFailed"),
    'controller passes the linked-context failure flag to the view');
$failedPos = strpos($addView, 'if ($linkedContextFailed)');
$firstFormPos = strpos($addView, '<form');
$check($failedPos !== false && $firstFormPos !== false && $failedPos < $firstFormPos,
    'failed linked context renders no usable form in either variant');
$check(!str_contains($addView, "(int)(\$old['production_plan_id']"),
    'linked plan hidden field is no longer lossy-cast (malformed values cannot become 0 or a valid identity)');
$check(!str_contains($addView, "(int)(\$old['organization_id']"),
    'linked organization hidden field is no longer lossy-cast before strict parsing');
$check(str_contains($addView, 'e($rawPlanId)'),
    'hidden linked plan field preserves the raw submitted reference for fail-closed sanitization');
$check(str_contains($entriesController, "\$_SESSION['production_entries_old']"),
    'rejected-input state remains bound to the existing actor session lifecycle (no new session framework)');

// --- Locale resources ---
$entryKeys = [
    'production_entries.plan_reference_invalid',
    'production_entries.plan_filter_active',
    'production_entries.plan_filter_invalid',
    'production_entries.plan_filter_denied',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($entryKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-entries locale defines every new navigation label');
}
$planKeys = [
    'production_plans.execution_record',
    'production_plans.execution_review_entries',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($planKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-plans locale defines every new execution label');
}

echo sprintf("Execution navigation: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
