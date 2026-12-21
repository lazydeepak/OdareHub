<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-STUDIO-REPORT-CONSUMER-ACCESS-01.
 *
 * Asserts the saved-report consumer entry point (run/print/CSV) requires only
 * an authenticated session while the Runtime re-evaluates per-report
 * permission, membership, module activation and field restrictions. Authoring
 * routes keep the platform-admin guard. Effective ACL evaluation uses the real
 * AclPolicy composition with seeded statics (no autoloader, no database).
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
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

require_once $root . '/apps/Studio/Services/ReportRuntimeService.php';

use Apps\Studio\Services\ReportRuntimeService;

$check(ReportRuntimeService::appAccessKey('app.manufacturing.access') === 'manufacturing'
    && ReportRuntimeService::appAccessKey('workflow.production_plan.approve') === null,
    'app-access pseudo-permissions are distinguished from ACL keys');
$check(ReportRuntimeService::appAccessDecision('app.manufacturing.access', false, false, ['manufacturing']) === true,
    'a Manufacturing app user satisfies the Production Entries report permission');
$check(ReportRuntimeService::appAccessDecision('app.manufacturing.access', false, false, []) === false,
    'a user without the app assignment is denied');
$check(ReportRuntimeService::appAccessDecision('app.manufacturing.access', true, false, []) === true,
    'platform admin admits under the established app-access contract');
$check(ReportRuntimeService::appAccessDecision('app.manufacturing.access', false, true, ['manufacturing']) === false,
    'tv_display is denied regardless of app assignment');

// --- Guard separation ---
$controller = (string)file_get_contents($root . '/apps/Studio/Controllers/StudioController.php');
$runStart = strpos($controller, 'public static function reportDesignerRun');
$exportStart = strpos($controller, 'public static function reportDesignerExportCsv');
$designerStart = strpos($controller, 'public static function reportDesignerPreview');
$saveStart = strpos($controller, 'public static function reportDesignerSaveDefinition');
$run = substr($controller, (int)$runStart, (int)$exportStart - (int)$runStart);
$export = substr($controller, (int)$exportStart, (int)strpos($controller, 'private static function reportDesignerOverrides', (int)$exportStart) - (int)$exportStart);
$preview = substr($controller, (int)$designerStart, (int)$saveStart - (int)$designerStart);
$save = substr($controller, (int)$saveStart, (int)strpos($controller, 'public static function reportDesignerRun', (int)$saveStart) - (int)$saveStart);

$check(str_contains($run, 'guardReportConsumer') && !str_contains($run, 'guardPlatformAdmin'),
    'the saved-report run page is a business-user consumer entry point');
$check(str_contains($export, 'guardReportConsumer') && !str_contains($export, 'guardPlatformAdmin'),
    'the CSV export is a business-user consumer entry point');
$check(str_contains($preview, 'guardPlatformAdmin') && str_contains($save, 'guardPlatformAdmin'),
    'report authoring and saving remain platform-admin only');
$check(str_contains($export, 'Auth::requireCsrf('),
    'direct export requests require CSRF');

$guardStart = strpos($controller, 'private static function guardReportConsumer');
$guardEnd = strpos($controller, 'private static function guardPlatformAdmin', (int)$guardStart);
$guard = substr($controller, (int)$guardStart, (int)$guardEnd - (int)$guardStart);
$check(str_contains($guard, 'Auth::isLoggedIn()') && str_contains($guard, "header('Location: /login'"),
    'the consumer guard requires an authenticated session');
$check(!str_contains($guard, 'platform_admin') && !str_contains($guard, 'authority_role'),
    'the consumer guard does not require Studio or platform-admin authority');

// --- Runtime remains the authorization boundary ---
$runtime = (string)file_get_contents($root . '/apps/Studio/Services/ReportRuntimeService.php');
$check(str_contains($runtime, 'self::permissionGranted($permission, $actor)')
    && str_contains($runtime, 'AclPolicy::can($permission, $user)')
    && str_contains($runtime, 'You are not authorized to view this report'),
    'per-report permission is re-evaluated at execution');
$check(str_contains($runtime, 'ProductOrganizationScope::resolve(')
    && str_contains($runtime, 'You are not a member of this organization'),
    'organization membership is re-evaluated at execution');

// --- Viewing does not grant editing; export is POST-only ---
$routes = (string)file_get_contents($root . '/apps/Studio/routes.php');
$check(!str_contains($routes, "\$router->get('/apps/studio/reports/export'")
    && str_contains($routes, "\$router->post('/apps/studio/reports/export'"),
    'export is not reachable as a GET');
$runView = (string)file_get_contents($root . '/apps/Studio/Views/report-run.php');
$check(!str_contains($runView, 'report-designer/save') && !str_contains($runView, 'Design'),
    'the consumer view exposes no authoring or save controls');

// --- Report library ---
$check(str_contains($routes, "\$router->get('/apps/studio/reports'")
    && str_contains($routes, 'StudioController::reportLibrary($view)'),
    'the report library is registered on the consumer route family');
$check(str_contains($controller, "'definitions' => ReportRuntimeService::library(Auth::user())"),
    'the run page lists only authorized definitions');
$libraryView = (string)file_get_contents($root . '/apps/Studio/Views/report-library.php');
$check(str_contains($libraryView, '/apps/studio/reports/run?')
    && str_contains($libraryView, 'print=1')
    && str_contains($libraryView, '/apps/studio/reports/export')
    && str_contains($libraryView, 'name="csrf"'),
    'library rows offer view, print and CSRF-protected CSV actions');
$check(!str_contains($libraryView, 'report-designer/save'),
    'the library exposes no authoring action');

echo sprintf("Report consumer access: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
