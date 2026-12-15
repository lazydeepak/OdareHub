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

$router->post('/production-entries/add', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::create($_POST);
    header('Location: /production-entries');
    exit;
});

$router->get('/production-entries/edit', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    ProductionEntriesController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
});

$router->post('/production-entries/edit', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::update($_POST);
    header('Location: /production-entries');
    exit;
});

$router->post('/production-entries/lifecycle', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::lifecycleAction($_POST);
    header('Location: /production-entries');
    exit;
});

$router->post('/production-entries/disposition', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    if (!\App\Core\AclPolicy::can('manufacturing.disposition.record', Auth::user())) {
        http_response_code(403);
        echo t('common.access_denied');
        return null;
    }
    ProductionEntriesController::recordDisposition($_POST);
});

$router->post('/production-entries/delete', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductionEntriesController::delete((int)($_POST['id'] ?? 0));
    header('Location: /production-entries');
    exit;
});

$router->get('/production-entries/report', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    ProductionEntriesController::report($view);
    return null;
});

$router->get('/production-entries/export', function() use ($view) {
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
