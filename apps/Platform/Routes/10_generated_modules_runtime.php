<?php
declare(strict_types=1);

use Plugins\Base\Services\AdminToolsAccessService;
use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Adapters\KpiAdapter;
use Apps\Studio\ActionHandlers\OrderTransitionHandler;
use Apps\Studio\DataProviders\OrdersProvider;
use Apps\Studio\Authorization\StudioAuthorizationService;
use Apps\Studio\Services\StudioNotificationService;
use Apps\Studio\Services\StudioRuntimeBindingService;
use Apps\Studio\Repositories\StudioSchemaGovernanceService;
use Apps\Studio\Adapters\TableAdapter;

// ERP App Studio first-apply generated modules. The route table is rebuilt from
// manifests created only under apps/Generated/*/*; no Core route loader changes.
if ($platformStudioRuntimeEnabled && class_exists(GuiStudioService::class)) {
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

        $runtimeData = GuiStudioService::generatedModuleRuntimeData($generatedModule, is_array($_GET) ? $_GET : []);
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

        $result = GuiStudioService::handleGeneratedModuleSubmission($generatedModule, is_array($_POST) ? $_POST : []);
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

        $runtimeData = GuiStudioService::generatedModuleRuntimeData($generatedModule, is_array($_GET) ? $_GET : []);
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

        $result = GuiStudioService::handleGeneratedModuleSubmission($generatedModule, is_array($_POST) ? $_POST : [], [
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

        $result = StudioRuntimeBindingService::handleStudioAction($resolved, $actionKey, is_array($payload) ? $payload : [], [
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

$router->get('/ops/audit-log', function() use ($view) {
    acl_require('ops.audit_explorer.view', '/ops/audit-log');

    $user = \App\Core\Auth::user();
    $context = platform_user_context_contract()->resolveUserContext($user);

    $filters = [
        'entity_type' => trim((string)($_GET['entity_type'] ?? '')),
        'entity_id' => (int)($_GET['entity_id'] ?? 0),
        'app_key' => trim((string)($_GET['app_key'] ?? '')),
        'module_key' => trim((string)($_GET['module_key'] ?? '')),
        'event_type' => trim((string)($_GET['event_type'] ?? '')),
        'action_name' => trim((string)($_GET['action_name'] ?? '')),
        'actor' => trim((string)($_GET['actor'] ?? '')),
        'from_date' => trim((string)($_GET['from_date'] ?? '')),
        'to_date' => trim((string)($_GET['to_date'] ?? '')),
    ];

    $scope = [
        'authority_role' => (string)($context['authority_role'] ?? 'app_user'),
        'assigned_apps' => (array)($context['assigned_apps'] ?? []),
        'module_visibility' => (array)($context['module_visibility'] ?? []),
    ];

    $rows = \App\Core\AuditLogService::explorer($filters, $scope, 350);

    $view->render('Base::ops/audit_log.php', [
        'pageTitle' => 'Audit Explorer',
        'rows' => $rows,
        'filters' => $filters,
        'scope' => $scope,
        'event_types' => [
            \App\Core\AuditLogService::EVENT_LIFECYCLE,
            \App\Core\AuditLogService::EVENT_WORKFLOW,
            \App\Core\AuditLogService::EVENT_ASSIGNMENT,
            \App\Core\AuditLogService::EVENT_SCOPE,
            \App\Core\AuditLogService::EVENT_SYSTEM,
        ],
        'actions' => [
            \App\Core\AuditLogService::ACTION_CREATED,
            \App\Core\AuditLogService::ACTION_UPDATED,
            \App\Core\AuditLogService::ACTION_DELETED,
            \App\Core\AuditLogService::ACTION_SUBMITTED,
            \App\Core\AuditLogService::ACTION_APPROVED,
            \App\Core\AuditLogService::ACTION_REJECTED,
            \App\Core\AuditLogService::ACTION_REOPENED,
            \App\Core\AuditLogService::ACTION_HELD,
            \App\Core\AuditLogService::ACTION_RESUMED,
            \App\Core\AuditLogService::ACTION_FINALIZED,
            \App\Core\AuditLogService::ACTION_CANCELLED,
            \App\Core\AuditLogService::ACTION_ASSIGNED,
            \App\Core\AuditLogService::ACTION_SCOPE_CHANGED,
            \App\Core\AuditLogService::ACTION_RECALCULATED,
            \App\Core\AuditLogService::ACTION_DEMAND_REGENERATED,
            \App\Core\AuditLogService::ACTION_HANDOFF_CREATED,
            \App\Core\AuditLogService::ACTION_HANDOFF_ACCEPTED,
            \App\Core\AuditLogService::ACTION_HANDOFF_BLOCKED,
            \App\Core\AuditLogService::ACTION_HANDOFF_COMPLETED,
            \App\Core\AuditLogService::ACTION_PRODUCTION_OUTPUT_SUBMITTED,
            \App\Core\AuditLogService::ACTION_STOCK_ADJUSTMENT_POSTED,
        ],
    ]);
    return null;
});

$router->get('/ops/dashboard', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::redirectToRoleDashboard();
});

$router->get('/ops/my-work', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/my-work');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));
    StudioSchemaGovernanceService::ensureSchema($appKey);
    StudioNotificationService::ensureTable();

    $providerContext = [
        'app_key' => $appKey,
        'user' => $user,
        'locale' => (string)($_SESSION['locale'] ?? 'en'),
        'mode' => 'my_work',
    ];

    $provider = new OrdersProvider();
    $payload = $provider->fetch($providerContext);
    $rows = array_values(array_filter((array)($payload['rows'] ?? []), 'is_array'));

    $notifications = StudioNotificationService::getUserNotifications($userId, 20);
    $unreadCount = StudioNotificationService::getUnreadCount($userId);

    $newTasks = [];
    $recentChanges = [];
    foreach ($notifications as $notification) {
        if (!is_array($notification)) {
            continue;
        }
        $isRead = (int)($notification['is_read'] ?? 0) === 1;
        if (!$isRead) {
            $newTasks[] = $notification;
        }
        $recentChanges[] = $notification;
    }

    $newTasks = array_slice($newTasks, 0, 10);
    $recentChanges = array_slice($recentChanges, 0, 10);

    $today = gmdate('Y-m-d');
    $approvalQueue = [];
    $processingQueue = [];
    $inProgressQueue = [];
    $completedToday = [];
    $myTasks = [];
    $unassignedTasks = [];
    $overdueTasks = [];

    foreach ($rows as $idx => $row) {
        $state = strtolower(trim((string)($row['state'] ?? 'draft')));
        $nextActions = array_values(array_filter((array)($row['next_actions'] ?? []), 'is_string'));
        $assignedTo = (int)($row['assigned_to'] ?? 0);
        $isOverdue = !empty($row['is_overdue']);
        $orderNo = trim((string)($row['order_no'] ?? ''));
        $entityId = (int)($row['id'] ?? 0);

        $rows[$idx]['is_overdue_text'] = $isOverdue ? (string)t('ops.my_work.sla.overdue') : (string)t('ops.my_work.sla.on_time');

        if ($state === 'draft' && in_array('approved', $nextActions, true)) {
            $approvalQueue[] = $rows[$idx];
        }

        if ($state === 'approved' && in_array('processing', $nextActions, true)) {
            $processingQueue[] = $rows[$idx];
        }

        if ($state === 'processing') {
            $inProgressQueue[] = $rows[$idx];
        }

        if ($state === 'completed') {
            $updatedAt = trim((string)($row['updated_at'] ?? $row['created_at'] ?? ''));
            if ($updatedAt !== '' && str_starts_with($updatedAt, $today)) {
                $completedToday[] = $rows[$idx];
            }
        }

        if ($assignedTo > 0 && $assignedTo === $userId) {
            $myTasks[] = $rows[$idx];
        }

        if ($assignedTo <= 0) {
            $unassignedTasks[] = $rows[$idx];
        }

        if ($isOverdue) {
            $overdueTasks[] = $rows[$idx];
            if ($assignedTo > 0 && $state !== 'completed' && $orderNo !== '') {
                $message = 'Order ' . $orderNo . ' is overdue';
                $created = StudioNotificationService::notifyOncePerDay($assignedTo, $message, 'orders', $entityId, 'sla_overdue');
                if ($created) {
                    StudioSchemaGovernanceService::logAudit($appKey, 'sla_overdue', 'orders', [
                        'id' => $entityId,
                        'entity_id' => $entityId,
                        'order_no' => $orderNo,
                        'assigned_to' => $assignedTo,
                    ], [
                        'user_id' => $userId,
                        'user' => $user,
                    ]);
                }
            }
        }
    }

    $pendingActionsQueue = [];
    foreach ([$approvalQueue, $processingQueue] as $segment) {
        foreach ($segment as $row) {
            $key = trim((string)($row['order_no'] ?? ''));
            if ($key === '' || isset($pendingActionsQueue[$key])) {
                continue;
            }
            $pendingActionsQueue[$key] = $row;
        }
    }
    $pendingRows = array_values($pendingActionsQueue);

    $kpiAdapter = new KpiAdapter();
    $tableAdapter = new TableAdapter();

    $kpiHtml = $kpiAdapter->render([
        'fields' => [
            ['key' => 'pending_total', 'label' => (string)t('ops.my_work.kpi.pending_total')],
            ['key' => 'my_tasks_total', 'label' => (string)t('ops.my_work.kpi.my_tasks_total')],
            ['key' => 'unassigned_total', 'label' => (string)t('ops.my_work.kpi.unassigned_total')],
            ['key' => 'overdue_total', 'label' => (string)t('ops.my_work.kpi.overdue_total')],
            ['key' => 'in_progress_total', 'label' => (string)t('ops.my_work.kpi.in_progress_total')],
            ['key' => 'completed_today_total', 'label' => (string)t('ops.my_work.kpi.completed_today_total')],
            ['key' => 'unread_notifications_total', 'label' => (string)t('ops.my_work.kpi.unread_notifications_total')],
        ],
    ], [
        'data' => [
            'pending_total' => (string)count($pendingRows),
            'my_tasks_total' => (string)count($myTasks),
            'unassigned_total' => (string)count($unassignedTasks),
            'overdue_total' => (string)count($overdueTasks),
            'in_progress_total' => (string)count($inProgressQueue),
            'completed_today_total' => (string)count($completedToday),
            'unread_notifications_total' => (string)$unreadCount,
        ],
        'msg_empty' => (string)t('ops.my_work.empty'),
    ]);

    $tableFields = [
        ['key' => 'order_no', 'label' => (string)t('ops.my_work.table.order_no')],
        ['key' => 'customer', 'label' => (string)t('ops.my_work.table.customer')],
        ['key' => 'priority', 'label' => (string)t('ops.my_work.table.priority')],
        ['key' => 'due_at', 'label' => (string)t('ops.my_work.table.due_at')],
        ['key' => 'is_overdue_text', 'label' => (string)t('ops.my_work.table.sla')],
        ['key' => 'state', 'label' => (string)t('ops.my_work.table.state')],
        ['key' => 'next_actions_text', 'label' => (string)t('ops.my_work.table.next_actions')],
    ];

    $pendingHtml = $tableAdapter->render(['fields' => $tableFields], [
        'data' => ['rows' => $pendingRows],
        'msg_no_rows' => (string)t('ops.my_work.no_rows'),
        'msg_empty' => (string)t('ops.my_work.empty'),
    ]);

    $inProgressHtml = $tableAdapter->render(['fields' => $tableFields], [
        'data' => ['rows' => $inProgressQueue],
        'msg_no_rows' => (string)t('ops.my_work.no_rows'),
        'msg_empty' => (string)t('ops.my_work.empty'),
    ]);

    $completedHtml = $tableAdapter->render(['fields' => $tableFields], [
        'data' => ['rows' => $completedToday],
        'msg_no_rows' => (string)t('ops.my_work.no_rows'),
        'msg_empty' => (string)t('ops.my_work.empty'),
    ]);

    $role = StudioAuthorizationService::resolveRole(['user' => $user]);

    $flashOk = (string)($_SESSION['ops_my_work_ok'] ?? '');
    $flashErr = (string)($_SESSION['ops_my_work_err'] ?? '');
    unset($_SESSION['ops_my_work_ok'], $_SESSION['ops_my_work_err']);

    $vars = [
        'pageTitle' => (string)t('ops.my_work.title'),
        'csrf' => \App\Core\Auth::csrfToken(),
        'flashOk' => $flashOk,
        'flashErr' => $flashErr,
        'appKey' => $appKey,
        'role' => $role,
        'currentUserId' => $userId,
        'notifications' => $notifications,
        'unreadCount' => $unreadCount,
        'newTasks' => $newTasks,
        'recentChanges' => $recentChanges,
        'kpiHtml' => $kpiHtml,
        'pendingHtml' => $pendingHtml,
        'inProgressHtml' => $inProgressHtml,
        'completedHtml' => $completedHtml,
        'approvalQueue' => $approvalQueue,
        'processingQueue' => $processingQueue,
        'inProgressQueue' => $inProgressQueue,
        'myTasks' => $myTasks,
        'unassignedTasks' => $unassignedTasks,
        'overdueTasks' => $overdueTasks,
        'actionLabels' => [
            'approved' => (string)t('ops.my_work.action.approve'),
            'processing' => (string)t('ops.my_work.action.process'),
            'completed' => (string)t('ops.my_work.action.complete'),
            'cancelled' => (string)t('ops.my_work.action.cancel'),
        ],
    ];

    extract($vars, EXTR_SKIP);
    require APP_ROOT . '/apps/Platform/Views/my_work.php';
    return null;
});

$router->post('/ops/my-work/transition', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/my-work');
        header('Location: /login', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/my-work');

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_POST['app_key'] ?? 'studio_sales'));
    $orderNo = trim((string)($_POST['order_no'] ?? ''));
    $toState = strtolower(trim((string)($_POST['to_state'] ?? '')));

    $handler = new OrderTransitionHandler();
    $result = $handler->handle([
        'order_no' => $orderNo,
        'to_state' => $toState,
    ], [
        'app_key' => $appKey,
        'user' => $user,
        'mode' => 'my_work',
        'locale' => (string)($_SESSION['locale'] ?? 'en'),
    ]);

    if (!empty($result['ok'])) {
        $_SESSION['ops_my_work_ok'] = 'ops.my_work.flash.transition_ok';
    } else {
        $_SESSION['ops_my_work_err'] = (string)($result['code'] ?? 'transition_blocked');
    }

    header('Location: /ops/my-work?app_key=' . rawurlencode($appKey), true, 302);
    exit;
});

$router->post('/ops/my-work/task-action', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/my-work');
        header('Location: /login', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/my-work');

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_POST['app_key'] ?? 'studio_sales'));

    $handler = new OrderTransitionHandler();
    $result = $handler->handle([
        'action' => trim((string)($_POST['action'] ?? '')),
        'order_no' => trim((string)($_POST['order_no'] ?? '')),
        'assigned_to' => (int)($_POST['assigned_to'] ?? 0),
    ], [
        'app_key' => $appKey,
        'user' => $user,
        'mode' => 'my_work',
        'locale' => (string)($_SESSION['locale'] ?? 'en'),
    ]);

    if (!empty($result['ok'])) {
        $_SESSION['ops_my_work_ok'] = 'ops.my_work.flash.ownership_ok';
    } else {
        $_SESSION['ops_my_work_err'] = (string)($result['code'] ?? 'ownership_update_blocked');
    }

    header('Location: /ops/my-work?app_key=' . rawurlencode($appKey), true, 302);
    exit;
});

