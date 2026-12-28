<?php

declare(strict_types=1);

/**
 * Database-free source-contract probe for the Production Preparation
 * read-only workspace: actor-scoped general-window bundle/product queries
 * in the fulfillment composer, ready-work rows supplied through the
 * existing actor-scoped dispatch service, and the creation form staying
 * unavailable. No database is contacted; runtime row-level qualification
 * remains pending consolidated Owner authorization.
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

$composer = $read('apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'eligibleMembershipsForUserId'), 'fulfillment general window resolves actor memberships');
$check(str_contains($composer, 'indexOrganizationPredicate'), 'established organization predicate reused');
$check(substr_count($composer, 'bundleAdmissionSql') >= 4, 'bundle admission predicate applied to bundles, destinations and defaults');
$check(str_contains($composer, 'if ($admissionPredicate !== null)'), 'unresolved actor fails closed (no general-window queries)');
$check(str_contains($composer, 'DispatchLeaderDashboardService::build'), 'preparation ready rows come from existing actor-scoped dispatch service');

$prepComposer = $read('apps/Shell/Composers/OperatorPreparationFocusComposer.php');
$check(str_contains($prepComposer, '$dispatchProjection'), 'preparation composer has injectable dispatch projection seam');
$check(str_contains($prepComposer, "'ready_rows' => \$readyRows"), 'payload carries ready_rows for the view');
$check(str_contains($prepComposer, "'ready_qty' => (float)"), 'ready quantities use service dispatchable_qty semantics');
$check(!str_contains($prepComposer, 'INSERT INTO') && !str_contains($prepComposer, 'UPDATE mfg_dispatch'), 'preparation composer introduces no writes');

$fulfillment = $read('apps/Manufacturing/Views/operator/fulfillment.php');
$check(!str_contains($fulfillment, '/preparation/bundle/create'), 'creation form remains unavailable (security finding preserved)');
$check(str_contains($fulfillment, '$readyRows'), 'ready-work table consumes scoped ready rows');
$check(str_contains($fulfillment, 'operator.preparation.ready_table.empty'), 'ready table empty state retained');

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, "/u/preparation/bundle/create"), 'preparation handler untouched by this slice (Owner decision pending)');

$bundleReadService = $read('apps/Manufacturing/modules/DispatchEntries/Services/DispatchBundleReadService.php');
$check(str_contains($bundleReadService, 'AS pallet_code'), 'general-window bundle query selects persisted pallet_code additively (owning read service, Pass 256)');
$check(str_contains($fulfillment, "\$row['bundle_status'] ?? \$row['status']"), 'dispatch-tab status reads bundle_status (real field)');
$check(str_contains($fulfillment, "'bundle_code' => (string)(\$row['load_reference']"), 'bundle mapping uses existing load reference (no fabricated bundle ids)');
$check(str_contains($fulfillment, "'total_qty' => \$row['dispatchable_qty']"), 'bundle total uses authoritative bundle line sum');

$check(str_contains($fulfillment, "'bundle_id' => (int)(\$row['bundle_id'] ?? 0)"), 'bundle mapping carries persisted bundle_id');
$check(str_contains($fulfillment, '/dispatch/detail?bundle_id=<?php echo (int)$row['), 'prepare-tab rows link to existing admission-checked bundle detail');
$check(str_contains($fulfillment, "(int)(\$row['bundle_id'] ?? 0) > 0"), 'detail link only for valid persisted bundle identity (no fabricated links)');

$routesAll = $read('apps/Shell/routes.php');
$prepStart = strpos($routesAll, "/u/preparation/bundle/create");
$prepEnd = $prepStart !== false ? strpos($routesAll, "/u/dispatch/create", $prepStart) : false;
$prepHandler = ($prepStart !== false && $prepEnd !== false) ? substr($routesAll, $prepStart, $prepEnd - $prepStart) : '';
$check($prepHandler !== '' && str_contains($prepHandler, 'operator.preparation.error.contained'), 'preparation handler is fail-closed contained (D1)');
$check($prepHandler !== '' && !str_contains($prepHandler, 'INSERT INTO') && !str_contains($prepHandler, 'UPDATE dispatch_entries') && !str_contains($prepHandler, 'mfg_dispatch_bundle'), 'contained handler performs zero writes');
$check(str_contains($prepHandler, 'requireCsrf'), 'containment preserves CSRF contract');

echo sprintf("Preparation workspace contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
