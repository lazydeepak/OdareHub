<?php
declare(strict_types=1);

use App\Core\Auth;
use Apps\Manufacturing\Services\ModuleReportRegistryService;
use Plugins\Ledger\Controllers\LedgerController;

require_once __DIR__ . '/Controllers/LedgerController.php';

$renderLedgerIndex = function () use ($view) {
	Auth::requireAdmin();
	Auth::bootSession();
	LedgerController::index($view);
	return null;
};
$router->get('/apps/manufacturing/ledger', $renderLedgerIndex);
$router->get('/ledger', function () { // compatibility alias redirect to canonical
	$query = $_SERVER['QUERY_STRING'] ?? '';
	$target = '/apps/manufacturing/ledger' . ($query !== '' ? ('?' . $query) : '');
	header('Location: ' . $target, true, 302);
	exit;
});

$renderLedgerAdd = function () use ($view) {
	Auth::requireAdmin();
	Auth::bootSession();
	LedgerController::addForm($view);
	return null;
};
$router->get('/apps/manufacturing/ledger/add', $renderLedgerAdd);
$router->get('/ledger/add', function () { // compatibility alias redirect to canonical
	$query = $_SERVER['QUERY_STRING'] ?? '';
	$target = '/apps/manufacturing/ledger/add' . ($query !== '' ? ('?' . $query) : '');
	header('Location: ' . $target, true, 302);
	exit;
});

$renderLedgerReconcile = function () use ($view) {
	Auth::requireAdmin();
	Auth::bootSession();
	LedgerController::reconcile($view);
	return null;
};
$router->get('/apps/manufacturing/ledger/reconcile', $renderLedgerReconcile);
$router->get('/ledger/reconcile', function () { // compatibility alias redirect to canonical
	$query = $_SERVER['QUERY_STRING'] ?? '';
	$target = '/apps/manufacturing/ledger/reconcile' . ($query !== '' ? ('?' . $query) : '');
	header('Location: ' . $target, true, 302);
	exit;
});

$repairLedgerProduct = function () {
	Auth::requireAdmin();
	Auth::bootSession();
	Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
	LedgerController::repairProduct((int)($_POST['product_id'] ?? 0));
	header('Location: /apps/manufacturing/ledger/reconcile?mismatches_only=1');
	exit;
};
$router->post('/apps/manufacturing/ledger/reconcile/repair', $repairLedgerProduct);
$router->post('/ledger/reconcile/repair', $repairLedgerProduct); // compatibility alias for existing forms; canonical route above

$createLedgerEntry = function () {
	Auth::requireAdmin();
	Auth::bootSession();
	Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
	LedgerController::create($_POST);
	header('Location: /apps/manufacturing/ledger');
	exit;
};
$router->post('/apps/manufacturing/ledger/add', $createLedgerEntry);
$router->post('/ledger/add', $createLedgerEntry); // compatibility alias for existing forms; canonical route above

$rebuildLedger = function () {
	Auth::requireAdmin();
	Auth::bootSession();
	Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
	LedgerController::rebuild();
	header('Location: /apps/manufacturing/ledger');
	exit;
};
$router->post('/apps/manufacturing/ledger/rebuild', $rebuildLedger);
$router->post('/ledger/rebuild', $rebuildLedger); // compatibility alias for existing forms; canonical route above

$renderLedgerReport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.ledger.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.report_unavailable');
        return null;
    }
    $view->render('Ledger::report.php', ['report' => $report]);
    return null;
};
$router->get('/apps/manufacturing/ledger/report', $renderLedgerReport);
$router->get('/ledger/report', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/ledger/report' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

$renderLedgerExport = function() use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    $report = ModuleReportRegistryService::findActiveReport('manufacturing.ledger.overview');
    if (!is_array($report)) {
        http_response_code(404);
        echo t('common.export_unavailable');
        return null;
    }
    $view->render('Ledger::export.php', ['report' => $report]);
    return null;
};
$router->get('/apps/manufacturing/ledger/export', $renderLedgerExport);
$router->get('/ledger/export', function() { // compatibility alias redirect to canonical
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $target = '/apps/manufacturing/ledger/export' . ($query !== '' ? ('?' . $query) : '');
    header('Location: ' . $target, true, 302);
    exit;
});

