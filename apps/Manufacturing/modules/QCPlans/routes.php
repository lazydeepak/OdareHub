<?php

declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\QCPlans\Controllers\QCPlansController;

require_once __DIR__ . '/Controllers/QCPlansController.php';

$renderQcPlansIndex = function () use ($view) {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();
    QCPlansController::index($view);
    return null;
};
$router->get('/apps/manufacturing/qc-plans', $renderQcPlansIndex);
$router->get('/qc-plans', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcPlanAdd = function () use ($view) {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();
    QCPlansController::addForm($view);
    return null;
};
$router->get('/apps/manufacturing/qc-plans/add', $renderQcPlanAdd);
$router->get('/qc-plans/add', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans/add' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$createQcPlan = function () {
    Auth::requireRouteAccess('/qc-plans', 'POST');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCPlansController::create($_POST);
    header('Location: /apps/manufacturing/qc-plans');
    exit;
};
$router->post('/apps/manufacturing/qc-plans/add', $createQcPlan);
$router->post('/qc-plans/add', $createQcPlan); // compatibility alias for existing forms; canonical route above

$renderQcPlanEdit = function () use ($view) {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();
    QCPlansController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
};
$router->get('/apps/manufacturing/qc-plans/edit', $renderQcPlanEdit);
$router->get('/qc-plans/edit', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans/edit' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$updateQcPlan = function () {
    Auth::requireRouteAccess('/qc-plans', 'POST');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCPlansController::update($_POST);
    header('Location: /apps/manufacturing/qc-plans');
    exit;
};
$router->post('/apps/manufacturing/qc-plans/edit', $updateQcPlan);
$router->post('/qc-plans/edit', $updateQcPlan); // compatibility alias for existing forms; canonical route above

$deleteQcPlan = function () {
    Auth::requireRouteAccess('/qc-plans', 'POST');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCPlansController::delete((int)($_POST['id'] ?? 0));
    header('Location: /apps/manufacturing/qc-plans');
    exit;
};
$router->post('/apps/manufacturing/qc-plans/delete', $deleteQcPlan);
$router->post('/qc-plans/delete', $deleteQcPlan); // compatibility alias for existing forms; canonical route above

$renderQcPlanPrintPdf = function () {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();
    QCPlansController::printRangePdf($_GET);
    return null;
};
$router->get('/apps/manufacturing/qc-plans/print-pdf', $renderQcPlanPrintPdf);
$router->get('/qc-plans/print-pdf', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans/print-pdf' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcPlanReport = function (bool $fragment = false) use ($view) {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();

    $report = ModuleReportRegistryService::findActiveReport('manufacturing.qc_plans.range');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }

    $view->render('QCPlans::report.php', ['report' => $report, 'fragment' => $fragment]);
    return null;
};
$router->get('/apps/manufacturing/qc-plans/report', $renderQcPlanReport);
$router->get('/apps/manufacturing/qc-plans/report/fragment', function () use ($renderQcPlanReport) {
    return $renderQcPlanReport(true);
});
$router->get('/qc-plans/report', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcPlanExport = function () use ($view) {
    Auth::requireRouteAccess('/qc-plans');
    Auth::bootSession();

    $report = ModuleReportRegistryService::findActiveReport('manufacturing.qc_plans.range');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }

    $view->render('QCPlans::export.php', ['report' => $report]);
    return null;
};
$router->get('/apps/manufacturing/qc-plans/export', $renderQcPlanExport);
$router->get('/qc-plans/export', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-plans/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});
