<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01.
 *
 * Exercises the executable boundary that can run without a database:
 * early denial before any lookup, CSV formula neutralization, the IPM
 * provider's non-engineering field catalog and organization-required
 * failure. Source assertions pin re-authorization on every execution,
 * field/sort allowlists, the bounded row cap and the shared authorization
 * path for preview and export. Authorized row production, cross-organization
 * isolation and changed permissions need the live database and are qualified
 * as unverified.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Studio/Services/ReportRuntimeService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReportDesignerProvider.php';

use Apps\Studio\Services\ReportRuntimeService;
use Plugins\ProductionPlans\Services\ProductionPlanReportDesignerProvider;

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

// --- Early denial before any source lookup ---
$empty = ReportRuntimeService::execute([], ['id' => 1]);
$check(($empty['ok'] ?? true) === false && ($empty['errors'][0] ?? '') === 'A report source is required.',
    'empty definition is denied before lookup');
$noUser = ReportRuntimeService::execute(['selected_sources' => ['some.report']], null);
$check(($noUser['ok'] ?? true) === false && ($noUser['errors'][0] ?? '') === 'An authenticated report user is required.',
    'missing user is denied before source lookup');

// --- CSV safety (actual function) ---
$check(ReportRuntimeService::csvSafeText('=SUM(A1)') === "'=SUM(A1)", 'formula text is neutralized');
$check(ReportRuntimeService::csvSafeText('-2+3') === "'-2+3", 'signed formula text is neutralized');
$check(ReportRuntimeService::csvSafeText('Normal part') === 'Normal part', 'ordinary text is unchanged');
$check(ReportRuntimeService::csvSafeText('  @cmd') === "'  @cmd", 'space-prefixed trigger is neutralized');

// --- IPM pilot provider (actual function) ---
$fields = ProductionPlanReportDesignerProvider::fields();
$check(isset($fields['plan_id'], $fields['plan_date'], $fields['machine_no'], $fields['parts_number'], $fields['planned_qty'], $fields['status']),
    'IPM provider exposes the schedule report fields');
$check(!isset($fields['organization_id']) && !isset($fields['machine_id']) && !isset($fields['product_id']) && !isset($fields['added_by']),
    'IPM provider excludes engineering and identity fields');
$noOrg = ProductionPlanReportDesignerProvider::provide(['organization_id' => 0]);
$check(($noOrg['ok'] ?? true) === false && $noOrg['rows'] === [],
    'IPM provider fails closed without an organization');
$noFilters = ProductionPlanReportDesignerProvider::provide(['organization_id' => 0, 'filters' => ['machine_id' => 3]]);
$check(($noFilters['ok'] ?? true) === false, 'IPM provider rejects invalid context without querying');

// --- Approved catalog is module-report based ---
$catalogSource = (string)file_get_contents($root . '/apps/Studio/Tools/ReportDesigner/Services/ReportDesignerApprovedReportCatalogService.php');
$check(str_contains($catalogSource, "report_designer_provider")
    && str_contains($catalogSource, 'fields()'),
    'catalog builds sources from approved module report declarations and provider fields');
$check(!str_contains($catalogSource, 'App\\Core\\DB'),
    'approved report catalog performs no database access');
$manifest = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/plugin.json');
$check(str_contains($manifest, 'report_designer_provider')
    && str_contains($manifest, 'ProductionPlanReportDesignerProvider'),
    'IPM report declares its module-owned designer provider');

// --- Execution contract ---
$execution = (string)file_get_contents($root . '/apps/Studio/Services/ReportRuntimeService.php');
$check(str_contains($execution, "AclPolicy::can(\$permission, \$user)"),
    'execution enforces the report permission for the current user');
$check(str_contains($execution, 'ProductOrganizationScope::resolve(')
    && str_contains($execution, 'OrganizationMembershipContext'),
    'execution enforces organization membership');
$check(str_contains($execution, 'array_diff($selected, array_keys($fields))'),
    'requested fields are restricted to the provider allowlist');
$check(str_contains($execution, 'if (!isset($fields[$sort]))'),
    'sorting is restricted to the provider allowlist');
$check(str_contains($execution, 'array_slice($rows, 0, self::MAX_ROWS)'),
    'result rows are bounded');
$check(str_contains($execution, 'Saved definitions never grant access'),
    'saved definitions are re-authorized on every execution');
$check(str_contains($execution, "FROM installed_plugins WHERE name=?") ,
    'module activation is enforced at execution time');

// --- Preview and export share the authorized path ---
$controller = (string)file_get_contents($root . '/apps/Studio/Controllers/StudioController.php');
$runStart = strpos($controller, 'public static function reportDesignerRun');
$exportStart = strpos($controller, 'public static function reportDesignerExportCsv');
$run = substr($controller, (int)$runStart, (int)$exportStart - (int)$runStart);
$exportEnd = strpos($controller, 'private static function reportDesignerOverrides', (int)$exportStart);
$export = substr($controller, (int)$exportStart, (int)$exportEnd - (int)$exportStart);
$check(str_contains($run, 'ReportRuntimeService::execute(')
    && str_contains($export, 'ReportRuntimeService::execute('),
    'preview and export both call the same authorized execution service');
$check(str_contains($run, 'guardPlatformAdmin') && str_contains($export, 'guardPlatformAdmin'),
    'both routes keep the Studio admin guard');
$check(str_contains($export, 'Auth::requireCsrf('),
    'CSV export requires CSRF');
$routes = (string)file_get_contents($root . '/apps/Studio/routes.php');
$check(str_contains($routes, "/apps/studio/reports/run")
    && str_contains($routes, "post('/apps/studio/reports/export'"),
    'run and export routes are registered behind the tool policy');
$runView = (string)file_get_contents($root . '/apps/Studio/Views/report-run.php');
$check(str_contains($runView, 'window.print()')
    && str_contains($runView, '/apps/studio/reports/export')
    && str_contains($runView, 'name="csrf"'),
    'run view offers print and CSRF-protected CSV export');

echo sprintf("Report designer execution: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
