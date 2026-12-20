<?php
declare(strict_types=1);

$router->get('/ops/gui-studio', function () {
    $query = is_array($_GET) && $_GET !== [] ? ('?' . http_build_query($_GET)) : '';

    $studioAliasEnabled = false;
    try {
        $studioAliasRow = \App\Core\DB::fetchOne('SELECT status FROM core_apps WHERE app_key=? LIMIT 1', ['studio']);
        $studioAliasEnabled = is_array($studioAliasRow) && (string)($studioAliasRow['status'] ?? '') === 'enabled';
    } catch (\Throwable $e) {
        $studioAliasEnabled = false;
    }

    $studioRoutesFile = APP_ROOT . '/apps/Studio/routes.php';
    if (!$studioAliasEnabled || !is_file($studioRoutesFile)) {
        header('Location: /ops/platform-operations' . $query, true, 302);
        exit;
    }

    header('Location: /apps/studio' . $query, true, 302);
    exit;
});

$studioBridgeRoutes = APP_ROOT . '/apps/Studio/Routes/gui_studio_routes.php';
$studioBridgeEnabled = false;
try {
    $studioBridgeRow = \App\Core\DB::fetchOne('SELECT status FROM core_apps WHERE app_key=? LIMIT 1', ['studio']);
    $studioBridgeEnabled = is_array($studioBridgeRow) && (string)($studioBridgeRow['status'] ?? '') === 'enabled';
} catch (\Throwable $e) {
    $studioBridgeEnabled = false;
}
if ($studioBridgeEnabled && is_file($studioBridgeRoutes)) {
    require_once $studioBridgeRoutes;
    if (function_exists('studio_register_gui_studio_routes')) {
        studio_register_gui_studio_routes($router, $view, '/ops/gui-studio');
    }
}
