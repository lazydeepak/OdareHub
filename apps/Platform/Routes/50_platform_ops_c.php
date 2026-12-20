<?php
declare(strict_types=1);

use Apps\Platform\Services\DesignStudioService;
use Apps\Platform\Services\WidgetBuilderService;

$router->post('/ops/design-studio/save', function () {
    set_error_handler(static function (): bool {
        header('Location: /apps/studio', true, 302);
        exit;
    });

    if (!getenv('OPS_ENABLE_LEGACY_DESIGN_STUDIO')) {
        header('Location: /apps/studio', true, 302);
        exit;
    }

    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }

    $user = \App\Core\Auth::user();
    $ctx  = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
    if ((string)($ctx['authority_role'] ?? '') !== 'platform_admin') {
        http_response_code(403);
        echo htmlspecialchars(t('common.access_denied'));
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/design-studio');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/design-studio(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/design-studio';
    }

    DesignStudioService::ensureTables();

    $userId = (int)($user['id'] ?? 0);
    $email  = trim((string)($user['email'] ?? ''));

    try {
        DesignStudioService::createComposition($_POST, $userId, $email);
        $_SESSION['ops_design_studio_flash'] = 'ops.design_studio.flash_created';
    } catch (\InvalidArgumentException $e) {
        $_SESSION['ops_design_studio_error'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

// ── Design Studio: edit / update / status ───────────────────────────────────

$router->get('/ops/design-studio/edit', function () use ($view) {
    set_error_handler(static function (): bool {
        header('Location: /apps/studio', true, 302);
        exit;
    });

    if (!getenv('OPS_ENABLE_LEGACY_DESIGN_STUDIO')) {
        header('Location: /apps/studio', true, 302);
        exit;
    }

    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/design-studio');
        header('Location: /login', true, 302);
        exit;
    }
    $ctx  = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if ($role !== 'platform_admin') {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    DesignStudioService::ensureTables();

    $id = is_scalar($_GET['id'] ?? null) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        header('Location: /ops/design-studio', true, 302);
        exit;
    }

    $composition = DesignStudioService::findById($id);
    if ($composition === null) {
        header('Location: /ops/design-studio', true, 302);
        exit;
    }

    $redirectTo = is_scalar($_GET['redirect_to'] ?? null) ? trim((string)$_GET['redirect_to']) : '';
    if (!preg_match('#^/ops/design-studio(?:[/?]|$)#', $redirectTo)) {
        $redirectTo = '/ops/design-studio';
    }

    $flash = (string)($_SESSION['ops_design_studio_edit_flash'] ?? '');
    $error = (string)($_SESSION['ops_design_studio_edit_error'] ?? '');
    unset($_SESSION['ops_design_studio_edit_flash'], $_SESSION['ops_design_studio_edit_error']);

    $csrf              = \App\Core\Auth::csrfToken();
    $roles             = DesignStudioService::targetRoles();
    $surfaces          = DesignStudioService::targetSurfaces();
    $blueprintsByZone  = DesignStudioService::publishedBlueprintsByZone();
    $zones             = \Apps\Platform\Services\WidgetBuilderService::placementZones();

    // Parse existing slots from config_json
    $configJson = trim((string)($composition['config_json'] ?? ''));
    $savedSlots = [];
    if ($configJson !== '') {
        $decoded = json_decode($configJson, true);
        if (is_array($decoded) && isset($decoded['slots']) && is_array($decoded['slots'])) {
            $savedSlots = $decoded['slots'];
        }
    }

    $view->render('Base::ops/design_studio_edit.php', [
        'composition'      => $composition,
        'roles'            => $roles,
        'surfaces'         => $surfaces,
        'zones'            => $zones,
        'blueprintsByZone' => $blueprintsByZone,
        'savedSlots'       => $savedSlots,
        'redirectTo'       => $redirectTo,
        'csrf'             => $csrf,
        'flash'            => $flash,
        'error'            => $error,
    ]);
});

$router->post('/ops/design-studio/update', function () {
    set_error_handler(static function (): bool {
        header('Location: /apps/studio', true, 302);
        exit;
    });

    if (!getenv('OPS_ENABLE_LEGACY_DESIGN_STUDIO')) {
        header('Location: /apps/studio', true, 302);
        exit;
    }

    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }
    $ctx  = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if ($role !== 'platform_admin') {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    $id = is_scalar($_POST['composition_id'] ?? null) ? (int)$_POST['composition_id'] : 0;
    $defaultBack = $id > 0 ? '/ops/design-studio/edit?id=' . $id : '/ops/design-studio';
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $defaultBack);

    $redirectTo = is_scalar($_POST['redirect_to'] ?? null) ? trim((string)$_POST['redirect_to']) : '';
    if (!preg_match('#^/ops/design-studio(?:[/?]|$)#', $redirectTo)) {
        $redirectTo = $defaultBack;
    }

    if ($id <= 0) {
        header('Location: /ops/design-studio', true, 302);
        exit;
    }

    // Parse slot assignments: slots[zone][] = blueprint_id
    $rawSlots = isset($_POST['slots']) && is_array($_POST['slots']) ? $_POST['slots'] : [];
    $slots    = [];
    foreach ($rawSlots as $zone => $ids) {
        $zone = trim((string)$zone);
        if ($zone !== '' && is_array($ids)) {
            $slots[$zone] = $ids;
        }
    }

    $user   = \App\Core\Auth::user();
    $userId = (int)($user['id'] ?? 0);
    $email  = trim((string)($user['email'] ?? ''));

    try {
        DesignStudioService::updateComposition($id, array_merge($_POST, ['slots' => $slots]), $userId, $email);
        $_SESSION['ops_design_studio_edit_flash'] = 'ops.design_studio.flash_updated';
    } catch (\InvalidArgumentException $e) {
        $_SESSION['ops_design_studio_edit_error'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/design-studio/status', function () {
    set_error_handler(static function (): bool {
        header('Location: /apps/studio', true, 302);
        exit;
    });

    if (!getenv('OPS_ENABLE_LEGACY_DESIGN_STUDIO')) {
        header('Location: /apps/studio', true, 302);
        exit;
    }

    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }
    $ctx  = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if ($role !== 'platform_admin') {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    $id = is_scalar($_POST['composition_id'] ?? null) ? (int)$_POST['composition_id'] : 0;
    $defaultBack = $id > 0 ? '/ops/design-studio/edit?id=' . $id : '/ops/design-studio';
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $defaultBack);

    $redirectTo = is_scalar($_POST['redirect_to'] ?? null) ? trim((string)$_POST['redirect_to']) : '';
    if (!preg_match('#^/ops/design-studio(?:[/?]|$)#', $redirectTo)) {
        $redirectTo = $defaultBack;
    }

    if ($id <= 0) {
        header('Location: /ops/design-studio', true, 302);
        exit;
    }

    $newStatus = trim((string)($_POST['new_status'] ?? ''));
    $user      = \App\Core\Auth::user();
    $userId    = (int)($user['id'] ?? 0);
    $email     = trim((string)($user['email'] ?? ''));

    try {
        DesignStudioService::changeStatus($id, $newStatus, $userId, $email);
        $_SESSION['ops_design_studio_edit_flash'] = 'ops.design_studio.flash_status_changed';
    } catch (\InvalidArgumentException $e) {
        $_SESSION['ops_design_studio_edit_error'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

// ── Operator Task Management ─────────────────────────────────────────────────

$router->get('/ops/operator-tasks', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/operator-tasks');
        header('Location: /login', true, 302);
        exit;
    }
    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if (!in_array($role, ['platform_admin', 'app_admin'], true)) {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    $statusFilter = trim((string)($_GET['status'] ?? ''));
    $editTaskId   = (int)($_GET['edit'] ?? 0);

    $editTask  = $editTaskId > 0
        ? \Apps\Shell\Services\OperatorTaskService::getById($editTaskId)
        : null;
    $allTasks  = \Apps\Shell\Services\OperatorTaskService::getAll(null, $statusFilter);
    $operators = \Apps\Shell\Services\OperatorTaskService::listOperatorUsers();

    $flash = (string)($_SESSION['ops_operator_tasks_ok']  ?? '');
    $error = (string)($_SESSION['ops_operator_tasks_err'] ?? '');
    unset($_SESSION['ops_operator_tasks_ok'], $_SESSION['ops_operator_tasks_err']);

    $view->render('Base::ops/operator_tasks.php', [
        'pageTitle'    => function_exists('t') ? (string)t('ops.operator_tasks.page_title') : 'Operator Tasks',
        'tasks'        => $allTasks['tasks'],
        'operators'    => $operators,
        'editTask'     => $editTask,
        'statusFilter' => $statusFilter,
        'flash'        => $flash,
        'error'        => $error,
        'csrf'         => \App\Core\Auth::csrfToken(),
    ]);
    return null;
});

$router->post('/ops/operator-tasks/save', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }
    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if (!in_array($role, ['platform_admin', 'app_admin'], true)) {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/operator-tasks');

    $taskId    = (int)($_POST['task_id']    ?? 0);
    $adminId   = (int)(\App\Core\Auth::user()['id'] ?? 0);
    $data      = [
        'title'       => trim((string)($_POST['title']       ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'assigned_to' => (int)($_POST['assigned_to'] ?? 0),
        'assigned_by' => $adminId,
        'priority'    => trim((string)($_POST['priority']    ?? 'medium')),
        'status'      => trim((string)($_POST['status']      ?? 'open')),
        'due_date'    => trim((string)($_POST['due_date']    ?? '')),
        'due_shift'   => trim((string)($_POST['due_shift']   ?? '')),
    ];

    if ($taskId > 0) {
        $result = \Apps\Shell\Services\OperatorTaskService::update($taskId, $data);
    } else {
        $result = \Apps\Shell\Services\OperatorTaskService::create($data);
    }

    if (!$result['ok']) {
        $_SESSION['ops_operator_tasks_err'] = $result['error'];
        header('Location: /ops/operator-tasks' . ($taskId > 0 ? '?edit=' . $taskId : ''), true, 302);
        exit;
    }

    $_SESSION['ops_operator_tasks_ok'] = 'ops.operator_tasks.flash.saved';
    header('Location: /ops/operator-tasks', true, 302);
    exit;
});

$router->post('/ops/operator-tasks/cancel', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }
    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if (!in_array($role, ['platform_admin', 'app_admin'], true)) {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/operator-tasks');

    $taskId = (int)($_POST['task_id'] ?? 0);
    $result = \Apps\Shell\Services\OperatorTaskService::cancel($taskId);

    if (!$result['ok']) {
        $_SESSION['ops_operator_tasks_err'] = $result['error'];
    } else {
        $_SESSION['ops_operator_tasks_ok'] = 'ops.operator_tasks.flash.cancelled';
    }
    header('Location: /ops/operator-tasks', true, 302);
    exit;
});

$router->post('/ops/operator-tasks/delete', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        header('Location: /login', true, 302);
        exit;
    }
    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if (!in_array($role, ['platform_admin', 'app_admin'], true)) {
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/operator-tasks');

    $taskId = (int)($_POST['task_id'] ?? 0);
    $result = \Apps\Shell\Services\OperatorTaskService::delete($taskId);

    if (!$result['ok']) {
        $_SESSION['ops_operator_tasks_err'] = $result['error'];
    } else {
        $_SESSION['ops_operator_tasks_ok'] = 'ops.operator_tasks.flash.deleted';
    }
    header('Location: /ops/operator-tasks', true, 302);
    exit;
});

$router->get('/ops/user-dashboard', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderUserDashboardBoard($view);
    return null;
});

$router->get('/ops/dashboard-assignments', function () {
    header('Location: /ops/access-control', true, 302);
    return null;
});

$router->get('/ops/navigation-tree', function () use ($view, $c) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderNavigationTree($view, $c);
    return null;
});

$router->post('/ops/access-control/save', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveAssignment($_POST);
    return null;
});

$router->post('/ops/access-control/save-access', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveAccessGovernance($_POST);
    return null;
});

