<?php
declare(strict_types=1);

use Plugins\Base\Services\AdminToolsAccessService;
use Apps\Platform\Services\WidgetBuilderService;

$router->get('/ops/platform-operations', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/platform-operations');
        header('Location: /login', true, 302);
        exit;
    }
    
    // Verify user is platform_admin
    $user = \App\Core\Auth::user();
    $ctx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
    $authorityRole = (string)($ctx['authority_role'] ?? 'app_user');
    
    if ($authorityRole !== 'platform_admin') {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
    
    $studioAppEnabled = false;
    try {
        $studioRow = \App\Core\DB::fetchOne('SELECT status FROM core_apps WHERE app_key=? LIMIT 1', ['studio']);
        $studioAppEnabled = is_array($studioRow) && (string)($studioRow['status'] ?? '') === 'enabled';
    } catch (\Throwable $e) {
        $studioAppEnabled = false;
    }

    $view->render('platform::ops/platform_operations.php', [
        'pageTitle' => t('ops.platform_operations.title'),
        'studioAppEnabled' => $studioAppEnabled,
    ]);
    return null;
});

$router->get('/admin/setup/demo', function () use ($view) {
    \App\Core\Auth::bootSession();
    AdminToolsAccessService::requireAdminToolsAccess();

    $flash = [
        'ok' => (string)($_SESSION['setup_console_ok'] ?? ''),
        'err' => (string)($_SESSION['setup_console_err'] ?? ''),
        'result' => $_SESSION['setup_console_result'] ?? null,
    ];
    unset($_SESSION['setup_console_ok'], $_SESSION['setup_console_err'], $_SESSION['setup_console_result']);

    $view->render('admin/setup/demo.php', [
        'pageTitle' => 'Demo Data Feed',
        'csrf' => \App\Core\Auth::csrfToken(),
        'flash' => $flash,
    ]);
    return null;
});

$router->post('/admin/setup/demo/feed', function () {
    \App\Core\Auth::bootSession();
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        $actor = (string)(\App\Core\Auth::user()['email'] ?? 'platform-admin');
        $result = \Apps\Platform\Services\DemoDataSeedService::addFeed($_POST, $actor);
        $_SESSION['setup_console_result'] = $result;
        $_SESSION['setup_console_ok'] = 'Demo feed appended with dependency-aware records.';
    } catch (\Throwable $e) {
        $_SESSION['setup_console_err'] = $e->getMessage();
    }

    header('Location: /admin/setup/demo', true, 302);
    exit;
});

$router->post('/admin/setup/demo/reset', function () {
    \App\Core\Auth::bootSession();
    AdminToolsAccessService::requireAdminToolsAccess();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    try {
        $actor = (string)(\App\Core\Auth::user()['email'] ?? 'platform-admin');
        $result = \Apps\Platform\Services\DemoDataSeedService::resetFeed($_POST, $actor);
        $_SESSION['setup_console_result'] = $result;
        $_SESSION['setup_console_ok'] = 'Demo-tagged records were reset for selected stages.';
    } catch (\Throwable $e) {
        $_SESSION['setup_console_err'] = $e->getMessage();
    }

    header('Location: /admin/setup/demo', true, 302);
    exit;
});

$router->get('/admin/system-tools/platform-mode', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/admin/system-tools/platform-mode');
        header('Location: /login', true, 302);
        exit;
    }
    $user = \App\Core\Auth::user();
    $ctx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
    if (strtolower(trim((string)($ctx['authority_role'] ?? ''))) !== 'platform_admin') {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
    $view->render('platform::admin/platform_mode.php', [
        'pageTitle' => t('admin.platform_mode.title'),
        'currentMode' => \App\Services\PlatformModeService::currentMode(),
        'availableModes' => \App\Services\PlatformModeService::availableModes(),
    ]);
    return null;
});

