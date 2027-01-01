<?php

declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\Machines\Controllers\MachinesController;

require_once __DIR__ . '/Controllers/MachinesController.php';

// Legacy route - redirect to canonical workboard route for backward compatibility
$router->get('/machines/leader', function () use ($view) {
    header('Location: /manufacturing/production-workboard', true, 302);
    return null;
});

$router->get('/machines', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MachinesController::index($view);
    return null;
});

$router->get('/machines/add', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MachinesController::addForm($view);
    return null;
});

$router->get('/machines/detail', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MachinesController::detail($view, (int)($_GET['id'] ?? 0));
    return null;
});

$router->post('/machines/add', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MachinesController::create($_POST);
    header('Location: /machines');
    exit;
});

$router->get('/machines/edit', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MachinesController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
});

$router->post('/machines/edit', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MachinesController::update($_POST);
    header('Location: /machines');
    exit;
});

$router->post('/machines/delete', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MachinesController::delete((int)($_POST['id'] ?? 0));
    header('Location: /machines');
    exit;
});

$router->post('/machines/operational-state/open', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    if (!\App\Core\AclPolicy::can('manufacturing.machine.manage', Auth::user())) {
        http_response_code(403);
        echo t('common.access_denied');
        return null;
    }
    MachinesController::openIntervention($_POST);
    header('Location: /machines/detail?id=' . (int)($_POST['machine_id'] ?? 0));
    exit;
});

$router->post('/machines/operational-state/close', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    if (!\App\Core\AclPolicy::can('manufacturing.machine.manage', Auth::user())) {
        http_response_code(403);
        echo t('common.access_denied');
        return null;
    }
    MachinesController::closeIntervention($_POST);
    header('Location: /machines/detail?id=' . (int)($_POST['machine_id'] ?? 0));
    exit;
});

$renderMachinesReport = function (bool $fragment = false) use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.machines.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    $view->render('Machines::report.php', ['report' => $report, 'fragment' => $fragment]);
    return null;
};
$router->get('/apps/manufacturing/machines/report', $renderMachinesReport);
$router->get('/apps/manufacturing/machines/report/fragment', function () use ($renderMachinesReport) {
    return $renderMachinesReport(true);
});
$router->get('/machines/report', function () {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/machines/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderMachinesExport = function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.machines.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    $view->render('Machines::export.php', ['report' => $report]);
    return null;
};
$router->get('/apps/manufacturing/machines/export', $renderMachinesExport);
$router->get('/machines/export', function () {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/machines/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});