$router->post('/ops/my-work/notification/read', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/my-work');
        header('Location: /login', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/my-work');

    $notificationId = (int)($_POST['notification_id'] ?? 0);
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_POST['app_key'] ?? 'studio_sales'));
    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);

    if ($notificationId > 0 && StudioNotificationService::markRead($notificationId, $userId)) {
        $_SESSION['ops_my_work_ok'] = 'ops.my_work.flash.notification_read';
    } else {
        $_SESSION['ops_my_work_err'] = 'notification_mark_failed';
    }

    header('Location: /ops/my-work?app_key=' . rawurlencode($appKey), true, 302);
    exit;
});

$router->get('/ops/analytics', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';
    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsService.php';

    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));
    $context['app_key'] = $appKey;

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $analytics = $provider->fetch($context);
    $repo = new \Apps\Studio\Analytics\AnalyticsRepository($appKey);

    // Fetch manufacturing metrics
    $qcMetrics = $provider->fetchQcMetrics($repo);
    $dispatchMetrics = $provider->fetchDispatchMetrics($repo);
    $assemblyMetrics = $provider->fetchAssemblyMetrics($repo);
    $productionMetrics = $provider->fetchProductionMetrics($repo);

    $service = new \Apps\Studio\Analytics\AnalyticsService($appKey);
    $efficiencyScore = $service->getEfficiencyScore();
    $topPerformers = $service->getTopPerformers(5);
    $alerts = $service->getAlerts();
    $trends = $service->getTrendAnalysis(7);
    $manufacturingIntelligence = $service->getManufacturingIntelligence(7);
    $recommendations = $service->getRecommendations($manufacturingIntelligence);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics', [
        'analytics' => $analytics,
        'efficiency_score' => $efficiencyScore,
        'top_performers' => $topPerformers,
        'alerts' => $alerts,
        'trends' => $trends,
        'manufacturing_intelligence' => $manufacturingIntelligence,
        'recommendations' => $recommendations,
        'qc_metrics' => $qcMetrics,
        'dispatch_metrics' => $dispatchMetrics,
        'assembly_metrics' => $assemblyMetrics,
        'production_metrics' => $productionMetrics,
        'csrf' => $csrf,
        'app_key' => $appKey,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/drilldown', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics/drilldown');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';

    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));
    $type = in_array((string)($_GET['type'] ?? 'all'), ['overdue', 'completed', 'processing', 'draft', 'all'], true) ? (string)$_GET['type'] : 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $drilldown = $provider->fetchDrilldown($type, $limit, $offset, $appKey);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics-drilldown', [
        'drilldown' => $drilldown,
        'csrf' => $csrf,
        'app_key' => $appKey,
        'type' => $type,
        'page' => $page,
        'limit' => $limit,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/drilldown/qc', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics/drilldown/qc');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';

    $type = in_array((string)($_GET['type'] ?? 'all'), ['open', 'closed', 'draft', 'submitted', 'approved', 'fail', 'rework', 'all'], true) ? (string)$_GET['type'] : 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $drilldown = $provider->fetchQcDrilldown($type, $limit, $offset, $appKey);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics-drilldown-qc', [
        'drilldown' => $drilldown,
        'csrf' => $csrf,
        'type' => $type,
        'page' => $page,
        'limit' => $limit,
        'app_key' => $appKey,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/qc/drilldown', function () {
    $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    header('Location: /ops/analytics/drilldown/qc' . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
});

