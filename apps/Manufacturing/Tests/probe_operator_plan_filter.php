<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-OPERATOR-EXECUTION-01.
 *
 * Verifies strict operator plan-id normalization, fail-closed malformed
 * filter behaviour at the service boundary (unauthorized scope short-
 * circuits before any query), exact-plan predicate wiring in both the
 * operator focus and admin build projections, and confined navigation
 * contracts. No database is contacted; authenticated browser behaviour
 * remains deferred qualification.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/ProductionOperationService.php';

use Apps\Manufacturing\Services\ProductionOperationService;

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

// --- Strict identity normalization (actual pure function) ---
$check(ProductionOperationService::normalizeOperatorId(5) === 5, 'positive int identity normalizes');
$check(ProductionOperationService::normalizeOperatorId('5') === 5, 'canonical numeric-string identity normalizes');
foreach (['05', '0', 0, -1, '-1', 'abc', '5.0', 1.5, null, ' 5', [5]] as $malformed) {
    $label = is_scalar($malformed) || $malformed === null ? var_export($malformed, true) : gettype($malformed);
    $check(ProductionOperationService::normalizeOperatorId($malformed) === null,
        'malformed identity fails closed: ' . $label);
}

// --- Fail-closed service shape without an authorized operator scope ---
$invalid = ProductionOperationService::operatorFocus('2026-12-15', null, 0, true);
$check(($invalid['plan_filter_invalid'] ?? null) === true && ($invalid['queue_rows'] ?? null) === [],
    'malformed explicit plan filter yields an empty queue, never an unrestricted listing');
$valid = ProductionOperationService::operatorFocus('2026-12-15', null, 7, false);
$check(($valid['production_plan_id'] ?? null) === 7 && ($valid['plan_filter_invalid'] ?? null) === false,
    'valid exact-plan filter identity is preserved through the focus shape');
$check(($valid['authorized'] ?? true) === false,
    'unauthorized operator scope still short-circuits before any plan retrieval');

// --- Signature defaults keep existing callers compatible ---
$focusParams = (new ReflectionMethod(ProductionOperationService::class, 'operatorFocus'))->getParameters();
$check(count($focusParams) === 5
    && $focusParams[2]->isDefaultValueAvailable() && $focusParams[2]->getDefaultValue() === 0
    && $focusParams[3]->isDefaultValueAvailable() && $focusParams[3]->getDefaultValue() === false
    && $focusParams[4]->isDefaultValueAvailable() && $focusParams[4]->getDefaultValue() === '',
    'operatorFocus exact-plan parameters are optional with safe defaults');
$buildParams = (new ReflectionMethod(ProductionOperationService::class, 'build'))->getParameters();
$check(count($buildParams) === 4 && $buildParams[3]->isDefaultValueAvailable() && $buildParams[3]->getDefaultValue() === 0,
    'build exact-plan parameter is optional with a safe default');

// --- Service source contracts ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($service, "' AND pp.id = ?'") || str_contains($service, 'AND pp.id = ?'),
    'exact-plan predicate is parameterized in service queries');
$check(substr_count($service, 'AND pp.id = ?') >= 2,
    'both operator-focus and admin-build projections enforce the exact-plan predicate');
$check(str_contains($service, "' AND 1=0'"),
    'malformed explicit plan filter fails closed in the admin projection');
$check(str_contains($service, '$planFilterInvalid'),
    'operator focus carries the explicit invalid-filter state');
$check(str_contains($service, 'authorizeOperatorMutation'),
    'existing operator mutation authorization remains in place');

// --- Controller / composer wiring contracts ---
$adminController = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionOperationController.php');
$check(str_contains($adminController, 'normalizeOperatorId') && str_contains($adminController, '?? -1'),
    'admin operation controller converts malformed plan filters to the fail-closed sentinel');
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'normalizeOperatorId($rawPlanId)'),
    'operator composer strictly normalizes the explicit plan filter');
$check(str_contains($composer, "'plan_filter_invalid'"),
    'composer forwards the invalid-filter state to the operator view');
$check(str_contains($composer, 'production_plan_id'),
    'composer forwards the admitted plan filter identity to the operator view');

// --- View contracts + confinement ---
$productionView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($productionView, 'operator.production.plan_filter.active'),
    'operator production view identifies the active exact-plan filter');
$check(str_contains($productionView, 'operator.production.plan_filter.invalid'),
    'operator production view presents malformed filters as unavailable');
$machinesView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/machines.php');
$check(str_contains($machinesView, '/production?production_plan_id='),
    'exception rows with exact plan identity link to the confined production surface');
$check(!str_contains($machinesView, '/apps/manufacturing/production-plans'),
    'operator machines view never escapes to administrative plan destinations');
$check(!str_contains($productionView, '/apps/manufacturing/production-plans'),
    'operator production view never escapes to administrative plan destinations');
$operationView = (string)file_get_contents($root . '/apps/Manufacturing/Views/execution/production_operation.php');
$check(str_contains($operationView, 'production_plans.plan_filter_active')
    && str_contains($operationView, 'production_plans.plan_filter_invalid'),
    'admin operation view communicates the exact-plan filter state');

// --- Locale resources ---
$shellKeys = [
    'operator.production.plan_filter.active',
    'operator.production.plan_filter.invalid',
    'operator.production.plan_filter.clear',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($shellKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' shell locale defines every plan-filter label');
}
$planKeys = [
    'production_plans.plan_filter_active',
    'production_plans.plan_filter_invalid',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($planKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-plans locale defines every plan-filter label');
}

echo sprintf("Operator plan filter: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
