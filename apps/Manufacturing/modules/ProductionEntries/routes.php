<?php
declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\ProductionEntries\Controllers\ProductionEntriesController;

require_once __DIR__ . '/Controllers/ProductionEntriesController.php';

$router->get('/apps/manufacturing/production-entries', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    ProductionEntriesController::index($view);
    return null;
});
$router->get('/production-entries', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-entries' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$router->get('/apps/manufacturing/production-entries/add', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    ProductionEntriesController::addForm($view);
    return null;
});
$router->get('/production-entries/add', function() {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-entries/add' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$createProductionEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::create($_POST);
    header('Location: /apps/manufacturing/production-entries');
    exit;
};
$router->post('/apps/manufacturing/production-entries/add', $createProductionEntry);
$router->post('/production-entries/add', $createProductionEntry); // compatibility alias for existing forms; canonical route above

$renderProductionEntryEdit = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    ProductionEntriesController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
};
$router->get('/apps/manufacturing/production-entries/edit', $renderProductionEntryEdit);
$router->get('/production-entries/edit', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-entries/edit' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$updateProductionEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::update($_POST);
    header('Location: /apps/manufacturing/production-entries');
    exit;
};
$router->post('/apps/manufacturing/production-entries/edit', $updateProductionEntry);
$router->post('/production-entries/edit', $updateProductionEntry); // compatibility alias for existing forms; canonical route above

$productionEntryLifecycle = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::lifecycleAction($_POST);
    header('Location: /apps/manufacturing/production-entries');
    exit;
};
$router->post('/apps/manufacturing/production-entries/lifecycle', $productionEntryLifecycle);
$router->post('/production-entries/lifecycle', $productionEntryLifecycle); // compatibility alias for existing forms; canonical route above

$productionEntryDisposition = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    if (!\App\Core\AclPolicy::can('manufacturing.disposition.record', Auth::user())) {
        http_response_code(403);
        echo t('common.access_denied');
        return null;
    }
    ProductionEntriesController::recordDisposition($_POST);
};
$router->post('/apps/manufacturing/production-entries/disposition', $productionEntryDisposition);
$router->post('/production-entries/disposition', $productionEntryDisposition); // compatibility alias for existing forms; canonical route above

$deleteProductionEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::delete((int)($_POST['id'] ?? 0));
    header('Location: /apps/manufacturing/production-entries');
    exit;
};
$router->post('/apps/manufacturing/production-entries/delete', $deleteProductionEntry);
$router->post('/production-entries/delete', $deleteProductionEntry); // compatibility alias for existing forms; canonical route above

$renderProductionEntryReport = function(bool $fragment = false) use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    ProductionEntriesController::report($view, $fragment);
    return null;
};
$router->get('/apps/manufacturing/production-entries/report', $renderProductionEntryReport);
$router->get('/apps/manufacturing/production-entries/report/fragment', function () use ($renderProductionEntryReport) {
    return $renderProductionEntryReport(true);
});
$router->get('/production-entries/report', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-entries/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderProductionEntryExport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    ProductionEntriesController::export();
    return null;
};
$router->get('/apps/manufacturing/production-entries/export', $renderProductionEntryExport);
$router->get('/production-entries/export', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/production-entries/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

// OH-MFG-SHIFT-REPORT-01: date-and-shift production report. Canonical
// routes are primary; the short paths are redirect aliases only. Each
// handler independently establishes app access and the active report
// contribution before delegating to the controller.
$router->get('/apps/manufacturing/production-entries/shift-report', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    ProductionEntriesController::shiftReport($view);
    return null;
});

$router->get('/apps/manufacturing/production-entries/shift-export', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    ProductionEntriesController::shiftExport();
    return null;
});

$router->get('/apps/manufacturing/production-entries/shift-print', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    ProductionEntriesController::shiftPrint($view);
    return null;
});

foreach (['shift-report', 'shift-export', 'shift-print'] as $shiftAlias) {
    $router->get('/production-entries/' . $shiftAlias, function() use ($shiftAlias) {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $target = '/apps/manufacturing/production-entries/' . $shiftAlias . ($query !== '' ? ('?' . $query) : '');
        header('Location: ' . $target, true, 302);
        exit;
    });
}
