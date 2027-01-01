<?php
declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\ProductionQueue\Controllers\ProductionQueueController;

require_once __DIR__ . '/Controllers/ProductionQueueController.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ModuleReportRegistryService.php';

$renderProductionQueueReport = function(bool $fragment = false) use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_queue.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    ProductionQueueController::report($view, $fragment);
    return null;
};
$router->get('/apps/manufacturing/production-queue/report', $renderProductionQueueReport);
$router->get('/apps/manufacturing/production-queue/report/fragment', function () use ($renderProductionQueueReport) {
    return $renderProductionQueueReport(true);
});
$router->get('/production-queue/report', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-queue/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderProductionQueueExport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_queue.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    ProductionQueueController::export();
    return null;
};
$router->get('/apps/manufacturing/production-queue/export', $renderProductionQueueExport);
$router->get('/production-queue/export', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-queue/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});
