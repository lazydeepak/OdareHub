<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Controllers;

use App\Core\Auth;
use App\Core\View;
use Apps\Manufacturing\Services\ProductionOperationService;

/**
 * Responsibility: Operator production surface controller rendering the confined production workspace.
 * Layer: Apps\Manufacturing\Controllers (operator-facing admin route)
 * Dependencies: ProductionOperationService (recording, QC, disposition, dispatch context).
 * Key Side Effects: Delegates all recording/QC/disposition reads and writes to ProductionOperationService.
 */
final class ProductionOperationController
{
    public static function index(View $view): void
    {
        Auth::bootSession();
        $date = trim((string)($_GET['date'] ?? date('Y-m-d')));
        $machineId = (int)($_GET['machine_id'] ?? 0);
        $productionPlanId = 0;
        if (array_key_exists('production_plan_id', $_GET)) {
            // Malformed explicit filter fails closed via the -1 sentinel.
            $productionPlanId = ProductionOperationService::normalizeOperatorId($_GET['production_plan_id']) ?? -1;
        }

        $payload = ProductionOperationService::build($date, $machineId, Auth::user(), $productionPlanId);

        $view->render('manufacturing::execution/production_operation.php', [
            'pageTitle' => 'Production Operation',
            'payload' => $payload,
        ]);
    }
}