$router->post('/ops/access-control/save-experience', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveExperienceLayout($_POST);
    return null;
});

$router->post('/ops/access-control/app-role/save', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveAppRole($_POST);
    return null;
});

$router->post('/ops/access-control/app-role/delete', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::deleteAppRole($_POST);
    return null;
});

$router->post('/ops/access-control/workspace-profile-pin', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveWorkspaceProfilePin($_POST);
    return null;
});

$router->get('/ops/workspace-profiles', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderWorkspaceProfiles($view);
    return null;
});

$router->get('/ops/workspace-profiles/detail', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderWorkspaceProfileDetail($view);
    return null;
});

$router->post('/ops/workspace-profiles/save', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveWorkspaceProfile($_POST);
    return null;
});

$router->post('/ops/workspace-profiles/delete', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::deleteWorkspaceProfile($_POST);
    return null;
});

$router->post('/ops/dashboard-assignments/save', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::saveAssignment($_POST);
    return null;
});

$router->post('/ops/access-control/send-message', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendAdminCommunication($_POST);
    return null;
});

$router->post('/ops/notifications/send-message', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendAdminCommunication($_POST);
    return null;
});

$router->post('/admin/apps/send-message', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendAdminCommunication($_POST);
    return null;
});

$router->post('/ops/dashboard-assignments/send-message', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendAdminCommunication($_POST);
    return null;
});

