<?php
declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\DispatchEntries\Controllers\DispatchEntriesController;

require_once __DIR__ . '/Controllers/DispatchEntriesController.php';

// Legacy route - redirect to canonical dispatch ops route for backward compatibility
$router->get('/dispatch-entries/leader', function() use ($view) {
    header('Location: /manufacturing/dispatch-ops', true, 302);
    return null;
});

$router->get('/dispatch-entries', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::index($view);
    return null;
});

$router->get('/apps/manufacturing/dispatch-entries', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::index($view);
    return null;
});

$renderDispatchAdd = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::addForm($view);
    return null;
};
$router->get('/apps/manufacturing/dispatch-entries/add', $renderDispatchAdd);
$router->get('/dispatch-entries/add', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/dispatch-entries/add' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$startDispatchDraft = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::createDraft($_POST);
    return null;
};
$router->post('/apps/manufacturing/dispatch-entries/start-draft', $startDispatchDraft);
$router->post('/dispatch-entries/start-draft', $startDispatchDraft); // compatibility alias for existing forms; canonical route above

$createDispatchEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::create($_POST);
    header('Location: /apps/manufacturing/dispatch-entries');
    exit;
};
$router->post('/apps/manufacturing/dispatch-entries/add', $createDispatchEntry);
$router->post('/dispatch-entries/add', $createDispatchEntry); // compatibility alias for existing forms; canonical route above

$router->get('/dispatch-entries/edit', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
});

$router->get('/apps/manufacturing/dispatch-entries/edit', function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
});

$updateDispatchEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::update($_POST);
    header('Location: /apps/manufacturing/dispatch-entries');
    exit;
};
$router->post('/apps/manufacturing/dispatch-entries/edit', $updateDispatchEntry);
$router->post('/dispatch-entries/edit', $updateDispatchEntry); // compatibility alias for existing forms; canonical route above

$deleteDispatchEntry = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::delete((int)($_POST['id'] ?? 0));
    header('Location: /apps/manufacturing/dispatch-entries');
    exit;
};
$router->post('/apps/manufacturing/dispatch-entries/delete', $deleteDispatchEntry);
$router->post('/dispatch-entries/delete', $deleteDispatchEntry); // compatibility alias for existing forms; canonical route above

$quickStatusDispatchEntry = function() {
    acl_require('dispatch_entries.quick_status', '/dispatch-entries/leader');
    $user = Auth::user();

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::quickStatusUpdate(
        (int)($_POST['id'] ?? 0),
        trim((string)($_POST['status'] ?? '')),
        trim((string)($_POST['redirect'] ?? '/dispatch-entries/leader')),
        trim((string)($_POST['reason'] ?? '')),
        trim((string)($_POST['note'] ?? '')),
        $user
    );
    return null;
};
$router->post('/apps/manufacturing/dispatch-entries/quick-status', $quickStatusDispatchEntry);
$router->post('/dispatch-entries/quick-status', $quickStatusDispatchEntry); // compatibility alias for existing forms; canonical route above

$transitionDispatchEntry = function() {
    acl_require('dispatch_entries.transition', '/dispatch-entries/leader');
    $user = Auth::user();

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::transition($_POST, $user);
    return null;
};
$router->post('/apps/manufacturing/dispatch-entries/transition', $transitionDispatchEntry);
$router->post('/dispatch-entries/transition', $transitionDispatchEntry); // compatibility alias for existing forms; canonical route above

$router->post('/apps/manufacturing/dispatch-entries/release', function() {
    acl_require('dispatch_entries.transition', '/apps/manufacturing/dispatch-entries');
    $user = Auth::user();

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::release($_POST, $user);
    return null;
});

$dispatchEntryApprovalAction = function() {
    acl_require_any([
        'workflow.dispatch_entry.submit',
        'workflow.dispatch_entry.approve',
        'workflow.dispatch_entry.reopen',
        'workflow.dispatch_entry.finalize',
    ], '/dispatch-entries/leader');

    $user = Auth::user();

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    DispatchEntriesController::approvalAction($_POST, $user);
    return null;
};
$router->post('/apps/manufacturing/dispatch-entries/approval-action', $dispatchEntryApprovalAction);
$router->post('/dispatch-entries/approval-action', $dispatchEntryApprovalAction); // compatibility alias for existing forms; canonical route above

$renderDispatchPrintPdf = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::printPdf((int)($_GET['id'] ?? 0), false);
    return null;
};
$router->get('/apps/manufacturing/dispatch-entries/print-pdf', $renderDispatchPrintPdf);
$router->get('/dispatch-entries/print-pdf', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/dispatch-entries/print-pdf' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderDispatchDownloadPdf = function() {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    DispatchEntriesController::printPdf((int)($_GET['id'] ?? 0), true);
    return null;
};
$router->get('/apps/manufacturing/dispatch-entries/download-pdf', $renderDispatchDownloadPdf);
$router->get('/dispatch-entries/download-pdf', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/dispatch-entries/download-pdf' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderDispatchReport = function(bool $fragment = false) use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();

    $report = ModuleReportRegistryService::findActiveReport('manufacturing.dispatch_entries.execution');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }

    $view->render('DispatchEntries::report.php', ['report' => $report, 'fragment' => $fragment]);
    return null;
};
$router->get('/apps/manufacturing/dispatch-entries/report', $renderDispatchReport);
$router->get('/apps/manufacturing/dispatch-entries/report/fragment', function () use ($renderDispatchReport) {
    return $renderDispatchReport(true);
});
$router->get('/dispatch-entries/report', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/dispatch-entries/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderDispatchExport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();

    $report = ModuleReportRegistryService::findActiveReport('manufacturing.dispatch_entries.execution');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }

    $view->render('DispatchEntries::export.php', ['report' => $report]);
    return null;
};
$router->get('/apps/manufacturing/dispatch-entries/export', $renderDispatchExport);
$router->get('/dispatch-entries/export', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/dispatch-entries/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});
