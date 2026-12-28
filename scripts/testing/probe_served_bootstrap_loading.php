<?php
declare(strict_types=1);

/**
 * Served-runtime loading regression check (Pass 286 corrective
 * follow-up to Pass 280).
 *
 * Exercises the ACTUAL production loading mechanisms without any
 * test-only autoloader registration:
 *  - Composer PSR-4 autoload (App\, Apps\, Platform\, Shared\),
 *  - plugins/Base/bootstrap.php explicit require_once registrations
 *    (the only loading path for Plugins\Base\Services\* classes —
 *    there is no Composer mapping for them),
 *  - explicit require_once lines in served entry files
 *    (OperatorSurfaceComposer for DispatchBundleReadService,
 *    MaterialManagementService for MaterialCoverageCalculationService).
 *
 * Disposable probes historically masked missing bootstrap
 * registrations by registering their own autoloaders or requiring
 * files directly (see Pass 280). This probe registers nothing.
 * It also asserts the removed Core classes stay absent.
 */

$root = trim((string)(getenv('SERVED_BOOTSTRAP_ROOT') ?: dirname(__DIR__, 2)));
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

// Real served entry chain (mirrors public/index.php + PluginManager):
// composer autoload, then the Base plugin bootstrap as PluginManager
// loads it, then the served Shell composer and module service files.
require_once APP_ROOT . '/vendor/autoload.php';
require_once APP_ROOT . '/plugins/Base/bootstrap.php';
require_once APP_ROOT . '/apps/Shell/Composers/OperatorSurfaceComposer.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';

$baseServices = [
    'Plugins\\Base\\Services\\SuitePermissionTemplateService',
    'Plugins\\Base\\Services\\UserDashboardAssignmentService',
    'Plugins\\Base\\Services\\UserScopeResolutionService',
    'Plugins\\Base\\Services\\UserAccessDefaultsService',
    'Plugins\\Base\\Services\\UserPathClassificationService',
    'Plugins\\Base\\Services\\UserPermissionAuditService',
    'Plugins\\Base\\Services\\UserLifecycleWriteService',
];
foreach ($baseServices as $class) {
    $check(class_exists($class), 'served bootstrap loads ' . $class);
}

$check(class_exists('Plugins\\DispatchEntries\\Services\\DispatchBundleReadService'), 'served composer require loads DispatchBundleReadService');
$check(class_exists('Plugins\\MaterialManagement\\Services\\MaterialCoverageCalculationService'), 'served module require loads MaterialCoverageCalculationService');

$appsServices = [
    'Apps\\Manufacturing\\Services\\ProductionKpiReadService',
    'Apps\\Hr\\Services\\StaffingAvailabilityReadService',
    'Apps\\Hr\\Services\\HrWorkbookDemoSeedService',
    'Apps\\SBAIO\\Services\\SbaioWorkbookDemoSeedService',
    'Apps\\Catalog\\Services\\ProductReadService',
    'Apps\\Studio\\Services\\GuiStudioService',
    'Apps\\Studio\\Services\\GuiStudioStructuredDiffService',
    'Apps\\Studio\\Services\\GuiStudioApprovalSnapshotService',
    'Apps\\Studio\\Services\\GuiStudioGeneratedApplyPlanService',
    'Apps\\Studio\\Services\\GuiStudioGeneratedFileTemplateService',
    'Apps\\Studio\\Services\\GuiStudioGeneratedApplyService',
    'Apps\\Studio\\Services\\GuiStudioGeneratedRuntimeReadService',
    'Apps\\Studio\\Services\\GuiStudioGeneratedModuleSubmissionService',
    'Apps\\Studio\\Services\\GuiStudioLibraryCompositionService',
    'Apps\\Studio\\Services\\GuiStudioSnapshotPersistenceService',
    'Apps\\Studio\\Services\\GuiStudioPackageRegistryService',
    'Apps\\Studio\\Services\\GuiStudioApplyExecutionService',
    'Apps\\Studio\\Services\\GuiStudioRollbackService',
    'Apps\\Studio\\Services\\StudioThemePreviewModelService',
    'Apps\\Studio\\Tools\\LabelDesigner\\Services\\LabelDesignerPreviewModelService',
    'Apps\\Studio\\Services\\StudioLandingContextService',
];
foreach ($appsServices as $class) {
    $check(class_exists($class), 'composer PSR-4 loads ' . $class);
}

$check(!class_exists('App\\Services\\SbaioWorkbookDemoSeedService'), 'removed Core demo-seed class stays absent');
$check(!class_exists('App\\Core\\SupplyModel'), 'removed Core SupplyModel bridge stays absent');

$check(\Plugins\Base\Services\UserAccessDefaultsService::csvTokens('a,b') === ['a', 'b'], 'extracted defaults service executes under served loader');
$check(\Plugins\Base\Services\UserPathClassificationService::normalizeModuleKey('staff') === 'sbaio_staff', 'extracted path-classification service executes under served loader');
$check(\Apps\Studio\Services\GuiStudioLibraryCompositionService::resolveLibraryKind('module') === 'modules', 'extracted library composition service executes under served loader');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