$router->post('/ops/platform-mode-switch', function () {
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireAdmin();

    $decision = \Apps\Platform\Services\PlatformModeSwitchDecisionService::decide(
        $_POST,
        (string)($_SESSION['csrf'] ?? ''),
        \App\Services\PlatformModeService::isModeSwitchLocked()
    );
    $returnTo = (string)$decision['return_to'];
    if (($decision['write_permitted'] ?? false) !== true) {
        header('Location: ' . $returnTo . '?mode_result=' . urlencode((string)$decision['result']), true, 302);
        exit;
    }

    try {
        \App\Services\PlatformModeService::setMode((string)$decision['mode']);
        header('Location: ' . $returnTo . '?mode_result=updated', true, 302);
    } catch (\Throwable) {
        header('Location: ' . $returnTo . '?mode_result=failed', true, 302);
    }
    exit;
});

$router->get('/ops/platform-mode-switch', function () {
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireAdmin();
    header('Location: /admin/system-tools/platform-mode?mode_result=method_not_allowed', true, 302);
    exit;
});

$router->post('/ops/access-control/user/create', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::createUser($_POST);
    return null;
});

$router->post('/ops/dashboard-assignments/user/create', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::createUser($_POST);
    return null;
});

$router->post('/ops/user-control/user/create', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::createUser($_POST);
    return null;
});

$router->post('/ops/access-control/user/update', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::updateBasicUser($_POST);
    return null;
});

$router->post('/ops/dashboard-assignments/user/update', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::updateBasicUser($_POST);
    return null;
});

$router->post('/ops/access-control/user/status', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::setUserStatus($_POST);
    return null;
});

$router->post('/ops/user-control/user/recovery-link', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendUserRecoveryLink($_POST);
    return null;
});

$router->post('/ops/user-control/user/setup-link', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::sendUserSetupLink($_POST);
    return null;
});

$router->post('/ops/dashboard-assignments/user/status', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::setUserStatus($_POST);
    return null;
});

$router->post('/ops/access-control/normalize', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::normalizeAssignments();
    return null;
});

$router->post('/ops/dashboard-assignments/normalize', function () {
    \Plugins\Base\Controllers\RoleDashboardsController::normalizeAssignments();
    return null;
});
