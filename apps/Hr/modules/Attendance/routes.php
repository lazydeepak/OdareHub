<?php

declare(strict_types=1);

use App\Core\Auth;

require_once APP_ROOT . '/apps/Hr/bootstrap.php';
require_once APP_ROOT . '/apps/Hr/Services/HrReportExportService.php';
use Plugins\Attendance\Controllers\AttendanceController;

require_once __DIR__ . '/Controllers/AttendanceController.php';

$router->get('/apps/hr/attendance', function () use ($view) {
    hr_require_access('view', 'attendance');
    AttendanceController::index($view);
    return null;
});

$router->post('/apps/hr/attendance/save', function () {
    hr_require_access('manage', 'attendance');
    AttendanceController::saveEntry();
    return null;
});

$router->get('/apps/hr/attendance/report', function () use ($view) {
    hr_require_access('view', 'attendance');
    $view->render('Attendance::report.php', ['report' => ['report_key' => 'hr.attendance.overview', 'title' => (string)t('sbaio.attendance.title')]]);
    return null;
});

$router->get('/apps/hr/attendance/export', function () use ($view) {
    hr_require_access('export', 'attendance');
    if (strtolower(trim((string)($_GET['format'] ?? ''))) === 'csv') {
        if (!\Apps\Hr\Services\HrReportExportService::streamCsv('attendance')) {
            http_response_code(404);
            echo 'Export unavailable';
        }
        return null;
    }
    $view->render('Attendance::export.php', ['report' => ['report_key' => 'hr.attendance.overview']]);
    return null;
});