$router->get('/admin/system-tools/upgrade-catalog', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/admin/system-tools/upgrade-catalog');
        header('Location: /login', true, 302);
        exit;
    }
    $ctx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext(\App\Core\Auth::user());
    if (strtolower(trim((string)($ctx['authority_role'] ?? ''))) !== 'platform_admin') {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
    $view->render('platform::admin/upgrade_catalog.php', [
        'pageTitle' => t('admin.upgrade_catalog.title'),
        'upgradeCandidates' => \Apps\Platform\Services\AdminUpgradeWorkbenchService::catalog(),
    ]);
    return null;
});

$router->get('/ops/access-control', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderAssignmentConsole($view);
    return null;
});

$router->get('/ops/access-control/detail', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderAssignmentDetail($view);
    return null;
});

$router->get('/ops/user-control', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderUserControlBoard($view);
    return null;
});

$router->get('/ops/user-control/detail', function () use ($view) {
    \Plugins\Base\Controllers\RoleDashboardsController::renderUserControlDetail($view);
    return null;
});

$router->get('/ops/display-manager', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/display-manager');
        header('Location: /login', true, 302);
        exit;
    }

    $user = \App\Core\Auth::user();
    $ctx = platform_user_context_contract()->resolveUserContext($user);
    if (strtolower(trim((string)($ctx['authority_role'] ?? 'app_user'))) !== 'platform_admin') {
        $_SESSION['ops_display_manager_err'] = 'ops.display_manager.flash_forbidden';
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    $rows = \App\Core\DB::fetchAll(
        'SELECT u.id, u.username, u.email, u.authority_role, u.account_status,
            COALESCE(uda.dashboard_type, "my_work") AS dashboard_type
         FROM users u
         LEFT JOIN user_dashboard_assignments uda ON uda.user_id = u.id
         ORDER BY CASE WHEN u.authority_role = "tv_display" THEN 0 ELSE 1 END, u.username ASC, u.id ASC
         LIMIT 500'
    );

    $flash = (string)($_SESSION['ops_display_manager_ok'] ?? '');
    $error = (string)($_SESSION['ops_display_manager_err'] ?? '');
    unset($_SESSION['ops_display_manager_ok'], $_SESSION['ops_display_manager_err']);

    $view->render('Base::ops/display_manager.php', [
        'pageTitle' => function_exists('t') ? (string)t('ops.display_manager.title') : 'Display Manager',
        'rows' => $rows,
        'flash' => $flash,
        'error' => $error,
        'csrf' => \App\Core\Auth::csrfToken(),
    ]);
    return null;
});

$router->post('/ops/display-manager/save-device', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/display-manager');
        header('Location: /login', true, 302);
        exit;
    }

    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    if (strtolower(trim((string)($ctx['authority_role'] ?? 'app_user'))) !== 'platform_admin') {
        $_SESSION['ops_display_manager_err'] = 'ops.display_manager.flash_forbidden';
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

    $userId = (int)($_POST['user_id'] ?? 0);
    $authorityRole = strtolower(trim((string)($_POST['authority_role'] ?? '')));
    $dashboardType = strtolower(trim((string)($_POST['dashboard_type'] ?? '')));
    if ($userId <= 0) {
        $_SESSION['ops_display_manager_err'] = 'ops.display_manager.flash_missing_user';
        header('Location: /ops/display-manager', true, 302);
        exit;
    }

    if (!in_array($authorityRole, ['app_user', 'tv_display'], true)
        || !in_array($dashboardType, ['my_work', 'operator', 'display'], true)) {
        $_SESSION['ops_display_manager_err'] = 'ops.display_manager.flash_invalid';
        header('Location: /ops/display-manager', true, 302);
        exit;
    }

    $target = \App\Core\DB::fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
    if (!$target) {
        $_SESSION['ops_display_manager_err'] = 'ops.display_manager.flash_missing_user';
        header('Location: /ops/display-manager', true, 302);
        exit;
    }

    $actor = trim((string)(\App\Core\Auth::user()['email'] ?? 'platform-admin'));
    \App\Core\DB::query('UPDATE users SET authority_role = ? WHERE id = ? LIMIT 1', [$authorityRole, $userId]);

    $existing = \App\Core\DB::fetchOne('SELECT user_id FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1', [$userId]);
    if ($existing) {
        \App\Core\DB::query(
            'UPDATE user_dashboard_assignments SET dashboard_type = ?, updated_by = ? WHERE user_id = ? LIMIT 1',
            [$dashboardType, $actor, $userId]
        );
    } else {
        \App\Core\DB::query(
            'INSERT INTO user_dashboard_assignments (user_id, dashboard_type, updated_by) VALUES (?, ?, ?)',
            [$userId, $dashboardType, $actor]
        );
    }

    $_SESSION['ops_display_manager_ok'] = 'ops.display_manager.flash_saved';
    header('Location: /ops/display-manager', true, 302);
    exit;
});

