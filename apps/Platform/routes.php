<?php
declare(strict_types=1);

use Apps\Platform\Services\BaseSchemaBuilderService;
use Apps\Platform\Services\WidgetBuilderService;
use Apps\Platform\Services\DesignStudioService;
use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Services\AppStudioRegistryService;
use Apps\Studio\Services\StudioViewIntrospectionService;
use Apps\Studio\Services\StudioGovernanceService;
use Apps\Studio\Services\StudioRuntimeBindingService;
use Apps\Studio\Services\StudioDataContractService;
use Apps\Studio\Services\StudioDependencyGraphService;
use Apps\Studio\ActionHandlers\OrderTransitionHandler;
use Apps\Studio\Adapters\KpiAdapter;
use Apps\Studio\Adapters\TableAdapter;
use Apps\Studio\DataProviders\OrdersProvider;
use Apps\Studio\Repositories\StudioSchemaGovernanceService;
use Apps\Studio\Authorization\StudioAuthorizationService;
use Apps\Studio\Services\StudioNotificationService;
use Plugins\Base\Services\AdminToolsAccessService;
use Plugins\Base\Controllers\DashboardController;
use App\Core\AccessGuard;

// Platform app owns governance route registration while reusing existing services/controllers.
require_once __DIR__ . '/bootstrap.php';
require_once APP_ROOT . '/app/Core/AccessGuard.php';
require_once APP_ROOT . '/plugins/Base/Controllers/DashboardController.php';
require_once __DIR__ . '/Services/BaseSchemaBuilderService.php';
require_once __DIR__ . '/Services/DemoDataSeedService.php';
require_once __DIR__ . '/Services/WidgetBuilderDatasetRegistryService.php';
require_once __DIR__ . '/Services/WidgetBuilderService.php';
require_once __DIR__ . '/Services/DesignStudioService.php';

$platformStudioSystemAppEnabled = static function (): bool {
    try {
        $row = \App\Core\DB::fetchOne('SELECT status FROM core_apps WHERE app_key=? LIMIT 1', ['studio']);
        return is_array($row) && (string)($row['status'] ?? '') === 'enabled';
    } catch (\Throwable $e) {
        return false;
    }
};

$platformStudioRuntimeEnabled = $platformStudioSystemAppEnabled();
if ($platformStudioRuntimeEnabled) {
    foreach ([
        '/apps/Studio/Services/GuiStudioService.php',
        '/apps/Studio/Services/AppStudioRegistryService.php',
        '/apps/Studio/Services/StudioViewIntrospectionService.php',
        '/apps/Studio/Services/StudioRuntimeBindingService.php',
        '/apps/Studio/Services/StudioDataContractService.php',
        '/apps/Studio/Services/StudioDependencyGraphService.php',
        '/apps/Studio/Adapters/StudioViewAdapter.php',
        '/apps/Studio/DataProviders/StudioDataProvider.php',
        '/apps/Studio/DataProviders/OrdersProvider.php',
        '/apps/Studio/Adapters/TableAdapter.php',
        '/apps/Studio/Adapters/KpiAdapter.php',
        '/apps/Studio/ActionHandlers/OrderTransitionHandler.php',
        '/apps/Studio/Repositories/StudioSchemaGovernanceService.php',
        '/apps/Studio/Authorization/StudioAuthorizationService.php',
        '/apps/Studio/Services/StudioNotificationService.php',
    ] as $studioRuntimeFile) {
        $studioRuntimePath = APP_ROOT . $studioRuntimeFile;
        if (is_file($studioRuntimePath)) {
            require_once $studioRuntimePath;
        }
    }
}

$router->get('/apps/platform', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/apps/platform');
        header('Location: /login', true, 302);
        exit;
    }

    header('Location: /ops/dashboard', true, 302);
    exit;
});

// ── Route split: contiguous top-level ranges in original execution order ──
require __DIR__ . '/Routes/10_generated_modules_runtime.php';
require __DIR__ . '/Routes/20_studio_bridge.php';
require __DIR__ . '/Routes/30_platform_ops_a.php';
require __DIR__ . '/Routes/40_platform_ops_b.php';
require __DIR__ . '/Routes/50_platform_ops_c.php';
require __DIR__ . '/Routes/60_table_registration.php';
require __DIR__ . '/Routes/70_field_registration.php';
require __DIR__ . '/Routes/80_module_sync.php';
require __DIR__ . '/Routes/90_dashboard_shell.php';
// ── End route split ──
