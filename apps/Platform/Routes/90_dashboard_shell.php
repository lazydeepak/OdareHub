<?php
declare(strict_types=1);

use Plugins\Base\Services\AdminToolsAccessService;
use Apps\Studio\Services\GuiStudioService;

// ------------------------------------------------------
// Admin (protected)
// ------------------------------------------------------
$router->get('/admin/apps', function() use ($view, $c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::bootSession();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsIndex($view, $c);
    }
    return null;
});

$router->get('/tools/apps', function() use ($view, $c) {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    \App\Core\Auth::bootSession();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsIndex($view, $c);
    }
    return null;
});

$router->post('/admin/apps/upload', function() {
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsUpload();
        }

    } catch (Throwable $e) {
        http_response_code(400);
        echo "Upload failed: " . htmlspecialchars($e->getMessage());
        echo "<br><a href='/admin/apps'>Back</a>";
        return null;
    }
});

$router->post('/tools/apps/upload', function() {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsUpload();
        }

    } catch (Throwable $e) {
        http_response_code(400);
        echo "Upload failed: " . htmlspecialchars($e->getMessage());
        echo "<br><a href='/tools/apps'>Back</a>";
        return null;
    }
});

$router->post('/admin/apps/package/apply', function() use ($c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsPackageApply($c);
        }

    } catch (Throwable $e) {
        http_response_code(400);
        echo "Apply failed: " . htmlspecialchars($e->getMessage());
        echo "<br><a href='/admin/apps'>Back</a>";
        return null;
    }
});

$router->post('/tools/apps/package/apply', function() use ($c) {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsPackageApply($c);
        }

    } catch (Throwable $e) {
        http_response_code(400);
        echo "Apply failed: " . htmlspecialchars($e->getMessage());
        echo "<br><a href='/tools/apps'>Back</a>";
        return null;
    }
});

$router->get('/admin/apps/deps', function() use ($view, $c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsDeps($view, $c);
    }
    return null;
});

$router->get('/tools/apps/deps', function() use ($view, $c) {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsDeps($view, $c);
    }
    return null;
});

$router->get('/admin/apps/export', function() use ($c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::bootSession();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class) && method_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class, 'appsExport')) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsExport($c);
    }
    return null;
});

$router->get('/tools/apps/export', function() use ($c) {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    \App\Core\Auth::bootSession();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class) && method_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class, 'appsExport')) {
        \Plugins\AdminTools\Controllers\AdminToolsController::appsExport($c);
    }
    return null;
});

$router->post('/admin/apps/action', function() use ($c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsAction($c);
        }

    } catch (Throwable $e) {
        $msg = $e->getMessage();
        $appKey = trim((string)($_POST['app_key'] ?? ''));
        $name = (string)($_POST['name'] ?? '');

        if ($appKey !== '') {
            header('Location: /admin/apps?' . http_build_query([
                'bundle_err' => $msg,
                'app_key' => $appKey,
            ]));
            exit;
        }

        if (str_starts_with($msg, 'DEPENDENCY_BLOCK:')) {
            header("Location: /admin/apps/deps?name=" . urlencode($name));
            exit;
        }

        if ($name !== '') {
            header('Location: /admin/apps?' . http_build_query([
                'plugin_err' => $msg,
                'name' => $name,
            ]));
            exit;
        }

        http_response_code(400);
        echo "Action failed: " . htmlspecialchars($msg);
        echo "<br><a href='/admin/apps'>Back</a>";
        return null;
    }
});

$router->post('/tools/apps/action', function() use ($c) {
    if (!(function_exists('app_dev_tools_enabled') ? app_dev_tools_enabled() : false)) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
            \Plugins\AdminTools\Controllers\AdminToolsController::appsAction($c);
        }

    } catch (Throwable $e) {
        $msg = $e->getMessage();
        $appKey = trim((string)($_POST['app_key'] ?? ''));
        $name = (string)($_POST['name'] ?? '');

        if ($appKey !== '') {
            header('Location: /tools/apps?' . http_build_query([
                'bundle_err' => $msg,
                'app_key' => $appKey,
            ]));
            exit;
        }

        if (str_starts_with($msg, 'DEPENDENCY_BLOCK:')) {
            header("Location: /tools/apps/deps?name=" . urlencode($name));
            exit;
        }

        if ($name !== '') {
            header('Location: /tools/apps?' . http_build_query([
                'plugin_err' => $msg,
                'name' => $name,
            ]));
            exit;
        }

        http_response_code(400);
        echo "Action failed: " . htmlspecialchars($msg);
        echo "<br><a href='/tools/apps'>Back</a>";
        return null;
    }
});

// Operational dashboard route - role-based task aggregation and prioritization
$router->get('/ops/dashboard', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/dashboard');
        header('Location: /login', true, 302);
        exit;
    }
    AdminToolsAccessService::requireAdminToolsAccess();

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (string)($user['id'] ?? '');
    $userRole = (string)($user['account_type'] ?? 'platform_admin');

    $dashboardType = class_exists(GuiStudioService::class)
        ? GuiStudioService::mapUserRoleToDashboardType($userRole)
        : 'admin';
    $dashboardData = class_exists(GuiStudioService::class)
        ? GuiStudioService::generatedDashboardData($dashboardType, $user)
        : ['tasks' => [], 'kpis' => [], 'summary' => []];

    $view->render('Base::admin/operational_dashboard.php', [
        'pageTitle' => (string)t('dashboard.operational.title'),
        'dashboardType' => $dashboardType,
        'dashboardData' => $dashboardData,
        'user' => $user,
        'csrf' => \App\Core\Auth::csrfToken(),
    ]);

    return null;
});

/**
 * Next Best Action route - returns next best task for user with reasoning
 */
$router->get('/ops/next-action', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/next-action');
        header('Location: /login', true, 302);
        exit;
    }
    AdminToolsAccessService::requireAdminToolsAccess();

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (string)($user['id'] ?? '');
    $userRole = (string)($user['account_type'] ?? 'platform_admin');

    $dashboardType = class_exists(GuiStudioService::class)
        ? GuiStudioService::mapUserRoleToDashboardType($userRole)
        : 'admin';
    $dashboardData = class_exists(GuiStudioService::class)
        ? GuiStudioService::generatedDashboardData($dashboardType, $user)
        : ['tasks' => []];
    $tasks = $dashboardData['tasks'] ?? [];

    $nextActionData = class_exists(GuiStudioService::class)
        ? GuiStudioService::computeNextBestAction($dashboardType, $tasks)
        : ['next_action' => null, 'reason' => 'studio_unavailable'];

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'user_id' => $userId,
        'dashboard_type' => $dashboardType,
        'has_next_action' => (bool)($nextActionData['has_next_action'] ?? false),
        'next_action' => $nextActionData['next_action'] ?? null,
        'reason' => $nextActionData['reason'] ?? 'no_tasks',
        'explanation' => $nextActionData['explanation'] ?? '',
        'blocking_explanation' => $nextActionData['blocking_explanation'] ?? null,
        'blocked_downstream_count' => (int)($nextActionData['blocked_downstream_count'] ?? 0),
        'generated_at' => gmdate('c'),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    return null;
});

$router->get('/admin/routes', function() use ($view, $c) {
    AdminToolsAccessService::requireAdminToolsAccess();
    if (class_exists(\Plugins\AdminTools\Controllers\AdminToolsController::class)) {
        \Plugins\AdminTools\Controllers\AdminToolsController::routesIndex($view, $c);
    }
    return null;
});

/**
 * Generate explanation text for why a task is the next best action.
 * @param array<string,mixed> $nextAction
 * @return string
 */
