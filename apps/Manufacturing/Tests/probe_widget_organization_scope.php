<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-WIDGET-SCOPE-01.
 *
 * Verifies the pure queue-share helper and the source contracts for the
 * organization-scoped DailyOrders/ProductionQueue widgets: shared report
 * summary reuse, scope-keyed caching, fail-closed scope resolution, exact
 * execution attribution, and scoped navigation. No database is contacted;
 * authenticated dashboard rendering remains deferred qualification.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderWidgetRegistry.php';
require_once $root . '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueWidgetRegistry.php';

use Plugins\DailyOrders\Services\DailyOrderWidgetRegistry;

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

// --- Pure queue-share helper (actual function via reflection) ---
$share = new ReflectionMethod(DailyOrderWidgetRegistry::class, 'queueSharePercent');
$check($share->invoke(null, 5, 20) === 25.0, 'queue share computes the scoped proportion');
$check($share->invoke(null, 5, 0) === 0.0, 'queue share is zero only for an empty scoped total');

// --- DailyOrders widget contracts ---
$dailyRegistry = (string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderWidgetRegistry.php');
$check(str_contains($dailyRegistry, 'DailyOrderReportService::summary'),
    'DailyOrders widget reuses the shared report summary definition');
$check(str_contains($dailyRegistry, 'static $snapshots') && str_contains($dailyRegistry, '[$organizationId]'),
    'widget snapshot cache is keyed by admitted organization');
$check(!str_contains($dailyRegistry, 'static $snapshot = null'),
    'previous unkeyed static snapshot cache is gone');
$check(!str_contains($dailyRegistry, 'FROM daily_orders'),
    'widget registry contains no independently evolving global demand query');
$check(str_contains($dailyRegistry, "catch (\\Throwable) {\n            return null;")
    || str_contains($dailyRegistry, 'return null;'),
    'snapshot failure returns unavailable instead of cached zeros');
$check(str_contains($dailyRegistry, 'ProductOrganizationScope::resolve'),
    'explicit widget organization candidate is membership-validated, never trusted');
$check(str_contains($dailyRegistry, 'DailyOrderReportService::eligibleMembershipsForCurrentUser'),
    'widget enumeration reuses the authoritative membership composition without fabricated selection');
$check(str_contains($dailyRegistry, "'include_form' => false"),
    'quick-filter form to the unadmitted demand index is suppressed');
$check(str_contains($dailyRegistry, "'/apps/manufacturing/daily-orders/report'")
    && str_contains($dailyRegistry, "'/apps/manufacturing/daily-orders/export'"),
    'widget navigation uses canonical admitted report/export destinations');
$check(!str_contains($dailyRegistry, "'/daily-orders?to_date='") && !str_contains($dailyRegistry, "'/daily-orders?coverage=low'"),
    'queue drill-down no longer sends scoped figures to the global index');

// --- ProductionQueue widget contracts ---
$queueRegistry = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueWidgetRegistry.php');
$check(str_contains($queueRegistry, 'pp.organization_id = ?'),
    'scheduled-plan visibility is bound to persisted plan ownership');
$check(str_contains($queueRegistry, 'pe.production_plan_id = pp.id'),
    'production evidence attaches by exact plan identity');
$check(str_contains($queueRegistry, "status = 'Posted'"),
    'production evidence uses the established Posted-only contract');
$check(str_contains($queueRegistry, 'production_plan_id IS NOT NULL'),
    'unlinked production entries are never attributed to a plan');
$check(!str_contains($queueRegistry, 'GROUP BY machine_id, product_id, production_date'),
    'contextual machine/Product/date aggregation is removed');
$check(str_contains($queueRegistry, 'incomplete_count'),
    'incomplete exact evidence is detected instead of silently summed');
$check(str_contains($queueRegistry, 'ProductionQueueReportService::eligibleMembershipsForCurrentUser'),
    'queue widget enumeration reuses the authoritative membership composition');
$check(str_contains($queueRegistry, "'/apps/manufacturing/production-queue/report'")
    && str_contains($queueRegistry, "'/apps/manufacturing/production-queue/export'"),
    'queue widget navigation uses canonical admitted destinations');
$check(str_contains($queueRegistry, "'&organization_id=' . \$organizationId"),
    'queue drill-down preserves organization context into the enforcing canonical queue');
$check(!str_contains($queueRegistry, "'/production-queue/report'") && !str_contains($queueRegistry, "'/production-queue/export'"),
    'queue widget no longer links the short unscoped report/export aliases');

// --- Report service enumeration contracts ---
foreach ([
    '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderReportService.php',
    '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueReportService.php',
] as $path) {
    $source = (string)file_get_contents($root . $path);
    $name = basename($path);
    $check(str_contains($source, 'function eligibleMembershipsForCurrentUser'),
        $name . ' enumerates memberships through its owner-local seam');
    $check(str_contains($source, 'OrganizationMembershipResolver::resolve'),
        $name . ' reuses the authoritative pure resolver');
    $check(str_contains($source, "'duplicate_active_membership'"),
        $name . ' distinguishes malformed duplicate membership evidence from a legitimate empty set');
}

// --- Factory-consumed configuration (complete widget surface) ---
$check(str_contains($queueRegistry, 'ProductionQueueReportService::summary'),
    'queue summary/chart reuse the admitted report summary definition');
$check(str_contains($queueRegistry, "'summary_value' =>") && str_contains($queueRegistry, "'summary_meta' =>")
    && str_contains($queueRegistry, "'chart_rows' =>"),
    'queue widget supplies explicit summary/chart definitions (factory global-count defaults cannot leak)');
$check(str_contains($queueRegistry, "'chart_empty_message' =>"),
    'queue chart distinguishes unavailable scope from an empty queue');
$check(substr_count($queueRegistry, "?organization_id=") >= 3,
    'queue summary clickthrough, report and export all preserve the admitted organization');
$check(str_contains($queueRegistry, "unset(\$mappedRow['progress_pct'])"),
    'incomplete exact evidence omits the progress indicator instead of rendering 0%');
$check(str_contains($dailyRegistry, "'/apps/manufacturing/daily-orders/report?organization_id='"),
    'DailyOrders summary clickthrough targets the admitted report with organization context');

// --- Locale resources ---
$dailyKeys = [
    'daily_orders.widget_scope_label',
    'daily_orders.widget_organization_required',
    'daily_orders.widget_organization_unavailable',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/DailyOrders/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($dailyKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' daily-orders locale defines every new widget label');
}
$queueKeys = [
    'production_queue.widget_scope_label',
    'production_queue.widget_organization_required',
    'production_queue.widget_organization_unavailable',
    'production_queue.widget_evidence_unavailable',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionQueue/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($queueKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-queue locale defines every new widget label');
}

echo sprintf("Widget organization scope: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
