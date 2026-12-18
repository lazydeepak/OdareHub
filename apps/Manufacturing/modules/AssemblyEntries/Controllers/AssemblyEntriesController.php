<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Modules\AssemblyEntries\Controllers;

use App\Core\View;
use Apps\Manufacturing\Controllers\DemandExecutionController;

$appControllerPath = APP_ROOT . '/apps/Manufacturing/Controllers/DemandExecutionController.php';
if (!class_exists(DemandExecutionController::class) && is_file($appControllerPath)) {
    require_once $appControllerPath;
}

/**
 * Responsibility: Assembly entries queue endpoint delegating to the app-level demand execution surface.
 * Layer: Apps\Manufacturing\Modules\AssemblyEntries\Controllers
 * Dependencies: Apps\Manufacturing\Controllers\DemandExecutionController.
 * Key Side Effects: Read-mostly rendering via the delegated controller.
 */
final class AssemblyEntriesController
{
    public static function queue(View $view): void
    {
        DemandExecutionController::assemblyQueue($view);
    }
}
