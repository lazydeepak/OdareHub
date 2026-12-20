<?php
declare(strict_types=1);

use Apps\Platform\Services\DesignStudioService;
use Apps\Platform\Services\WidgetBuilderService;

$router->post('/ops/widget-builder/save', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    try {
        WidgetBuilderService::ensureTables();
        WidgetBuilderService::createDraft($_POST, \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_saved';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
        $query = http_build_query([
            'app_key' => trim((string)($_POST['app_key'] ?? '')),
            'module_key' => trim((string)($_POST['module_key'] ?? '')),
            'widget_key' => trim((string)($_POST['widget_key'] ?? '')),
            'template_type' => trim((string)($_POST['template_type'] ?? '')),
            'dataset_key' => trim((string)($_POST['dataset_key'] ?? '')),
            'placement_zone' => trim((string)($_POST['placement_zone'] ?? '')),
            'title_key' => trim((string)($_POST['title_key'] ?? '')),
            'description_key' => trim((string)($_POST['description_key'] ?? '')),
            'config_json' => trim((string)($_POST['config_json'] ?? '')),
        ]);
        header('Location: /ops/widget-builder' . ($query !== '' ? '?' . $query : ''), true, 302);
        exit;
    }
});

$router->post('/ops/widget-builder/publish', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    try {
        WidgetBuilderService::changeStatus((int)($_POST['blueprint_id'] ?? 0), 'published', \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_published';
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/archive', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    try {
        WidgetBuilderService::changeStatus((int)($_POST['blueprint_id'] ?? 0), 'archived', \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_archived';
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/clone', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    try {
        WidgetBuilderService::cloneBlueprintAsDraft((int)($_POST['blueprint_id'] ?? 0), \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_saved';
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/bulk-archive', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    $rawIds = (array)($_POST['blueprint_ids'] ?? []);
    $ids = array_values(array_unique(array_filter(array_map(static fn ($value): int => (int)$value, $rawIds), static fn (int $id): bool => $id > 0)));
    if (count($ids) > 200) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    if ($ids === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $eligibleIds = WidgetBuilderService::filterBulkEligibleIds('archive', $ids);
    if ($eligibleIds === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $archived = 0;
    foreach ($eligibleIds as $id) {
        try {
            WidgetBuilderService::changeStatus($id, 'archived', \App\Core\Auth::user());
            $archived++;
        } catch (\Throwable) {
            // Continue processing remaining selected rows.
        }
    }

    if ($archived > 0) {
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_archived';
        $_SESSION['ops_widget_builder_bulk_meta'] = [
            'action_label_key' => 'ops.widget_builder.action.bulk_archive',
            'success' => $archived,
            'selected' => count($ids),
        ];
    } else {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/bulk-restore', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    $rawIds = (array)($_POST['blueprint_ids'] ?? []);
    $ids = array_values(array_unique(array_filter(array_map(static fn ($value): int => (int)$value, $rawIds), static fn (int $id): bool => $id > 0)));
    if (count($ids) > 200) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    if ($ids === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $eligibleIds = WidgetBuilderService::filterBulkEligibleIds('restore', $ids);
    if ($eligibleIds === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $restored = 0;
    foreach ($eligibleIds as $id) {
        try {
            WidgetBuilderService::changeStatus($id, 'draft', \App\Core\Auth::user());
            $restored++;
        } catch (\Throwable) {
            // Continue processing remaining selected rows.
        }
    }

    if ($restored > 0) {
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_saved';
        $_SESSION['ops_widget_builder_bulk_meta'] = [
            'action_label_key' => 'ops.widget_builder.action.bulk_restore',
            'success' => $restored,
            'selected' => count($ids),
        ];
    } else {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/bulk-publish', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    $rawIds = (array)($_POST['blueprint_ids'] ?? []);
    $ids = array_values(array_unique(array_filter(array_map(static fn ($value): int => (int)$value, $rawIds), static fn (int $id): bool => $id > 0)));
    if (count($ids) > 200) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    if ($ids === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $eligibleIds = WidgetBuilderService::filterBulkEligibleIds('publish', $ids);
    if ($eligibleIds === []) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }

    $published = 0;
    foreach ($eligibleIds as $id) {
        try {
            WidgetBuilderService::changeStatus($id, 'published', \App\Core\Auth::user());
            $published++;
        } catch (\Throwable) {
            // Continue processing remaining selected rows.
        }
    }

    if ($published > 0) {
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_published';
        $_SESSION['ops_widget_builder_bulk_meta'] = [
            'action_label_key' => 'ops.widget_builder.action.bulk_publish',
            'success' => $published,
            'selected' => count($ids),
        ];
    } else {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_status_transition';
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/ops/widget-builder/restore', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));
    if (!preg_match('#^/ops/widget-builder(?:\?|$)#', $redirectTo)) {
        $redirectTo = '/ops/widget-builder';
    }

    try {
        WidgetBuilderService::changeStatus((int)($_POST['blueprint_id'] ?? 0), 'draft', \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_saved';
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->get('/ops/widget-builder/edit', function () use ($view) {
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

    $blueprintId = (int)($_GET['id'] ?? 0);
    if ($blueprintId <= 0) {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.invalid_blueprint_id';
        header('Location: /ops/widget-builder', true, 302);
        exit;
    }

    $blueprint = \App\Core\DB::fetchOne(
        'SELECT id, app_key, module_key, widget_key, title_key, description_key, template_type,
                dataset_key, placement_zone, config_json, status
         FROM platform_widget_blueprints WHERE id=? LIMIT 1',
        [$blueprintId]
    );
    if (!$blueprint || strtolower(trim((string)($blueprint['status'] ?? ''))) !== 'draft') {
        $_SESSION['ops_widget_builder_err'] = 'ops.widget_builder.error.edit_only_allowed_for_drafts';
        header('Location: /ops/widget-builder', true, 302);
        exit;
    }

    $flash = (string)($_SESSION['ops_widget_builder_ok'] ?? '');
    $error = (string)($_SESSION['ops_widget_builder_err'] ?? '');
    unset($_SESSION['ops_widget_builder_ok'], $_SESSION['ops_widget_builder_err']);

    $datasetService = WidgetBuilderDatasetRegistryService::class;
    $datasetCatalog = $datasetService::catalog();

    $view->render('Base::ops/widget_builder_edit.php', [
        'pageTitle'      => function_exists('t') ? (string)t('ops.widget_builder.edit.page_title') : 'ops.widget_builder.edit.page_title',
        'blueprint'      => $blueprint,
        'datasets'       => $datasetCatalog,
        'templates'      => WidgetBuilderService::templateCatalog(),
        'zones'          => WidgetBuilderService::placementZones(),
        'runtimeFieldMap'=> WidgetBuilderService::buildRuntimeFieldMapFromCatalog($datasetCatalog),
        'flash'          => $flash,
        'error'          => $error,
        'csrfToken'      => \App\Core\Auth::csrfToken(),
    ]);
});

$router->post('/ops/widget-builder/update', function () {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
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

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/ops/widget-builder');

    $blueprintId = (int)($_POST['blueprint_id'] ?? 0);
    $redirectTo = '/ops/widget-builder/edit?id=' . $blueprintId;

    try {
        WidgetBuilderService::updateDraft($blueprintId, $_POST, \App\Core\Auth::user());
        $_SESSION['ops_widget_builder_ok'] = 'ops.widget_builder.flash_updated';
    } catch (\Throwable $e) {
        $_SESSION['ops_widget_builder_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

// ── Design Studio ────────────────────────────────────────────────────────────

$router->get('/ops/design-studio', function () use ($view) {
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

    $user = \App\Core\Auth::user();
    $ctx  = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
    if ((string)($ctx['authority_role'] ?? '') !== 'platform_admin') {
        http_response_code(403);
        echo htmlspecialchars(t('common.access_denied'));
        exit;
    }

    DesignStudioService::ensureTables();

    // Filter inputs — guard against non-scalar injection
    $statusFilter  = is_scalar($_GET['status']         ?? null) ? trim((string)$_GET['status'])         : 'all';
    $roleFilter    = is_scalar($_GET['target_role']    ?? null) ? trim((string)$_GET['target_role'])    : 'all';
    $surfaceFilter = is_scalar($_GET['target_surface'] ?? null) ? trim((string)$_GET['target_surface']) : 'all';
    $searchQ       = is_scalar($_GET['q']              ?? null) ? trim((string)$_GET['q'])              : '';
    $page          = is_scalar($_GET['page']           ?? null) ? max(1, (int)$_GET['page'])            : 1;
    $perPage       = is_scalar($_GET['per_page']       ?? null) ? max(5, min(50, (int)$_GET['per_page'])) : 20;

    // Normalize status
    $validStatuses = ['all', 'draft', 'published', 'archived'];
    if (!in_array($statusFilter, $validStatuses, true)) {
        $statusFilter = 'all';
    }

    // Canonical redirect if params were normalized
    $canonical = http_build_query(array_filter([
        'status'         => $statusFilter !== 'all' ? $statusFilter : null,
        'target_role'    => $roleFilter !== 'all' ? $roleFilter : null,
        'target_surface' => $surfaceFilter !== 'all' ? $surfaceFilter : null,
        'q'              => $searchQ !== '' ? $searchQ : null,
        'page'           => $page > 1 ? $page : null,
        'per_page'       => $perPage !== 20 ? $perPage : null,
    ], static fn($v) => $v !== null));
    $incoming = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
    if ($incoming !== $canonical) {
        header('Location: /ops/design-studio' . ($canonical !== '' ? ('?' . $canonical) : ''), true, 302);
        exit;
    }

    $filters = [
        'status'         => $statusFilter,
        'target_role'    => $roleFilter,
        'target_surface' => $surfaceFilter,
        'q'              => $searchQ,
    ];

    $result     = DesignStudioService::listCompositions($filters, $page, $perPage);
    $rows       = $result['rows'];
    $totalRows  = $result['total'];
    $filtered   = $result['filtered'];
    $summary    = $result['summary'];
    $totalPages = max(1, (int)ceil($filtered / $perPage));

    if ($page > $totalPages) {
        $bounced = array_filter([
            'status'         => $statusFilter !== 'all' ? $statusFilter : null,
            'target_role'    => $roleFilter !== 'all' ? $roleFilter : null,
            'target_surface' => $surfaceFilter !== 'all' ? $surfaceFilter : null,
            'q'              => $searchQ !== '' ? $searchQ : null,
            'page'           => $totalPages > 1 ? $totalPages : null,
            'per_page'       => $perPage !== 20 ? $perPage : null,
        ], static fn($v) => $v !== null);
        $bouncedQ = http_build_query($bounced);
        header('Location: /ops/design-studio' . ($bouncedQ !== '' ? ('?' . $bouncedQ) : ''), true, 302);
        exit;
    }

    $flash = '';
    $error = '';
    if (isset($_SESSION['ops_design_studio_flash'])) {
        $flash = (string)$_SESSION['ops_design_studio_flash'];
        unset($_SESSION['ops_design_studio_flash']);
    }
    if (isset($_SESSION['ops_design_studio_error'])) {
        $error = (string)$_SESSION['ops_design_studio_error'];
        unset($_SESSION['ops_design_studio_error']);
    }

    $csrf     = \App\Core\Auth::csrfToken();
    $roles    = DesignStudioService::targetRoles();
    $surfaces = DesignStudioService::targetSurfaces();

    $view->render('Base::ops/design_studio.php', [
        'pageTitle'     => t('ops.design_studio.page_title'),
        'rows'          => $rows,
        'totalRows'     => $totalRows,
        'filteredRows'  => $filtered,
        'summaryCounts' => $summary,
        'page'          => $page,
        'perPage'       => $perPage,
        'totalPages'    => $totalPages,
        'statusFilter'  => $statusFilter,
        'roleFilter'    => $roleFilter,
        'surfaceFilter' => $surfaceFilter,
        'searchQ'       => $searchQ,
        'roles'         => $roles,
        'surfaces'      => $surfaces,
        'csrf'          => $csrf,
        'flash'         => $flash,
        'error'         => $error,
    ]);
    return null;
});
