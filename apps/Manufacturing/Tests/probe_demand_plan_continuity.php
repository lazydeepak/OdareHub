<?php
declare(strict_types=1);

/**
 * Behavioral probe for OH-IPM-DEMAND-PLAN-CONTINUITY-01.
 *
 * Verifies the contextual plan creation from DailyOrder:
 * - Source order identity carried into creation surface
 * - Stale session data cleared on context switch
 * - Product preselected from source order
 * - Source reference semantics preserved
 * - Existing non-contextual creation unaffected
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) { $passed++; echo "PASS: {$label}\n"; return; }
    $failed++;
    echo "FAIL: {$label}\n";
};

$controllerSrc = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$viewSrc = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Views/add.php');
$dailyOrdersView = (string)file_get_contents($root . '/apps/Manufacturing/Views/daily_orders/index.php');

// --- 1. DailyOrders view has contextual Create Plan link ---
$check(str_contains($dailyOrdersView, 'production-plans/add?product_id='),
    'DailyOrders view links to plan creation with product_id');
$check(str_contains($dailyOrdersView, 'reference_doctype=DailyOrder'),
    'DailyOrders view passes reference_doctype=DailyOrder');
$check(str_contains($dailyOrdersView, 'reference_name='),
    'DailyOrders view passes reference_name (order ID)');

// --- 2. addForm resolves source order server-side ---
$check(str_contains($controllerSrc, "sourceRefDoctype === 'DailyOrder'"),
    'addForm resolves DailyOrder source context');
$check(str_contains($controllerSrc, "DB::fetchOne(\n                'SELECT d.id, d.product_id, d.qty, d.order_date, d.customer_name, d.status"),
    'addForm queries daily_orders for source validation');
$check(str_contains($controllerSrc, "'source_order' => \$sourceOrder"),
    'addForm passes source_order to view');
$check(str_contains($controllerSrc, "'source_order_mismatch' => \$sourceOrderMismatch"),
    'addForm passes source_order_mismatch to view');

// --- 3. Stale session cleared on context switch ---
$check(str_contains($controllerSrc, "if (\$sessionRefName !== '' && \$sessionRefName !== \$sourceRefName)"),
    'stale session cleared when reference context changes');

// --- 4. Product preselected from source order ---
$check(str_contains($controllerSrc, "\$old['product_id'] = (int)(\$sourceOrder['product_id'] ?? 0)"),
    'product preselected from source order');

// --- 5. Source reference semantics preserved ---
$check(str_contains($controllerSrc, "\$old['reference_doctype'] = \$sourceRefDoctype"),
    'reference_doctype preserved from source');
$check(str_contains($controllerSrc, "\$old['reference_name'] = \$sourceRefName"),
    'reference_name preserved from source');

// --- 6. Source order display in view ---
$check(str_contains($viewSrc, 'source_order'),
    'add view uses source_order variable');
$check(str_contains($viewSrc, 'source_order_title'),
    'add view displays source order title');
$check(str_contains($viewSrc, 'source_order_planning_note'),
    'add view displays planning note (source ≠ planning)');

// --- 7. Source mismatch handling ---
$check(str_contains($viewSrc, 'source_order_mismatch'),
    'add view handles source order mismatch');
$check(str_contains($viewSrc, 'source_order_unavailable'),
    'add view shows unavailable message on mismatch');

// --- 8. Existing non-contextual creation preserved ---
$check(str_contains($controllerSrc, "if ((int)(\$old['product_id'] ?? 0) <= 0 && (int)(\$_GET['product_id'] ?? 0) > 0)"),
    'non-contextual product_id still preselected from query param');
$check(str_contains($controllerSrc, "if ((string)(\$old['planned_qty'] ?? '') === '' && trim((string)(\$_GET['planned_qty'] ?? '')) !== '')"),
    'non-contextual planned_qty still preselected from query param');

// --- 9. No automatic machine selection ---
$addFormStart = strpos($controllerSrc, 'public static function addForm');
$addFormEnd = strpos($controllerSrc, 'public static function create', $addFormStart);
$addFormSegment = $addFormStart !== false && $addFormEnd !== false ? substr($controllerSrc, $addFormStart, $addFormEnd - $addFormStart) : '';
$check(!str_contains($addFormSegment, 'resolveDraftMachineId'),
    'addForm does not auto-resolve machine (per exclusion)');

// --- 10. Locale keys ---
$labels = require $root . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/en.php';
$labels = is_array($labels) ? $labels : [];
$keys = [
    'module.production_plans.source_order_title',
    'module.production_plans.source_order_note',
    'module.production_plans.source_order_id',
    'module.production_plans.source_order_unavailable',
    'module.production_plans.source_order_planning_note',
];
foreach ($keys as $key) {
    $check(isset($labels[$key]) && trim((string)$labels[$key]) !== '', "locale key '{$key}' defined");
}

// --- 11. No new routes ---
$routesSrc = (string)file_get_contents($root . '/apps/Manufacturing/Routes/production_plans.php');
$check(!str_contains($routesSrc, 'source_order') && !str_contains($routesSrc, 'daily_order'),
    'no new routes for demand-plan continuity');

echo sprintf("Demand-plan continuity probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
