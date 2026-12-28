<?php

declare(strict_types=1);

use App\Core\Auth;

require_once APP_ROOT . '/apps/Hr/bootstrap.php';
require_once APP_ROOT . '/apps/Hr/Services/HrReportExportService.php';
use Plugins\Leave\Controllers\LeaveController;

require_once __DIR__ . '/Controllers/LeaveController.php';

$router->get('/apps/hr/leave', function () use ($view) {
    hr_require_access('view', 'leave');
    LeaveController::index($view);
    return null;
});

$router->post('/apps/hr/leave/create', function () {
    hr_require_access('manage', 'leave');
    LeaveController::createLeave();
    return null;
});

$router->post('/apps/hr/leave/holiday', function () {
    hr_require_access('manage', 'leave');
    LeaveController::createHoliday();
    return null;
});

$router->get('/apps/hr/leave/report', function () use ($view) {
    hr_require_access('view', 'leave');
    $view->render('Leave::report.php', ['report' => ['report_key' => 'hr.leave.overview', 'title' => (string)t('sbaio.leave.title')]]);
    return null;
});

$router->get('/apps/hr/leave/export', function () use ($view) {
    hr_require_access('export', 'leave');
    if (strtolower(trim((string)($_GET['format'] ?? ''))) === 'csv') {
        if (!\Apps\Hr\Services\HrReportExportService::streamCsv('leave')) {
            http_response_code(404);
            echo 'Export unavailable';
        }
        return null;
    }
    $view->render('Leave::export.php', ['report' => ['report_key' => 'hr.leave.overview']]);
    return null;
});
