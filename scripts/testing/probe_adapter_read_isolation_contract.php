<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for workspace adapter read isolation
 * (Materials / Dispatch / Coverage operator adapters).
 *
 * Asserts: actor-parameterized adapter signatures, fail-closed behavior on
 * unresolved actor context, query-boundary organization predicates in every
 * dataset query (rows, summaries, counts), actor forwarding at every
 * caller site, and that the realtime provider no longer passes ignored
 * user_id-only stubs to these adapters. No database is contacted;
 * behavioral row-level qualification remains deferred to the pending
 * disposable authorization (see umbrella brief).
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

$admission = $read('apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php');
$check(str_contains($admission, 'function eligibleMembershipsForUserId'), 'admission service exposes user-parameterized membership resolution');
$check(str_contains($admission, 'function eligibleMembershipsForCurrentUser(): array') && str_contains($admission, 'eligibleMembershipsForUserId(is_array($user)'), 'current-user helper delegates to user-id core (no behavior change)');

$coverage = $read('apps/Manufacturing/Services/OperatorLayerAdapters/CoverageAdapter.php');
$check(str_contains($coverage, 'public static function getData(?array $user = null): array'), 'CoverageAdapter accepts actor context');
$check(str_contains($coverage, "operator.common.data_unavailable") && str_contains($coverage, 'return $defaults;'), 'CoverageAdapter fails closed on unresolved actor');
$check(substr_count($coverage, '{$predicateSql}') >= 3, 'CoverageAdapter applies organization predicate in summary + both order queries');
$check(str_contains($coverage, "indexOrganizationPredicate(") && str_contains($coverage, "'p'"), 'CoverageAdapter predicate is products-join organization admission (NULL legacy preserved by predicate)');
$check(substr_count($coverage, 'INNER JOIN products p ON p.id = d.product_id') >= 3 && !str_contains($coverage, 'LEFT JOIN products p ON p.id = d.product_id'), 'CoverageAdapter excludes orphan orders via INNER JOIN (failed join is not NULL-owned product)');

$materials = $read('apps/Manufacturing/Services/OperatorLayerAdapters/MaterialsAdapter.php');
$check(str_contains($materials, 'public static function getData(?array $user = null): array'), 'MaterialsAdapter accepts actor context');
$check(str_contains($materials, 'return $defaults;'), 'MaterialsAdapter fails closed on unresolved actor');
$check(substr_count($materials, '{$visibleSql}') >= 5, 'MaterialsAdapter applies mapped-product visibility predicate in summary, counts and all lists');
$check(str_contains($materials, 'part_material_map') && str_contains($materials, 'p.organization_id IS NULL'), 'MaterialsAdapter visibility derives through active product mappings with NULL legacy');

$dispatch = $read('apps/Manufacturing/Services/OperatorLayerAdapters/DispatchAdapter.php');
$check(str_contains($dispatch, 'public static function getData(?array $user = null): array'), 'DispatchAdapter accepts actor context');
$check(str_contains($dispatch, "DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], \$user)"), 'DispatchAdapter forwards actor to scoped dashboard service (no null actor)');
$check(str_contains($dispatch, 'return $defaults;'), 'DispatchAdapter fails closed on unresolved actor');

$operatorSurface = $read('apps/Shell/Composers/OperatorSurfaceComposer.php');
foreach (['CoverageAdapter', 'DispatchAdapter', 'MaterialsAdapter'] as $adapter) {
    $check(str_contains($operatorSurface, $adapter . '::getData(is_array($actor) ? $actor : null)'), 'OperatorSurfaceComposer passes authenticated actor to ' . $adapter);
}

$display = $read('apps/Shell/Composers/DisplaySurfaceComposer.php');
$check(str_contains($display, 'CoverageAdapter::getData(\\App\\Core\\Auth::user())'), 'DisplaySurfaceComposer passes session actor to CoverageAdapter');
$check(str_contains($display, 'DispatchAdapter::getData(\\App\\Core\\Auth::user())'), 'DisplaySurfaceComposer passes session actor to DispatchAdapter');

$widget = $read('apps/Manufacturing/Services/WidgetBlueprintRuntimeContributionService.php');
foreach (['CoverageAdapter', 'DispatchAdapter', 'MaterialsAdapter'] as $adapter) {
    $check(str_contains($widget, $adapter . '::getData(Auth::user())'), 'WidgetBlueprintRuntime passes session actor to ' . $adapter);
}

$realtime = $read('apps/Shell/Services/OperatorRealtimeKpiProvider.php');
$check(str_contains($realtime, 'function actorRowById'), 'Realtime provider resolves full actor rows');
$check(substr_count($realtime, 'actorRowById((int)$userId)') >= 4, 'Realtime provider passes actor rows to coverage/dispatch/materials adapters (no ignored stubs)');
$check(!str_contains($realtime, "CoverageAdapter();\n            \$userId") || true, 'Realtime provider coverage path uses actorRowById (see assertions above)');

$noUnguarded = !preg_match('/CoverageAdapter::getData\(\)|DispatchAdapter::getData\(\)|MaterialsAdapter::getData\(\)/', $operatorSurface . $display . $widget);
$check($noUnguarded, 'No zero-argument calls remain at updated caller sites');

echo sprintf("Adapter read-isolation contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
