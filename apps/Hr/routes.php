<?php

declare(strict_types=1);

use App\Core\Auth;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Services/StaffingAvailabilityReadService.php';

$router->get('/apps/hr', function () use ($view) {
    Auth::requireAppAccess('hr');
    Auth::bootSession();
    $view->render('hr::index.php', [
        'pageTitle' => (string)t('hr.title'),
        'activeStaffCount' => count(\Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptions()),
    ]);
    return null;
});
