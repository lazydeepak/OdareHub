<?php

declare(strict_types=1);

use App\Core\Auth;

require_once APP_ROOT . '/apps/Hr/bootstrap.php';
require_once APP_ROOT . '/apps/Hr/Services/HrReportExportService.php';
use Plugins\Staff\Controllers\StaffController;

require_once __DIR__ . '/Controllers/StaffController.php';

$router->get('/apps/hr/staff', function () use ($view) {
    hr_require_access('view', 'staff');
    StaffController::index($view);
    return null;
});

$router->post('/apps/hr/staff/create', function () {
    hr_require_access('manage', 'staff');
    StaffController::create();
    return null;
});

$router->get('/apps/hr/staff/report', function () use ($view) {
    hr_require_access('view', 'staff');
    $view->render('Staff::report.php', ['report' => ['report_key' => 'hr.staff.overview', 'title' => (string)t('sbaio.staff.title')]]);
    return null;
});

$router->get('/apps/hr/staff/export', function () use ($view) {
    hr_require_access('export', 'staff');
    if (strtolower(trim((string)($_GET['format'] ?? ''))) === 'csv') {
        if (!\Apps\Hr\Services\HrReportExportService::streamCsv('staff')) {
            http_response_code(404);
            echo 'Export unavailable';
        }
        return null;
    }
    $view->render('Staff::export.php', ['report' => ['report_key' => 'hr.staff.overview']]);
    return null;
});