$router->get('/ops/analytics/drilldown/dispatch', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics/drilldown/dispatch');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';

    $type = in_array((string)($_GET['type'] ?? 'all'), ['pending', 'delayed', 'ready', 'dispatched', 'blocked', 'completed', 'all'], true) ? (string)$_GET['type'] : 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $drilldown = $provider->fetchDispatchDrilldown($type, $limit, $offset, $appKey);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics-drilldown-dispatch', [
        'drilldown' => $drilldown,
        'csrf' => $csrf,
        'type' => $type,
        'page' => $page,
        'limit' => $limit,
        'app_key' => $appKey,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/dispatch/drilldown', function () {
    $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    header('Location: /ops/analytics/drilldown/dispatch' . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
});

$router->get('/ops/analytics/drilldown/assembly', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics/drilldown/assembly');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';

    $type = in_array((string)($_GET['type'] ?? 'all'), ['pending', 'high_rejection', 'draft', 'in_progress', 'completed', 'approved', 'blocked', 'all'], true) ? (string)$_GET['type'] : 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $drilldown = $provider->fetchAssemblyDrilldown($type, $limit, $offset, $appKey);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics-drilldown-assembly', [
        'drilldown' => $drilldown,
        'csrf' => $csrf,
        'type' => $type,
        'page' => $page,
        'limit' => $limit,
        'app_key' => $appKey,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/assembly/drilldown', function () {
    $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    header('Location: /ops/analytics/drilldown/assembly' . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
});

