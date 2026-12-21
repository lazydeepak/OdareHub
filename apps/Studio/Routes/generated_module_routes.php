<?php

declare(strict_types=1);

namespace Apps\Studio\Routes;

use App\Core\Router;
use App\Core\View;
use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Services\StudioRuntimeBindingService;
use Plugins\Base\Services\AdminToolsAccessService;

require_once APP_ROOT . '/plugins/Base/Services/AdminToolsAccessService.php';

/**
 * Responsibility: Register the routes of Studio-generated ERP modules (migrated from the Platform runtime fragment).
 * Layer: Apps\Studio\Routes
 * Dependencies: App\Core\{Router,View}, Studio GUI/runtime services, Base admin tools access.
 * Key Side Effects: Registers GET/POST routes and renders generated module views.
 */
final class StudioGeneratedModuleRoutes
{
    public static function register(Router $router, View $view): void
    {
        foreach (GuiStudioService::generatedModuleDefinitions(false) as $generatedModule) {
            if (!is_array($generatedModule)) {
                continue;
            }

            $routePath = trim((string)($generatedModule['route_path'] ?? ''));
            $namespace = trim((string)($generatedModule['namespace'] ?? ''));
            $viewsPath = trim((string)($generatedModule['views_path'] ?? ''));
            $viewFile = trim((string)($generatedModule['view_file'] ?? 'index.php'));
            if ($routePath === '' || $namespace === '' || $viewsPath === '' || !is_dir($viewsPath)) {
                continue;
            }

            $view->addNamespace($namespace, $viewsPath);
            $router->get($routePath, function () use ($view, $generatedModule, $namespace, $viewFile, $routePath) {
                \App\Core\Auth::bootSession();
                if (!\App\Core\Auth::isLoggedIn()) {
                    \App\Core\Auth::rememberIntendedUrl($routePath);
                    header('Location: /login', true, 302);
                    exit;
                }
                AdminToolsAccessService::requireAdminToolsAccess();

                $runtimeData = GuiStudioService::generatedModuleRuntimeData($generatedModule, $_GET);
                $view->render($namespace . '::' . $viewFile, [
                    'pageTitle' => (string)($generatedModule['display_name'] ?? t('ops.gui_studio.page_title')),
                    'generatedModule' => $runtimeData['module'],
                    'generatedFields' => $runtimeData['fields'],
                    'generatedRows' => $runtimeData['rows'],
                    'generatedEditRow' => $runtimeData['edit_row'],
                    'generatedSearch' => $runtimeData['search'],
                    'generatedFilters' => $runtimeData['filters'],
                    'generatedSort' => $runtimeData['sort'],
                    'generatedFlash' => $runtimeData['flash'],
                    'csrf' => \App\Core\Auth::csrfToken(),
                ]);
                return null;
            });

            $router->post($routePath, function () use ($generatedModule, $routePath) {
                \App\Core\Auth::bootSession();
                if (!\App\Core\Auth::isLoggedIn()) {
                    \App\Core\Auth::rememberIntendedUrl($routePath);
                    header('Location: /login', true, 302);
                    exit;
                }
                AdminToolsAccessService::requireAdminToolsAccess();
                \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $routePath);

                $result = GuiStudioService::handleGeneratedModuleSubmission($generatedModule, $_POST);
                $_SESSION['generated_module_flash'] = [
                    'route_path' => $routePath,
                    'status' => !empty($result['ok']) ? 'saved' : 'failed',
                    'message' => (string)($result['message'] ?? ''),
                ];
                $target = $routePath;
                if (empty($result['ok']) && isset($_POST['row_id']) && trim((string)$_POST['row_id']) !== '') {
                    $target .= '?edit=' . rawurlencode(trim((string)$_POST['row_id']));
                }
                header('Location: ' . $target, true, 302);
                return null;
            });

            $runtimePath = '/apps/runtime/' . (string)$generatedModule['app_key'] . '/' . (string)$generatedModule['module_key'];

            $router->get($runtimePath, function () use ($view, $generatedModule, $runtimePath) {
                \App\Core\Auth::bootSession();
                if (!\App\Core\Auth::isLoggedIn()) {
                    \App\Core\Auth::rememberIntendedUrl($runtimePath);
                    header('Location: /login', true, 302);
                    exit;
                }

                $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
                $runtimeRole = GuiStudioService::resolveGeneratedRuntimeRole($user);
                $runtimeCanEdit = GuiStudioService::generatedRuntimeCanEdit($runtimeRole);

                $runtimeData = GuiStudioService::generatedModuleRuntimeData($generatedModule, $_GET);
                $runtimeContract = GuiStudioService::generatedRuntimeContract($generatedModule, $runtimeData);

                $runtimeFlash = [];
                if (isset($_SESSION['generated_runtime_flash']) && is_array($_SESSION['generated_runtime_flash'])) {
                    $sessionFlash = $_SESSION['generated_runtime_flash'];
                    if ((string)($sessionFlash['runtime_path'] ?? '') === $runtimePath) {
                        $runtimeFlash = [
                            'status' => (string)($sessionFlash['status'] ?? ''),
                            'message' => (string)($sessionFlash['message'] ?? ''),
                        ];
                        unset($_SESSION['generated_runtime_flash']);
                    }
                }

                $view->render('Base::admin/generated_module_runtime.php', [
                    'pageTitle' => (string)($generatedModule['display_name'] ?? 'Runtime'),
                    'runtimeModule' => [
                        'app_key' => (string)($generatedModule['app_key'] ?? ''),
                        'module_key' => (string)($generatedModule['module_key'] ?? ''),
                        'display_name' => (string)($generatedModule['display_name'] ?? ''),
                        'runtime_path' => $runtimePath,
                    ],
                    'runtimeFields' => $runtimeData['fields'] ?? [],
                    'runtimeRows' => $runtimeData['rows'] ?? [],
                    'runtimeRole' => $runtimeRole,
                    'runtimeCanEdit' => $runtimeCanEdit,
                    'runtimeContract' => $runtimeContract,
                    'runtimeFlash' => $runtimeFlash,
                    'csrf' => \App\Core\Auth::csrfToken(),
                ]);

                return null;
            });

            $router->post($runtimePath, function () use ($generatedModule, $runtimePath) {
                \App\Core\Auth::bootSession();
                if (!\App\Core\Auth::isLoggedIn()) {
                    \App\Core\Auth::rememberIntendedUrl($runtimePath);
                    header('Location: /login', true, 302);
                    exit;
                }

                $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
                $runtimeRole = GuiStudioService::resolveGeneratedRuntimeRole($user);
                $runtimeCanEdit = GuiStudioService::generatedRuntimeCanEdit($runtimeRole);
                $runtimeAction = strtolower(trim((string)($_POST['runtime_action'] ?? '')));

                \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $runtimePath);
                if ($runtimeAction !== 'workflow_transition' && !$runtimeCanEdit) {
                    $_SESSION['generated_runtime_flash'] = [
                        'runtime_path' => $runtimePath,
                        'status' => 'failed',
                        'message' => 'runtime_read_only',
                    ];
                    header('Location: ' . $runtimePath, true, 302);
                    return null;
                }

                $result = GuiStudioService::handleGeneratedModuleSubmission($generatedModule, $_POST, [
                    'runtime_role' => $runtimeRole,
                    'runtime_actor' => (string)($user['email'] ?? $user['username'] ?? $user['name'] ?? $user['id'] ?? 'system'),
                ]);
                $_SESSION['generated_runtime_flash'] = [
                    'runtime_path' => $runtimePath,
                    'status' => !empty($result['ok']) ? 'saved' : 'failed',
                    'message' => (string)($result['message'] ?? ''),
                ];

                header('Location: ' . $runtimePath, true, 302);
                return null;
            });
        }

        // UX Bridge: Studio registry route reflection (safe view rendering only).
        $studioRoutePaths = [];
        foreach (GuiStudioService::studioRegistryApps() as $studioApp) {
            if (!is_array($studioApp)) {
                continue;
            }

            $routePath = trim((string)($studioApp['route_path'] ?? ''));
            $appKey = trim((string)($studioApp['app_key'] ?? ''));
            if ($routePath === '' || $appKey === '') {
                continue;
            }
            if (!str_starts_with($routePath, '/apps/')) {
                continue;
            }
            if (!preg_match('#^/apps/(studio|pkg)-[a-z0-9\-]+$#', $routePath)) {
                continue;
            }
            if (isset($studioRoutePaths[$routePath])) {
                continue;
            }
            $studioRoutePaths[$routePath] = true;

            $router->get($routePath, function () use ($view, $appKey, $routePath) {
                \App\Core\Auth::bootSession();
                if (!\App\Core\Auth::isLoggedIn()) {
                    \App\Core\Auth::rememberIntendedUrl($routePath);
                    header('Location: /login', true, 302);
                    exit;
                }
                AdminToolsAccessService::requireAdminToolsAccess();

                $resolved = null;
                foreach (GuiStudioService::studioRegistryApps() as $app) {
                    if (is_array($app) && (string)($app['app_key'] ?? '') === $appKey) {
                        $resolved = $app;
                        break;
                    }
                }

                if (!is_array($resolved)) {
                    http_response_code(404);
                    $view->render('Base::admin/studio_app_runtime.php', [
                        'pageTitle' => (string)t('common.apps_manager'),
                        'studioApp' => [],
                        'runtimeError' => 'error.not_found',
                    ]);
                    return null;
                }

                if (!GuiStudioService::isStudioAppEnabled($appKey)) {
                    http_response_code(404);
                    $view->render('Base::admin/studio_app_runtime.php', [
                        'pageTitle' => (string)t('common.apps_manager'),
                        'studioApp' => $resolved,
                        'runtimeError' => 'error.disabled',
                        'runtimeHtml' => '',
                    ]);
                    return null;
                }

                $runtimeHtml = StudioRuntimeBindingService::renderStudioApp($resolved, [
                    'app_key' => $appKey,
                    'user' => is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [],
                    'mode' => 'runtime',
                    'locale' => (string)($_SESSION['locale'] ?? 'en'),
                    'action_url' => '/apps/' . $appKey . '/action',
                    'csrf' => \App\Core\Auth::csrfToken(),
                ]);

                $view->render('Base::admin/studio_app_runtime.php', [
                    'pageTitle' => (string)t('common.apps_manager'),
                    'studioApp' => $resolved,
                    'runtimeHtml' => $runtimeHtml,
                ]);
                return null;
            });

            $router->post('/apps/' . $appKey . '/action', function () use ($appKey, $routePath) {
                \App\Core\Auth::bootSession();
                header('Content-Type: application/json; charset=UTF-8');

                if (!\App\Core\Auth::isLoggedIn()) {
                    http_response_code(401);
                    echo json_encode(['ok' => false, 'code' => 'auth_required', 'message' => 'auth_required']);
                    return null;
                }
                AdminToolsAccessService::requireAdminToolsAccess();

                $csrf = trim((string)($_POST['csrf'] ?? ''));
                $sessionCsrf = (string)($_SESSION['csrf'] ?? '');
                if ($csrf === '' || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrf)) {
                    http_response_code(419);
                    echo json_encode(['ok' => false, 'code' => 'csrf_invalid', 'message' => 'csrf_invalid']);
                    return null;
                }

                $resolved = null;
                foreach (GuiStudioService::studioRegistryApps() as $app) {
                    if (is_array($app) && (string)($app['app_key'] ?? '') === $appKey) {
                        $resolved = $app;
                        break;
                    }
                }

                if (!is_array($resolved) || !GuiStudioService::isStudioAppEnabled($appKey)) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'code' => 'app_unavailable', 'message' => 'app_unavailable']);
                    return null;
                }

                $actionKey = trim((string)($_POST['action_key'] ?? ''));
                $payload = $_POST;
                unset($payload['csrf']);

                $result = StudioRuntimeBindingService::handleStudioAction($resolved, $actionKey, $payload, [
                    'app_key' => $appKey,
                    'route_path' => $routePath,
                    'user' => is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [],
                    'locale' => (string)($_SESSION['locale'] ?? 'en'),
                    'mode' => 'action',
                ]);

                http_response_code(!empty($result['ok']) ? 200 : 400);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                return null;
            });
        }
    }
}
