<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for the Dispatch Leader read-only
 * slice: partial/aging/release-candidate rendering from the actor-scoped
 * DispatchLeaderDashboardService datasets, accurate recorded-evidence
 * labeling, and unavailable-action notices replacing confirmed-broken
 * fulfillment-create, preparation-bundle and legacy release forms.
 * No database is contacted; mutation handlers are untouched and runtime
 * row-level qualification remains pending consolidated authorization.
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

$view = $read('apps/Manufacturing/Views/operator/dispatch-adapter.php');
$check(str_contains($view, '$dspPartial'), 'partial queue dataset consumed');
$check(str_contains($view, '$dspAging'), 'aging dataset consumed');
$check(str_contains($view, '$dspCandidates'), 'release candidate dataset consumed');
$check(str_contains($view, "'balance_qty'"), 'outstanding quantity from authoritative service calculation');
$check(str_contains($view, 'operator.dispatch_adapter.aging_basis'), 'aging basis labeled (dispatch date or order deadline passed)');
$check(str_contains($view, 'operator.dispatch_adapter.release_note'), 'release candidates labeled recorded evidence, not authorization');
$check(str_contains($view, 'operator.dispatch_adapter.partial.empty'), 'partial empty state localized');
$check(str_contains($view, 'operator.dispatch_adapter.aging.empty'), 'aging empty state localized');
$check(str_contains($view, 'operator.dispatch_adapter.release.empty'), 'release-candidate empty state localized');
$check(str_contains($view, 'operator.qc.showing_first'), 'truncation communicated');
$check(str_contains($view, 'operator.dispatch_adapter.open_order'), 'daily-order contextual navigation present');

$fulfillment = $read('apps/Manufacturing/Views/operator/fulfillment.php');
$check(!str_contains($fulfillment, '/preparation/bundle/create'), 'broken preparation bundle form removed from fulfillment');
$check(!str_contains($fulfillment, '/dispatch/create'), 'broken dispatch-create form removed from fulfillment');
$check(str_contains($fulfillment, 'operator.preparation.contained_hint') && str_contains($fulfillment, 'operator.dispatch.contained_hint'), 'contained-workflow guidance rendered instead of unsupported controls (Passes 286/289)');
$check(str_contains($fulfillment, '$dispatchRows'), 'dispatch queue read-only context preserved');
$check(str_contains($fulfillment, '$readyRows'), 'preparation ready-table context preserved');

$releasePartial = $read('apps/Manufacturing/Views/operator/_dispatch_release_form.php');
$check(!str_contains($releasePartial, '<form'), 'legacy release form replaced (no universally-failing CSRF control)');
$check(str_contains($releasePartial, 'operator.dispatch_adapter.unavailable_action'), 'release unavailable notice rendered');

$adapter = $read('apps/Manufacturing/Services/OperatorLayerAdapters/DispatchAdapter.php');
$check(str_contains($adapter, "DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], \$user)"), 'adapter forwards actor to scoped service');
$check(str_contains($adapter, "\$defaults['partial_queue']") && str_contains($adapter, "\$defaults['aging_overdue']") && str_contains($adapter, "\$defaults['release_candidates']"), 'adapter exposes all three datasets');

$check(str_contains($view, "\$dRow['dispatchable_qty'] ?? \$dRow['qty']"), 'ready/blocked quantities use authoritative dispatchable_qty (not missing qty key)');
$check(str_contains($view, "'Awaiting Dispatch'"), 'entry quantity columns labeled awaiting dispatch (not generic Qty)');
$detailView = $read('apps/Manufacturing/Views/operator/dispatch-detail.php');
$check(str_contains($detailView, 'operator.dispatch.detail.total_admitted'), 'bundle detail shows admitted-lines total');
$composerDetail = $read('apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composerDetail, "'admitted_total_qty' => round(\$admittedTotalQty, 2)"), 'bundle total computed from admitted (filtered) lines only');
$fulfillment = $read('apps/Manufacturing/Views/operator/fulfillment.php');
$check(str_contains($fulfillment, 'operator.dispatch.table.bundle_qty'), 'fulfillment queue quantity labeled as bundle quantity');

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, "/u/dispatch/create") && str_contains($routes, "/u/dispatch/release") && str_contains($routes, "/u/preparation/bundle/create"), 'mutation handlers untouched (presentation-only containment)');

$lang = $read('apps/Shell/Resources/lang/en.php');
foreach (['operator.dispatch_adapter.partial', 'operator.dispatch_adapter.aging_basis', 'operator.dispatch_adapter.release_note', 'operator.dispatch_adapter.unavailable_action'] as $key) {
    $check(str_contains($lang, "'" . $key . "'"), 'lang en defines ' . $key);
}

$check(substr_count($view, "orders?q=<?php echo (int)\$dRow['daily_order_id']; ?>") >= 4, 'ready/blocked/partial/aging rows link exact daily orders (no product-id substitution)');
$check(substr_count($view, "(int)(\$dRow['daily_order_id'] ?? 0) > 0") >= 4, 'order links only for valid persisted daily_order_id');

echo sprintf("Dispatch leader contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
