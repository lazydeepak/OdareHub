<?php
declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\QCEntries\Controllers\QCEntriesController;

require_once __DIR__ . '/Controllers/QCEntriesController.php';

// Legacy route - redirect to canonical workboard route for backward compatibility
$router->get('/qc-entries/leader', function() use ($view) {
    header('Location: /manufacturing/qc-workboard', true, 302);
    return null;
});

$router->get('/apps/manufacturing/qc-entries', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::index($view);
    return null;
});
$router->get('/qc-entries', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$router->get('/apps/manufacturing/qc-entries/add', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::addForm($view);
    return null;
});
$router->get('/qc-entries/add', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries/add' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$startQcDraft = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::createDraft($_POST);
    return null;
};
$router->post('/apps/manufacturing/qc-entries/start-draft', $startQcDraft);
$router->post('/qc-entries/start-draft', $startQcDraft); // compatibility alias for existing forms; canonical route above

$createQcEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::create($_POST);
    header('Location: /apps/manufacturing/qc-entries');
    exit;
};
$router->post('/apps/manufacturing/qc-entries/add', $createQcEntry);
$router->post('/qc-entries/add', $createQcEntry); // compatibility alias for existing forms; canonical route above

$router->get('/qc-entries/edit', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::editForm($view, $_GET['id'] ?? null);
    return null;
});

$router->post('/qc-entries/edit', function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::update($_POST);
    header('Location: /qc-entries');
    exit;
});

$router->post('/apps/manufacturing/qc-entries/approval-action', function() {
    acl_require_any([
        'workflow.qc_entry.submit',
        'workflow.qc_entry.approve',
        'workflow.qc_entry.reject',
        'workflow.qc_entry.reopen',
        'workflow.qc_entry.finalize',
        'workflow.qc_entry.cancel',
    ], '/apps/manufacturing/qc-entries');

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::approvalAction($_POST);
    return null;
});

$router->post('/qc-entries/approval-action', function() { // compatibility alias handler (canonical above)
    acl_require_any([
        'workflow.qc_entry.submit',
        'workflow.qc_entry.approve',
        'workflow.qc_entry.reject',
        'workflow.qc_entry.reopen',
        'workflow.qc_entry.finalize',
        'workflow.qc_entry.cancel',
    ], '/qc-entries/leader');

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::approvalAction($_POST);
    return null;
});

$deleteQcEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    QCEntriesController::delete((int)($_POST['id'] ?? 0));
    header('Location: /apps/manufacturing/qc-entries');
    exit;
};
$router->post('/apps/manufacturing/qc-entries/delete', $deleteQcEntry);
$router->post('/qc-entries/delete', $deleteQcEntry); // compatibility alias for existing forms; canonical route above

$renderQcReport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::report($view);
    return null;
};
$router->get('/apps/manufacturing/qc-entries/report', $renderQcReport);
$router->get('/qc-entries/report', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcPrint = function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::printReport($view);
    return null;
};
$router->get('/apps/manufacturing/qc-entries/print', $renderQcPrint);
$router->get('/qc-entries/print', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries/print' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcPrintPdf = function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::printPdf($view);
    return null;
};
$router->get('/apps/manufacturing/qc-entries/print-pdf', $renderQcPrintPdf);
$router->get('/qc-entries/print-pdf', function () { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries/print-pdf' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderQcExport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.qcentries.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    QCEntriesController::export();
    return null;
};
$router->get('/apps/manufacturing/qc-entries/export', $renderQcExport);
$router->get('/qc-entries/export', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/qc-entries/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

// Canonical exact-record destination (alias handler preserved above).
$router->get('/apps/manufacturing/qc-entries/edit', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    QCEntriesController::editForm($view, $_GET['id'] ?? null);
    return null;
});