// ── No-Code Widget Builder (Platform Governance) ───────────────────────────

$router->get('/ops/widget-builder', function () use ($view) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        \App\Core\Auth::rememberIntendedUrl('/ops/widget-builder');
        header('Location: /login', true, 302);
        exit;
    }

    $ctx = platform_user_context_contract()->resolveUserContext(\App\Core\Auth::user());
    $role = strtolower(trim((string)($ctx['authority_role'] ?? 'app_user')));
    if ($role !== 'platform_admin') {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.flash_forbidden';
        header('Location: /ops/dashboard', true, 302);
        exit;
    }

    WidgetBuilderService::ensureTables();

    $flash = (string)($_SESSION['ops_widget_builder_ok'] ?? '');
    $error = (string)($_SESSION['ops_widget_builder_err'] ?? '');
    $bulkMeta = $_SESSION['ops_widget_builder_bulk_meta'] ?? null;
    unset($_SESSION['ops_widget_builder_ok'], $_SESSION['ops_widget_builder_err'], $_SESSION['ops_widget_builder_bulk_meta']);

    if (!is_array($bulkMeta)) {
        $bulkMeta = null;
    }

    $rawStatus = $_GET['status'] ?? 'active';
    $rawDataset = $_GET['dataset'] ?? 'all';
    $rawReadiness = $_GET['readiness'] ?? 'all';
    $rawSort = $_GET['sort'] ?? 'updated_desc';
    $rawSearch = $_GET['q'] ?? '';
    $rawPage = $_GET['page'] ?? 1;
    $rawPerPage = $_GET['per_page'] ?? 20;

    $normalizeSearchTerm = static function ($value): string {
        if (!is_scalar($value)) {
            return '';
        }

        $term = trim((string)$value);
        if ($term === '') {
            return '';
        }

        $collapsed = preg_replace('/\s+/u', ' ', $term);
        if (!is_string($collapsed) || $collapsed === '') {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($collapsed) > 120) {
                $collapsed = mb_substr($collapsed, 0, 120);
            }
        } elseif (strlen($collapsed) > 120) {
            $collapsed = substr($collapsed, 0, 120);
        }

        return trim($collapsed);
    };

    $statusFilter = is_scalar($rawStatus) ? strtolower(trim((string)$rawStatus)) : 'active';
    $datasetFilter = is_scalar($rawDataset) ? trim((string)$rawDataset) : 'all';
    $readinessFilter = is_scalar($rawReadiness) ? strtolower(trim((string)$rawReadiness)) : 'all';
    $sortFilter = is_scalar($rawSort) ? strtolower(trim((string)$rawSort)) : 'updated_desc';
    $searchFilter = $normalizeSearchTerm($rawSearch);
    $page = max(1, is_scalar($rawPage) ? (int)$rawPage : 1);
    $perPageRaw = is_scalar($rawPerPage) ? (int)$rawPerPage : 20;
    $allowedPerPage = [2, 10, 20, 50, 100];
    $perPage = in_array($perPageRaw, $allowedPerPage, true) ? $perPageRaw : 20;

    $datasetCatalog = \Apps\Platform\Services\WidgetBuilderDatasetRegistryService::catalog();
    $allowedDatasetKeys = ['all'];
    foreach ($datasetCatalog as $dataset) {
        $datasetKey = trim((string)($dataset['dataset_key'] ?? ''));
        if ($datasetKey !== '') {
            $allowedDatasetKeys[] = $datasetKey;
        }
    }
    if (!in_array($datasetFilter, $allowedDatasetKeys, true)) {
        $datasetFilter = 'all';
    }

    if (!in_array($statusFilter, ['active', 'all', 'draft', 'published', 'archived'], true)) {
        $statusFilter = 'active';
    }
    if (!in_array($readinessFilter, ['all', 'ready', 'blocked'], true)) {
        $readinessFilter = 'all';
    }
    if (!in_array($sortFilter, ['updated_desc', 'updated_asc', 'status', 'readiness'], true)) {
        $sortFilter = 'updated_desc';
    }

    $canonicalQuery = $_GET;
    $requiresCanonicalRedirect = false;

    $statusInput = is_scalar($_GET['status'] ?? null) ? trim((string)$_GET['status']) : null;
    $datasetInput = is_scalar($_GET['dataset'] ?? null) ? trim((string)$_GET['dataset']) : null;
    $readinessInput = is_scalar($_GET['readiness'] ?? null) ? trim((string)$_GET['readiness']) : null;
    $sortInput = is_scalar($_GET['sort'] ?? null) ? trim((string)$_GET['sort']) : null;
    $searchInput = array_key_exists('q', $_GET) ? $normalizeSearchTerm($_GET['q']) : null;
    $perPageInput = is_scalar($_GET['per_page'] ?? null) ? (string)((int)$_GET['per_page']) : null;
    $pageInput = is_scalar($_GET['page'] ?? null) ? (string)((int)$_GET['page']) : null;

    if (array_key_exists('status', $_GET) && $statusInput !== $statusFilter) {
        $canonicalQuery['status'] = $statusFilter;
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('dataset', $_GET) && $datasetInput !== $datasetFilter) {
        $canonicalQuery['dataset'] = $datasetFilter;
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('readiness', $_GET) && $readinessInput !== $readinessFilter) {
        $canonicalQuery['readiness'] = $readinessFilter;
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('sort', $_GET) && $sortInput !== $sortFilter) {
        $canonicalQuery['sort'] = $sortFilter;
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('q', $_GET) && $searchInput !== $searchFilter) {
        if ($searchFilter === '') {
            unset($canonicalQuery['q']);
        } else {
            $canonicalQuery['q'] = $searchFilter;
        }
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('per_page', $_GET) && $perPageInput !== (string)$perPage) {
        $canonicalQuery['per_page'] = (string)$perPage;
        $requiresCanonicalRedirect = true;
    }
    if (array_key_exists('page', $_GET) && $pageInput !== (string)$page) {
        $canonicalQuery['page'] = (string)$page;
        $requiresCanonicalRedirect = true;
    }

    if ($requiresCanonicalRedirect) {
        $query = http_build_query($canonicalQuery);
        header('Location: /ops/widget-builder' . ($query !== '' ? ('?' . $query) : ''), true, 302);
        exit;
    }

    $allRows = WidgetBuilderService::listBlueprints();
    $rows = $allRows;
    if ($statusFilter === 'active') {
        $rows = array_values(array_filter($rows, static function (array $row): bool {
            return strtolower(trim((string)($row['status'] ?? ''))) !== 'archived';
        }));
    } elseif ($statusFilter !== '' && $statusFilter !== 'all') {
        $rows = array_values(array_filter($rows, static function (array $row) use ($statusFilter): bool {
            return strtolower(trim((string)($row['status'] ?? ''))) === $statusFilter;
        }));
    }
    if ($datasetFilter !== '' && $datasetFilter !== 'all') {
        $rows = array_values(array_filter($rows, static function (array $row) use ($datasetFilter): bool {
            return trim((string)($row['dataset_key'] ?? '')) === $datasetFilter;
        }));
    }
    if ($searchFilter !== '') {
        $needle = strtolower($searchFilter);
        $rows = array_values(array_filter($rows, static function (array $row) use ($needle): bool {
            $haystack = implode(' ', [
                strtolower(trim((string)($row['widget_key'] ?? ''))),
                strtolower(trim((string)($row['title_key'] ?? ''))),
                strtolower(trim((string)($row['module_key'] ?? ''))),
                strtolower(trim((string)($row['app_key'] ?? ''))),
            ]);
            return $haystack !== '' && str_contains($haystack, $needle);
        }));
    }

    $validationReport = WidgetBuilderService::validationReportForRows($rows);
    if ($readinessFilter === 'ready' || $readinessFilter === 'blocked') {
        $requireReady = $readinessFilter === 'ready';
        $rows = array_values(array_filter($rows, static function (array $row) use ($validationReport, $requireReady): bool {
            $id = (int)($row['id'] ?? 0);
            $ready = (bool)($validationReport[$id]['ready'] ?? false);
            return $ready === $requireReady;
        }));
        $validationReport = WidgetBuilderService::validationReportForRows($rows);
    }

    if ($sortFilter === 'updated_asc') {
        usort($rows, static function (array $a, array $b): int {
            return strcmp((string)($a['updated_at'] ?? ''), (string)($b['updated_at'] ?? ''));
        });
    } elseif ($sortFilter === 'status') {
        usort($rows, static function (array $a, array $b): int {
            return strcmp((string)($a['status'] ?? ''), (string)($b['status'] ?? ''));
        });
    } elseif ($sortFilter === 'readiness') {
        usort($rows, static function (array $a, array $b) use ($validationReport): int {
            $aId = (int)($a['id'] ?? 0);
            $bId = (int)($b['id'] ?? 0);
            $aReady = (bool)($validationReport[$aId]['ready'] ?? false);
            $bReady = (bool)($validationReport[$bId]['ready'] ?? false);
            if ($aReady === $bReady) {
                return strcmp((string)($a['updated_at'] ?? ''), (string)($b['updated_at'] ?? ''));
            }
            return $aReady ? -1 : 1;
        });
    } else {
        $sortFilter = 'updated_desc';
        usort($rows, static function (array $a, array $b): int {
            return strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? ''));
        });
    }

    $summaryCounts = [
        'all' => count($rows),
        'draft' => 0,
        'published' => 0,
        'archived' => 0,
        'ready' => 0,
        'blocked' => 0,
        'ready_draft' => 0,
    ];
    foreach ($rows as $row) {
        $status = strtolower(trim((string)($row['status'] ?? '')));
        if (array_key_exists($status, $summaryCounts)) {
            $summaryCounts[$status]++;
        }
        $id = (int)($row['id'] ?? 0);
        $ready = (bool)($validationReport[$id]['ready'] ?? false);
        if ($ready) {
            $summaryCounts['ready']++;
            if ($status === 'draft') {
                $summaryCounts['ready_draft']++;
            }
        } else {
            $summaryCounts['blocked']++;
        }
    }

    $totalRows = count($allRows);
    $filteredRows = count($rows);
    $totalPages = max(1, (int)ceil($filteredRows / $perPage));
    $requestedPageInput = is_scalar($_GET['page'] ?? null) ? (string)((int)$_GET['page']) : null;
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    if (array_key_exists('page', $_GET) && $requestedPageInput !== (string)$page) {
        $boundedQuery = $_GET;
        $boundedQuery['page'] = (string)$page;
        $query = http_build_query($boundedQuery);
        header('Location: /ops/widget-builder' . ($query !== '' ? ('?' . $query) : ''), true, 302);
        exit;
    }
    $offset = ($page - 1) * $perPage;
    $rows = array_slice($rows, $offset, $perPage);
    $validationReport = WidgetBuilderService::validationReportForRows($rows);
    $runtimeFieldMap = [];
    foreach ($datasetCatalog as $dataset) {
        $key = trim((string)($dataset['dataset_key'] ?? ''));
        if ($key === '') {
            continue;
        }
        $runtimeFieldMap[$key] = \Apps\Platform\Services\WidgetBuilderDatasetRegistryService::allowedRuntimeFields($key);
    }

    $defaultDataset = [];
    if (!empty($datasetCatalog) && is_array($datasetCatalog[0] ?? null)) {
        $defaultDataset = (array)$datasetCatalog[0];
    }
    $defaultAppKey = trim((string)($defaultDataset['app_key'] ?? ''));
    $defaultModuleKey = trim((string)($defaultDataset['module_key'] ?? ''));
    $defaultDatasetKey = trim((string)($defaultDataset['dataset_key'] ?? ''));
    $defaultMetricField = '';
    $defaultLimit = 10;
    $defaultTemplateDefaults = (array)($defaultDataset['template_defaults'] ?? []);
    $defaultKpiTemplate = (array)($defaultTemplateDefaults['kpi'] ?? []);
    if (trim((string)($defaultKpiTemplate['metric_field'] ?? '')) !== '') {
        $defaultMetricField = trim((string)$defaultKpiTemplate['metric_field']);
    } elseif ($defaultDatasetKey !== '' && !empty($runtimeFieldMap[$defaultDatasetKey])) {
        $defaultMetricField = trim((string)$runtimeFieldMap[$defaultDatasetKey][0]);
    }
    if ((int)($defaultKpiTemplate['limit'] ?? 0) > 0) {
        $defaultLimit = (int)$defaultKpiTemplate['limit'];
    }

    $view->render('platform::ops/widget_builder.php', [
        'pageTitle' => function_exists('t') ? (string)t('ops.widget_builder.page_title') : 'ops.widget_builder.page_title',
        'flash' => $flash,
        'error' => $error,
        'bulkMeta' => $bulkMeta,
        'csrf' => \App\Core\Auth::csrfToken(),
        'rows' => $rows,
        'statusFilter' => $statusFilter,
        'datasetFilter' => $datasetFilter,
        'readinessFilter' => $readinessFilter,
        'sortFilter' => $sortFilter,
        'searchFilter' => $searchFilter,
        'summaryCounts' => $summaryCounts,
        'totalRows' => $totalRows,
        'filteredRows' => $filteredRows,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages,
        'validationReport' => $validationReport,
        'datasets' => $datasetCatalog,
        'runtimeFieldMap' => $runtimeFieldMap,
        'templates' => WidgetBuilderService::templateCatalog(),
        'zones' => WidgetBuilderService::placementZones(),
        'defaultValues' => [
            'app_key' => trim((string)($_GET['app_key'] ?? $defaultAppKey)),
            'module_key' => trim((string)($_GET['module_key'] ?? $defaultModuleKey)),
            'widget_key' => trim((string)($_GET['widget_key'] ?? '')),
            'template_type' => trim((string)($_GET['template_type'] ?? 'kpi')),
            'dataset_key' => trim((string)($_GET['dataset_key'] ?? $defaultDatasetKey)),
            'placement_zone' => trim((string)($_GET['placement_zone'] ?? 'dashboard_summary')),
            'title_key' => trim((string)($_GET['title_key'] ?? 'ops.widget_builder.generated.title')),
            'description_key' => trim((string)($_GET['description_key'] ?? 'ops.widget_builder.generated.description')),
            'config_json' => trim((string)($_GET['config_json'] ?? json_encode([
                'metric_field' => $defaultMetricField,
                'limit' => $defaultLimit,
            ], JSON_UNESCAPED_SLASHES))),
        ],
    ]);
    return null;
});
