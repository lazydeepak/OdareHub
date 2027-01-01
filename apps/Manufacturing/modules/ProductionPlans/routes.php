<?php
declare(strict_types=1);

use App\Core\AclPolicy;
use App\Core\Auth;
use App\Core\PackageManager;
use Plugins\ProductionPlans\Controllers\ProductionPlansController;
use Plugins\ProductionQueue\Controllers\QueueBoardService;
use Apps\Manufacturing\Services\ModuleReportRegistryService;

require_once __DIR__ . '/Controllers/ProductionPlansController.php';
require_once APP_ROOT . '/apps/Manufacturing/Controllers/ProductionPlansController.php';
$queueBoardService = rtrim(PackageManager::pluginSourcePath('ProductionQueue'), '/') . '/Controllers/QueueBoardService.php';
if (is_file($queueBoardService)) {
    require_once $queueBoardService;
}

$renderProductionPlansReport = function(bool $fragment = false) use ($view) {
    Auth::requireRouteAccess('/production-plans');
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_plans.next_two_weeks');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    // OH-MFG-PLAN-REPORT-01: the declared report permission is enforced
    // through the established ACL at runtime (Report Runtime Contract),
    // in addition to the existing route-access gate above.
    $declaredPermission = trim((string)($report['permission'] ?? ''));
    if ($declaredPermission !== '' && !AclPolicy::can($declaredPermission, Auth::user())) {
        http_response_code(403);
        echo t('production_plans.schedule_access_denied');
        return null;
    }
    \Apps\Manufacturing\Controllers\ProductionPlansController::scheduleReport($view, $report, $fragment);
    return null;
};
$router->get('/apps/manufacturing/production-plans/report', $renderProductionPlansReport);
$router->get('/apps/manufacturing/production-plans/report/fragment', function () use ($renderProductionPlansReport) {
    return $renderProductionPlansReport(true);
});
$router->get('/production-plans/report', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-plans/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderProductionPlansExport = function() use ($view) {
    Auth::requireRouteAccess('/production-plans');
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_plans.next_two_weeks');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    $declaredPermission = trim((string)($report['permission'] ?? ''));
    if ($declaredPermission !== '' && !AclPolicy::can($declaredPermission, Auth::user())) {
        http_response_code(403);
        echo t('production_plans.schedule_access_denied');
        return null;
    }
    \Apps\Manufacturing\Controllers\ProductionPlansController::scheduleExport();
    return null;
};
$router->get('/apps/manufacturing/production-plans/export', $renderProductionPlansExport);
$router->get('/production-plans/export', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-plans/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});
