<?php

declare(strict_types=1);

use App\Core\Auth;

require_once APP_ROOT . '/apps/Hr/bootstrap.php';
require_once APP_ROOT . '/apps/Hr/Services/HrReportExportService.php';
use Plugins\Schedules\Controllers\SchedulesController;

require_once __DIR__ . '/Controllers/SchedulesController.php';

$router->get('/apps/hr/schedules', function () use ($view) {
    hr_require_access('view', 'schedules');
    SchedulesController::index($view);
    return null;
});

$router->post('/apps/hr/schedules/templates', function () {
    hr_require_access('manage', 'schedules');
    SchedulesController::createTemplate();
    return null;
});

$router->post('/apps/hr/schedules/assign', function () {
    hr_require_access('manage', 'schedules');
    SchedulesController::assignRange();
    return null;
});

$router->get('/apps/hr/schedules/report', function () use ($view) {
    hr_require_access('view', 'schedules');
    $view->render('Schedules::report.php', ['report' => ['report_key' => 'hr.schedules.overview', 'title' => (string)t('sbaio.schedules.title')]]);
    return null;
});

$router->get('/apps/hr/schedules/export', function () use ($view) {
    hr_require_access('export', 'schedules');
    if (strtolower(trim((string)($_GET['format'] ?? ''))) === 'csv') {
        if (!\Apps\Hr\Services\HrReportExportService::streamCsv('schedules')) {
            http_response_code(404);
            echo 'Export unavailable';
        }
        return null;
    }
    $view->render('Schedules::export.php', ['report' => ['report_key' => 'hr.schedules.overview']]);
    return null;
});