$router->get('/ops/analytics/drilldown/production', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/analytics/drilldown/production');
        header('Location: /login', true, 302);
        exit;
    }

    $user = is_array(\App\Core\Auth::user() ?? null) ? \App\Core\Auth::user() : [];
    $userId = (int)($user['id'] ?? $user['user_id'] ?? 0);
    $role = (string)($user['role'] ?? 'viewer');

    // Check authorization
    $context = [
        'user_id' => $userId,
        'user' => $user,
        'role' => $role,
        '_studio_authorized' => true,
    ];

    if (!StudioAuthorizationService::can('orders', 'view', $context)) {
        header('HTTP/1.1 403 Forbidden', true, 403);
        exit;
    }

    require_once APP_ROOT . '/apps/Studio/Analytics/AnalyticsProvider.php';

    $type = in_array((string)($_GET['type'] ?? 'all'), ['day', 'night', 'morning', 'low_utilization', 'high_rejection', 'all'], true) ? (string)$_GET['type'] : 'all';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, (int)($_GET['limit'] ?? 50));
    $offset = ($page - 1) * $limit;
    $appKey = StudioSchemaGovernanceService::sanitizeAppKey((string)($_GET['app_key'] ?? 'studio_sales'));

    $provider = new \Apps\Studio\Analytics\AnalyticsProvider();
    $drilldown = $provider->fetchProductionDrilldown($type, $limit, $offset, $appKey);

    $csrf = \App\Core\Auth::generateCsrf();

    $view->render('Platform/analytics-drilldown-production', [
        'drilldown' => $drilldown,
        'csrf' => $csrf,
        'type' => $type,
        'page' => $page,
        'limit' => $limit,
        'app_key' => $appKey,
        'user_id' => $userId,
        'role' => $role,
    ]);
});

$router->get('/ops/analytics/production/drilldown', function () {
    $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    header('Location: /ops/analytics/drilldown/production' . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
});
}
