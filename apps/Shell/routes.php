<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\DB;
use App\Services\MyAccountService;
use Apps\Manufacturing\Services\DemandEngineService;
use Apps\Manufacturing\Services\DispatchOpsService;
use Apps\Platform\Services\UserAssignmentContext;
use Apps\Manufacturing\Services\ProcessingOperationService;
use Apps\Manufacturing\Services\ProductionOperationService;
use Apps\Shell\Services\AdminLayerService;
use Apps\Shell\Services\DisplayLayerService;
use Apps\Shell\Services\OperatorLayerService;
use Apps\Shell\Services\OperatorSurfaceContributionRegistry;
use Apps\Shell\Composers\OperatorRoleHomeComposer;
use Apps\Shell\Services\WorkspaceWrapperRegistry;
use Plugins\Base\Services\NotificationService;
use Plugins\Base\Services\ResolvedExperienceConsumerService;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Services/BrandIdentityService.php';
require_once __DIR__ . '/Services/AdminLayerService.php';
require_once __DIR__ . '/Services/DisplayLayerService.php';
require_once __DIR__ . '/Services/OperatorLayerService.php';
require_once __DIR__ . '/Services/OperatorSurfaceContributionRegistry.php';
require_once __DIR__ . '/Composers/OperatorRoleHomeComposer.php';
require_once __DIR__ . '/Services/OperatorLayerSidebarService.php';
require_once __DIR__ . '/Services/ReportHubService.php';
require_once __DIR__ . '/Services/LandingPageService.php';
require_once __DIR__ . '/Services/WorkspaceWrapperRegistry.php';
require_once APP_ROOT . '/plugins/Base/Services/ResolvedExperienceConsumerService.php';
require_once __DIR__ . '/Composers/AdminSurfaceComposer.php';
require_once __DIR__ . '/Services/AdminDashboardLauncherComposer.php';
require_once __DIR__ . '/Services/ShellRuntimeMenuComposer.php';
require_once APP_ROOT . '/apps/Platform/Services/AdminUpgradeWorkbenchService.php';
require_once __DIR__ . '/Composers/DisplaySurfaceComposer.php';
require_once __DIR__ . '/Composers/WorkEntryComposer.php';
require_once __DIR__ . '/Composers/DataExchangeComposer.php';
require_once __DIR__ . '/Services/DataExchangeService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';

$buildEmbeddedOperatorFragmentContext = static function ($user): array {
    $userArray = is_array($user) ? $user : (array)$user;
    $ctx = UserAssignmentContext::context()->resolveUserContext($userArray);
    $assignedApps = array_values((array)($ctx['active_assigned_apps'] ?? $ctx['assigned_apps'] ?? []));
    $operatorViews = (string)($ctx['operator_views'] ?? '');
    $userId = (int)($userArray['id'] ?? 0);

    if ($userId > 0) {
        try {
            $assignmentRow = DB::fetchOne(
                'SELECT user_id, authority_role, dashboard_type, assigned_apps, module_visibility, display_surfaces, workspace_profile_key, operator_views, me_dashboard_blocks, me_plugin_cards FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
                [$userId]
            );
            if (is_array($assignmentRow)) {
                $operatorViews = implode(',', ResolvedExperienceConsumerService::operatorViews($assignmentRow));
            }
        } catch (\Throwable) {
            // Fall back to merged user-context values when the assignment row is unavailable.
        }
    }

    return [
        'user_email' => (string)($userArray['email'] ?? $userArray['user_email'] ?? ''),
        'authority_role' => (string)($ctx['authority_role'] ?? 'app_user'),
        'dashboard_type' => (string)($ctx['dashboard_type'] ?? 'operator'),
        'assigned_apps' => $assignedApps,
        'active_assigned_apps' => $assignedApps,
        'module_visibility' => array_values((array)($ctx['module_visibility'] ?? [])),
        'operator_views' => $operatorViews,
    ];
};

// Serve branding assets (logo uploads) stored outside public root
$router->get('/file/branding', function () {
    $file = trim((string)($_GET['f'] ?? ''));
    // Strict: filename only, no path segments, no traversal
    if ($file === '' || strpos($file, '..') !== false || strpos($file, '/') !== false || strpos($file, '\\') !== false) {
        http_response_code(400);
        exit;
    }
    $fullPath = APP_ROOT . '/storage/branding/' . $file;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit;
    }
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $allowed = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    if (!isset($allowed[$ext])) {
        http_response_code(403);
        exit;
    }
    header('Content-Type: ' . $allowed[$ext]);
    header('Cache-Control: public, max-age=86400');
    readfile($fullPath);
    exit;
});


$router->get('/apps/shell', function () {
    Auth::bootSession();
    if (!Auth::isLoggedIn()) {
        Auth::rememberIntendedUrl('/apps/shell');
        header('Location: /login', true, 302);
        exit;
    }

    $user = Auth::user();
    $ctx = UserAssignmentContext::context()->resolveUserContext($user);
    $username = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($user->username ?? ''),
        'email' => (string)($user->email ?? ''),
    ]);
    $landing = WorkspaceWrapperRegistry::landingPath($ctx, $username);
    header('Location: ' . $landing, true, 302);
    exit;
});

// Report hub: one interface listing every active app report with
// View / CSV / Print / PDF actions (Pass 381). The hub only links;
// each destination route keeps its own route + declared-permission gates.
$router->get('/apps/shell/reports', function () use ($view) {
    Auth::bootSession();
    if (!Auth::isLoggedIn()) {
        Auth::rememberIntendedUrl('/apps/shell/reports');
        header('Location: /login', true, 302);
        exit;
    }
    $user = Auth::user();
    $userArr = is_array($user) ? $user : (array)$user;
    $view->render('shell::reports/hub.php', [
        'reportGroups' => \Apps\Shell\Services\ReportHubService::reports($userArr),
    ]);
    return null;
});

// Report builder (Pass 382 hub + Pass 383 v2): top bar picks sources,
// mode (sections iframes | merged server table) and layout; right sidebar
// carries global + per-source filters; main area shows the composed view
// printable from this one interface. format=pdf streams a server-side
// Dompdf download of the composed HTML (merged rows where providers
// exist; selected-report listing otherwise).
$router->get('/apps/shell/reports/build', function () use ($view) {
    Auth::bootSession();
    if (!Auth::isLoggedIn()) {
        Auth::rememberIntendedUrl('/apps/shell/reports/build');
        header('Location: /login', true, 302);
        exit;
    }
    require_once APP_ROOT . '/apps/Shell/Services/ReportMergeService.php';
    $user = Auth::user();
    $userArr = is_array($user) ? $user : (array)$user;
    $sources = \Apps\Shell\Services\ReportHubService::builderSources($userArr);
    $state = \Apps\Shell\Services\ReportHubService::builderState($_GET, $sources);
    $merged = null;
    if ($state['mode'] === 'merged') {
        $catalogAccessLevel = in_array((string)($_GET['format'] ?? ''), ['csv', 'pdf'], true) ? 'export' : 'view';
        $merged = \Apps\Shell\Services\ReportMergeService::merged(
            $state['selectedKeys'],
            $state['perSourceFilters'],
            $state['globalFilters'],
            $userArr,
            $catalogAccessLevel,
            $state['sort'] ?? null,
            $state['sort_dir'] ?? 'asc'
        );
    }
    if (($_GET['format'] ?? '') === 'csv') {
        if (($state['mode'] ?? '') !== 'merged') {
            $query = $_GET;
            unset($query['format']);
            $query['csv_requires_merged'] = '1';
            header('Location: /apps/shell/reports/build?' . http_build_query($query), true, 302);
            exit;
        }
        $mergedColumns = is_array($merged) ? (array)($merged['columns'] ?? []) : [];
        $exportableKeys = array_values(array_filter(
            array_keys($mergedColumns),
            static fn ($key): bool => $key !== '__source'
        ));
        if ($exportableKeys === []) {
            $query = $_GET;
            unset($query['format']);
            $query['csv_no_data'] = '1';
            header('Location: /apps/shell/reports/build?' . http_build_query($query), true, 302);
            exit;
        }
        $csvSafe = static function (mixed $value): string {
            $text = is_scalar($value) ? (string)$value : '';
            return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'" . $text : $text;
        };
        $stream = fopen('php://temp', 'r+');
        if ($stream !== false) {
            fputcsv($stream, array_values(array_map(static fn (mixed $v): string => $csvSafe($v), array_values($mergedColumns))));
            foreach ((array)($merged['rows'] ?? []) as $csvRow) {
                $cells = [];
                foreach (array_keys($mergedColumns) as $csvKey) {
                    $cells[] = $csvSafe($csvRow[$csvKey] ?? '');
                }
                fputcsv($stream, $cells);
            }
        }
        $csvBody = '';
        if ($stream !== false) {
            rewind($stream);
            $csvBody = (string)stream_get_contents($stream);
            fclose($stream);
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="reports-' . date('Ymd-His') . '.csv"');
        echo $csvBody;
        exit;
    }
    if (($_GET['format'] ?? '') === 'pdf') {
        require_once APP_ROOT . '/app/Core/PdfService.php';
        $pdf = new \App\Core\PdfService();
        if (!$pdf->isReady()) {
            $query = $_GET;
            unset($query['format']);
            $query['pdf_unavailable'] = '1';
            header('Location: /apps/shell/reports/build?' . http_build_query($query), true, 302);
            exit;
        }
        $selectedSources = [];
        foreach ($sources as $sourceRow) {
            if (in_array((string)($sourceRow['report_key'] ?? ''), $state['selectedKeys'], true)) {
                $selectedSources[] = $sourceRow;
            }
        }
        $html = \Apps\Shell\Services\ReportMergeService::pdfHtml($state, $merged, $selectedSources);
        $pdf->stream(
            $pdf->outputFromHtml($html, ['paper' => 'A4', 'orientation' => 'landscape']),
            'reports-' . date('Ymd-His') . '.pdf',
            true
        );
        exit;
    }
    $pdfQuery = $_GET;
    $pdfQuery['format'] = 'pdf';
    $csvQuery = $_GET;
    $csvQuery['format'] = 'csv';
    $view->render('shell::reports/build.php', [
        'builderSources' => $sources,
        'builderState' => $state,
        'merged' => $merged,
        'pdfUrl' => '/apps/shell/reports/build?' . http_build_query($pdfQuery),
        'csvUrl' => '/apps/shell/reports/build?' . http_build_query($csvQuery),
        'pdfUnavailable' => (($_GET['pdf_unavailable'] ?? '') === '1'),
        'csvRequiresMerged' => (($_GET['csv_requires_merged'] ?? '') === '1'),
        'csvNoData' => (($_GET['csv_no_data'] ?? '') === '1'),
    ]);
    return null;
});

// Admin layer: /admin with username passed as $_GET['admin_username'] (set by index.php preprocessor)
$router->get('/admin', function () use ($view) {
    $username = trim((string)($_GET['admin_username'] ?? ''));
    $normalized = WorkspaceWrapperRegistry::normalizeHandle($username);
    Auth::bootSession();

    if (empty($normalized)) {
        if (!Auth::isLoggedIn()) {
            Auth::rememberIntendedUrl('/admin');
            header('Location: /login', true, 302);
            exit;
        }

        $user = Auth::user();
        $resolvedFromSession = WorkspaceWrapperRegistry::handleFromIdentity([
            'username' => (string)($user->username ?? ''),
            'email' => (string)($user->email ?? ''),
        ]);
        if ($resolvedFromSession === '') {
            header('HTTP/1.1 400 Bad Request', true, 400);
            echo '<h1>Bad Request</h1><p>Username is required. Use: /admin/your-username</p>';
            exit;
        }

        $qs = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: /admin/' . rawurlencode($resolvedFromSession) . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }

    // Normalize and redirect if needed
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if ($normalized !== $username) {
        header('Location: /admin/' . rawurlencode($normalized) . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }

    // Admin homes are personalized to the signed-in account. A different handle
    // never selects another user's dashboard; redirect it to the session identity.
    if (Auth::isLoggedIn()) {
        $sessionUser = is_array(Auth::user()) ? Auth::user() : (array)Auth::user();
        $sessionIdentity = [
            'username' => (string)($sessionUser['username'] ?? $sessionUser['user_name'] ?? ''),
            'email' => (string)($sessionUser['email'] ?? $sessionUser['user_email'] ?? ''),
        ];
        if (!WorkspaceWrapperRegistry::matchesIdentityHandle($normalized, $sessionIdentity)) {
            $sessionHandle = WorkspaceWrapperRegistry::handleFromIdentity($sessionIdentity);
            if ($sessionHandle !== '') {
                parse_str($qs, $queryParts);
                unset($queryParts['admin_username']);
                $cleanQuery = http_build_query($queryParts);
                header('Location: /admin/' . rawurlencode($sessionHandle) . ($cleanQuery !== '' ? '?' . $cleanQuery : ''), true, 302);
                exit;
            }
        }
    }

    // Render admin dashboard for the specified user
    AdminLayerService::render($view, $_GET, '/admin/' . $normalized);
    return null;
});

// Legacy /me entrypoint: redirect to /admin/{current_user_handle}
// Legacy /me alias — permanently redirected to /admin/{username}.
// Keep this route indefinitely as a 301 tombstone for old bookmarks, emails,
// and any DB-stored default_landing_page values that still contain '/me'.
// Do NOT emit new /me links from application code — use /admin/{username} or / instead.
$router->get('/me', function () {
    Auth::bootSession();
    if (!Auth::isLoggedIn()) {
        Auth::rememberIntendedUrl('/');
        header('Location: /login', true, 302);
        exit;
    }

    // Legacy /me alias. Route to the correct surface for this user's authority_role.
    // tv_display → /displays/..., platform_admin/app_admin → /admin/{username}, app_user → /u/{username}/...
    // Preserve query string for admin users who bookmark /me?... links.
    $landing = \Apps\Shell\Services\LandingPageService::getLandingOrLogin();
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if ($qs !== '' && str_starts_with($landing, '/admin/')) {
        $landing .= (str_contains($landing, '?') ? '&' : '?') . $qs;
    }
    header('Location: ' . $landing, true, 302);
    exit;
});

// Operator layer: /u with username passed as $_GET['u_username'] (set by index.php preprocessor)
$router->get('/u', function () {
    // Known operator view slugs — bare paths like /u/production land here with the slug
    // misread as a username by the URL preprocessor. Detect and redirect to the correct
    // canonical form: /u/{resolved-username}/{view}.
    static $KNOWN_VIEW_SLUGS = [
        'dashboard', 'work-entry', 'critical', 'recent',
        'parts', 'production', 'demand', 'orders', 'processing', 'preparation',
        'dispatch', 'coverage', 'qc', 'machines', 'assembly', 'materials', 'alerts', 'notifications', 'messages', 'handoff', 'account', 'preferences', 'tasks', 'sbaio', 'data-exchange', 'hospitality', 'procurement', 'impact',
    ];

    $username = trim((string)($_GET['u_username'] ?? ''));
    $normalized = WorkspaceWrapperRegistry::normalizeHandle($username);
    \App\Core\Auth::bootSession();

    // Resolve real session username so we can use it in all branches below.
    $resolveSessionHandle = static function (): string {
        if (!\App\Core\Auth::isLoggedIn()) {
            return '';
        }
        $userArr = is_array(\App\Core\Auth::user()) ? \App\Core\Auth::user() : (array)\App\Core\Auth::user();
        return WorkspaceWrapperRegistry::handleFromIdentity([
            'username' => (string)($userArr['username'] ?? $userArr['user_name'] ?? ''),
            'email'    => (string)($userArr['email']    ?? $userArr['user_email'] ?? ''),
        ]);
    };

    if (empty($normalized)) {
        if (!\App\Core\Auth::isLoggedIn()) {
            \App\Core\Auth::rememberIntendedUrl('/u');
            header('Location: /login', true, 302);
            exit;
        }

        $resolvedFromSession = $resolveSessionHandle();
        if ($resolvedFromSession === '') {
            header('HTTP/1.1 400 Bad Request', true, 400);
            echo '<h1>Bad Request</h1><p>Username is required. Use: /u/your-username</p>';
            exit;
        }

        $qs = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: /u/' . rawurlencode($resolvedFromSession) . '/dashboard' . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }

    // Compatibility redirect: legacy bare /u/{view} paths (no username segment) arrive here
    // with $normalized equal to the view slug. Detect this case and redirect to the canonical
    // /u/{real-username}/{view} form to preserve the intended view.
    if (in_array($normalized, $KNOWN_VIEW_SLUGS, true)) {
        if (!\App\Core\Auth::isLoggedIn()) {
            \App\Core\Auth::rememberIntendedUrl('/u/' . $normalized);
            header('Location: /login', true, 302);
            exit;
        }

        $resolvedFromSession = $resolveSessionHandle();
        if ($resolvedFromSession === '') {
            header('HTTP/1.1 400 Bad Request', true, 400);
            echo '<h1>Bad Request</h1><p>Username is required. Use: /u/your-username/' . htmlspecialchars($normalized) . '</p>';
            exit;
        }

        $qs = $_SERVER['QUERY_STRING'] ?? '';
        // Strip the misread u_username param so it doesn't appear in the redirect QS.
        parse_str($qs, $qsArr);
        unset($qsArr['u_username']);
        $cleanQs = http_build_query($qsArr);
        header('Location: /u/' . rawurlencode($resolvedFromSession) . '/' . rawurlencode($normalized) . ($cleanQs !== '' ? '?' . $cleanQs : ''), true, 302);
        exit;
    }

    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if ($normalized !== $username) {
        header('Location: /u/' . rawurlencode($normalized) . '/dashboard' . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }

    header('Location: /u/' . rawurlencode($normalized) . '/dashboard' . ($qs !== '' ? '?' . $qs : ''), true, 302);
    exit;
});

$operatorRouteTr = static function (string $key, string $fallback, array $params = []): string {
    if (function_exists('t')) {
        $translated = (string)t($key, $params);
        if ($translated !== '' && $translated !== $key) {
            return $translated;
        }
    }

    if ($params === []) {
        return $fallback;
    }

    $replace = [];
    foreach ($params as $paramKey => $paramValue) {
        $replace['{' . $paramKey . '}'] = (string)$paramValue;
    }

    return strtr($fallback, $replace);
};

$resolveOperatorSessionHandle = static function (): string {
    if (!\App\Core\Auth::isLoggedIn()) {
        return '';
    }

    $user = \App\Core\Auth::user();
    $userArr = is_array($user) ? $user : (array)$user;

    return WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($userArr['username'] ?? $userArr['user_name'] ?? ''),
        'email' => (string)($userArr['email'] ?? $userArr['user_email'] ?? ''),
    ]);
};

$buildOperatorCanonicalPath = static function (string $username, string $viewPath): string {
    $path = '/u/' . rawurlencode($username);
    $trimmedViewPath = trim($viewPath, '/');
    if ($trimmedViewPath !== '') {
        $path .= '/' . $trimmedViewPath;
    }

    return $path;
};

$resolveOperatorGetRoute = static function (string $viewPath, string $requiredApp = '', bool $allowContributedFocus = false) use ($operatorRouteTr, $resolveOperatorSessionHandle, $buildOperatorCanonicalPath): array {
    \App\Core\Auth::bootSession();

    $username = trim((string)($_GET['u_username'] ?? ''));
    $normalized = WorkspaceWrapperRegistry::normalizeHandle($username);
    $queryString = (string)($_SERVER['QUERY_STRING'] ?? '');
    $intendedPath = '/u/' . trim($viewPath, '/');

    if ($normalized === '') {
        if (!\App\Core\Auth::isLoggedIn()) {
            \App\Core\Auth::rememberIntendedUrl($intendedPath);
            header('Location: /login', true, 302);
            exit;
        }

        $resolvedFromSession = $resolveOperatorSessionHandle();
        if ($resolvedFromSession === '') {
            header('HTTP/1.1 400 Bad Request', true, 400);
            $title = $operatorRouteTr('common.bad_request', 'Bad Request');
            $message = $operatorRouteTr('operator.route.username_required', 'Username is required. Use: {path}', [
                'path' => '/u/your-username/' . trim($viewPath, '/'),
            ]);
            echo '<h1>' . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($message) . '</p>';
            exit;
        }

        header('Location: ' . $buildOperatorCanonicalPath($resolvedFromSession, $viewPath) . ($queryString !== '' ? '?' . $queryString : ''), true, 302);
        exit;
    }

    if (!\App\Core\Auth::isLoggedIn()) {
        $canonicalPath = $buildOperatorCanonicalPath($normalized, $viewPath);
        \App\Core\Auth::rememberIntendedUrl($canonicalPath . ($queryString !== '' ? '?' . $queryString : ''));
        header('Location: /login', true, 302);
        exit;
    }

    if ($normalized !== $username) {
        header('Location: ' . $buildOperatorCanonicalPath($normalized, $viewPath) . ($queryString !== '' ? '?' . $queryString : ''), true, 302);
        exit;
    }

    // ── Surface routing pipeline ──────────────────────────────────────────────────
    // Step 1: authority class  → surface jail (must precede all other gates)
    // Step 2: account type     → resolved from full ctx inside OperatorLayerService
    // Step 3: app assignment   → explicit DB row gates module-specific routes
    // Steps 4–8: default app, control scope, interaction profile,
    //            operational focus, home surface — resolved inside render()
    // ─────────────────────────────────────────────────────────────────────────────

    // Step 1: authority class — tv_display is jailed to /displays/* before anything else.
    $routeUser    = \App\Core\Auth::user();
    $routeUserArr = is_array($routeUser) ? $routeUser : (array)$routeUser;
    if (strtolower(trim((string)($routeUserArr['authority_role'] ?? ''))) === 'tv_display') {
        $tvHandle = WorkspaceWrapperRegistry::handleFromIdentity([
            'username' => (string)($routeUserArr['username'] ?? $routeUserArr['user_name'] ?? ''),
            'email'    => (string)($routeUserArr['email']    ?? $routeUserArr['user_email'] ?? ''),
        ]);
        header('Location: ' . ($tvHandle !== '' ? '/displays/user/' . rawurlencode($tvHandle) : '/displays'), true, 302);
        exit;
    }

    // Step 2: account type — account_class must match the operator surface class.
    // Admins (platform_operations, platform_security, app_administration) are
    // allowed through because they may legitimately view another user's /u/* workspace.
    // Only tv_display account class is jailed here (authority_role check above already
    // covers this, but verify the assignment row as defense-in-depth).
    $routeUserId = (int)($routeUserArr['id'] ?? 0);
    if ($routeUserId > 0) {
        $accountClassRow = \App\Core\DB::fetchOne(
            'SELECT COALESCE(account_class, \'\') AS account_class FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
            [$routeUserId]
        );
        if (is_array($accountClassRow) && strtolower(trim((string)($accountClassRow['account_class'] ?? ''))) === 'tv_display') {
            $tvHandle2 = WorkspaceWrapperRegistry::handleFromIdentity([
                'username' => (string)($routeUserArr['username'] ?? $routeUserArr['user_name'] ?? ''),
                'email'    => (string)($routeUserArr['email']    ?? $routeUserArr['user_email'] ?? ''),
            ]);
            header('Location: ' . ($tvHandle2 !== '' ? '/displays/user/' . rawurlencode($tvHandle2) : '/displays'), true, 302);
            exit;
        }
    }

    // Step 3: app assignment — requiredApp gate (explicit DB row, no profile merging).
    $routeCtx = UserAssignmentContext::context()->resolveUserContext($routeUserArr);
    if ($requiredApp !== '') {
        $appUser = \App\Core\Auth::user();
        $appUserArr = is_array($appUser) ? $appUser : (array)$appUser;
        $routeCtx = UserAssignmentContext::context()->resolveUserContext($appUserArr);
        $effectiveApps = array_values(array_filter(array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($routeCtx['active_assigned_apps'] ?? $routeCtx['assigned_apps'] ?? [])
        ), static fn (string $value): bool => $value !== ''));
        $isAssigned = in_array(strtolower($requiredApp), $effectiveApps, true);
        if (!$isAssigned) {
            header('Location: ' . $buildOperatorCanonicalPath($normalized, 'dashboard'), true, 302);
            exit;
        }
    }

    $viewUserId = (int)($routeUserArr['id'] ?? 0);
    if ($viewUserId > 0) {
        try {
            $viewRow = \App\Core\DB::fetchOne(
                'SELECT user_id, authority_role, dashboard_type, assigned_apps, module_visibility, display_surfaces, workspace_profile_key, operator_views, me_dashboard_blocks, me_plugin_cards FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
                [$viewUserId]
            );
        } catch (\Throwable) {
            $viewRow = [];
        }
        $allowedViews = is_array($viewRow) ? ResolvedExperienceConsumerService::operatorViews($viewRow) : [];
        $viewToken = strtolower(trim($viewPath, '/'));
        $viewToken = explode('/', $viewToken)[0] ?? $viewToken;
        $viewToken = match ($viewToken) {
            'parts-detail' => 'parts',
            'impact' => 'production',
            'dispatch-detail', 'dispatch-adapter' => 'dispatch',
            'alerts' => 'notifications',
            default => $viewToken,
        };
        if ($viewToken === '') {
            $viewToken = 'dashboard';
        }
        $contributedFocusViews = OperatorSurfaceContributionRegistry::focusViewMap($routeCtx);
        if (!in_array($viewToken, $allowedViews, true) && (!$allowContributedFocus || !isset($contributedFocusViews[$viewToken]))) {
            header('Location: ' . $buildOperatorCanonicalPath($normalized, 'dashboard'), true, 302);
            exit;
        }
    }

    return [
        'username' => $normalized,
        'query_string' => $queryString,
        'canonical_path' => $buildOperatorCanonicalPath($normalized, $viewPath),
    ];
};

$resolveOperatorPostRoute = static function (string $viewPath, bool $rememberIntended = false, string $requiredApp = '') use ($buildOperatorCanonicalPath): array {
    \App\Core\Auth::bootSession();

    $username = trim((string)($_GET['u_username'] ?? ''));
    $normalized = WorkspaceWrapperRegistry::normalizeHandle($username);

    if ($normalized === '' || !\App\Core\Auth::isLoggedIn()) {
        if ($rememberIntended && $normalized !== '') {
            \App\Core\Auth::rememberIntendedUrl($buildOperatorCanonicalPath($normalized, $viewPath));
        }
        header('Location: /login', true, 302);
        exit;
    }

    $user = \App\Core\Auth::user();
    $userArr = is_array($user) ? $user : (array)$user;

    // ── Surface routing pipeline ──────────────────────────────────────────────────
    // Step 1: authority class  → surface jail
    // Step 2: account type     → account_class surface class gate
    // Step 3: app assignment   → requiredApp gate
    // Steps 4–8: resolved inside OperatorLayerService::render()
    // ─────────────────────────────────────────────────────────────────────────────

    // Step 1: authority class.
    if (strtolower(trim((string)($userArr['authority_role'] ?? ''))) === 'tv_display') {
        $tvHandleP = WorkspaceWrapperRegistry::handleFromIdentity([
            'username' => (string)($userArr['username'] ?? $userArr['user_name'] ?? ''),
            'email'    => (string)($userArr['email']    ?? $userArr['user_email'] ?? ''),
        ]);
        header('Location: ' . ($tvHandleP !== '' ? '/displays/user/' . rawurlencode($tvHandleP) : '/displays'), true, 302);
        exit;
    }

    // Step 2: account type — tv_display account class.
    $postUserId = (int)($userArr['id'] ?? 0);
    if ($postUserId > 0) {
        $postAccountRow = \App\Core\DB::fetchOne(
            'SELECT COALESCE(account_class, \'\') AS account_class FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
            [$postUserId]
        );
        if (is_array($postAccountRow) && strtolower(trim((string)($postAccountRow['account_class'] ?? ''))) === 'tv_display') {
            $tvHandleP2 = WorkspaceWrapperRegistry::handleFromIdentity([
                'username' => (string)($userArr['username'] ?? $userArr['user_name'] ?? ''),
                'email'    => (string)($userArr['email']    ?? $userArr['user_email'] ?? ''),
            ]);
            header('Location: ' . ($tvHandleP2 !== '' ? '/displays/user/' . rawurlencode($tvHandleP2) : '/displays'), true, 302);
            exit;
        }
    }

    // Step 3: app assignment — requiredApp gate.
    if ($requiredApp !== '') {
        $routeCtx = UserAssignmentContext::context()->resolveUserContext($userArr);
        $effectiveApps = array_values(array_filter(array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($routeCtx['active_assigned_apps'] ?? $routeCtx['assigned_apps'] ?? [])
        ), static fn (string $value): bool => $value !== ''));
        $isAssigned = in_array(strtolower($requiredApp), $effectiveApps, true);
        if (!$isAssigned) {
            header('Location: ' . $buildOperatorCanonicalPath($normalized, 'dashboard'), true, 302);
            exit;
        }
    }

    $viewUserId = (int)($userArr['id'] ?? 0);
    if ($viewUserId > 0) {
        try {
            $viewRow = \App\Core\DB::fetchOne(
                'SELECT user_id, authority_role, dashboard_type, assigned_apps, module_visibility, display_surfaces, workspace_profile_key, operator_views, me_dashboard_blocks, me_plugin_cards FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
                [$viewUserId]
            );
        } catch (\Throwable) {
            $viewRow = [];
        }
        $allowedViews = is_array($viewRow) ? ResolvedExperienceConsumerService::operatorViews($viewRow) : [];
        $viewToken = strtolower(trim($viewPath, '/'));
        $viewToken = explode('/', $viewToken)[0] ?? $viewToken;
        $viewToken = match ($viewToken) {
            'parts-detail' => 'parts',
            'impact' => 'production',
            'dispatch-detail', 'dispatch-adapter' => 'dispatch',
            'alerts' => 'notifications',
            default => $viewToken,
        };
        if ($viewToken === '') {
            $viewToken = 'dashboard';
        }
        if (!in_array($viewToken, $allowedViews, true)) {
            header('Location: ' . $buildOperatorCanonicalPath($normalized, 'dashboard'), true, 302);
            exit;
        }
    }

    return [
        'username' => $normalized,
        'canonical_path' => $buildOperatorCanonicalPath($normalized, $viewPath),
        'user' => $userArr,
    ];
};

$normalizeOperatorRedirect = static function (string $username, string $fallbackViewPath, string $redirectTo = '') use ($buildOperatorCanonicalPath): string {
    $fallback = $buildOperatorCanonicalPath($username, $fallbackViewPath);
    $candidate = trim($redirectTo);
    if ($candidate === '' || !str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
        return $fallback;
    }

    $allowedPrefix = '/u/' . rawurlencode($username);
    if (!str_starts_with($candidate, $allowedPrefix)) {
        return $fallback;
    }

    return $candidate;
};

$router->get('/u/dashboard', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('dashboard');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'dashboard',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/procurement', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('procurement', 'procurement', true);
    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'procurement',
    ]), $operatorRoute['canonical_path']);
    return null;
});

// ─── Operator layer sub-pages ────────────────────────────────────────────────

$router->get('/u/work-entry', function () use ($resolveOperatorGetRoute, $buildEmbeddedOperatorFragmentContext) {
    $operatorRoute = $resolveOperatorGetRoute('work-entry');
    $normalized = $operatorRoute['username'];

    // Embedded mode is used by the /u dashboard section iframe.
    if ((string)($_GET['embedded'] ?? '') === '1') {
        $user = \App\Core\Auth::user();
        \Apps\Shell\Composers\WorkEntryComposer::render($normalized, $buildEmbeddedOperatorFragmentContext($user), $_GET);
        return null;
    }

    // Default: render inside /u wrapper container.
    OperatorLayerService::render($normalized, array_merge($_GET, [
        'focus' => 'work-entry',
    ]), $operatorRoute['canonical_path']);
    return null;

});

$router->get('/u/data-exchange', function () use ($resolveOperatorGetRoute, $buildEmbeddedOperatorFragmentContext) {
    $operatorRoute = $resolveOperatorGetRoute('data-exchange');
    $normalized = $operatorRoute['username'];

    if ((string)($_GET['embedded'] ?? '') === '1') {
        $user = \App\Core\Auth::user();
        \Apps\Shell\Composers\DataExchangeComposer::renderFragment($normalized, $buildEmbeddedOperatorFragmentContext($user), $_GET);
        return null;
    }

    OperatorLayerService::render($normalized, array_merge($_GET, [
        'focus' => 'data-exchange',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/data-exchange/import', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('data-exchange');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'data-exchange', (string)($_POST['redirect_to'] ?? ''));
    $dxTr = static function (string $key, string $fallback, array $params = []): string {
        if (function_exists('t')) {
            $translated = (string)t($key, $params);
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        if ($params === []) {
            return $fallback;
        }
        $replace = [];
        foreach ($params as $paramKey => $paramValue) {
            $replace['{' . $paramKey . '}'] = (string)$paramValue;
        }
        return strtr($fallback, $replace);
    };

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $user = \App\Core\Auth::user();
        $ctx = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext($user);
        $adapterKey = strtolower(trim((string)($_POST['adapter'] ?? '')));
        $definition = \Apps\Shell\Services\DataExchangeService::findDefinition($ctx, $adapterKey);
        if (!is_array($definition)) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.adapter_unavailable', 'Adapter is not available in your workspace context.'));
        }
        if (empty($definition['supports_import'])) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.import_disabled', 'Import is not enabled for this adapter.'));
        }

        $result = \Apps\Shell\Services\DataExchangeService::processImportUpload($definition, (array)($_FILES['import_file'] ?? []));
        if (!$result['ok']) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.import_rejected', 'Import rejected: {error}', [
                'error' => (string)($result['error'] ?? 'unknown'),
            ]));
        }

        $execution = \Apps\Shell\Services\DataExchangeService::executeImportFromFile($definition, (string)($result['stored_path'] ?? ''));
        if (!$execution['ok']) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.execution_failed', 'Import execution failed: {error}', [
                'error' => (string)($execution['error'] ?? 'unknown'),
            ]));
        }

        $userId = (int)(is_array($user) ? ($user['id'] ?? 0) : ($user->id ?? 0));
        \Apps\Shell\Services\DataExchangeService::logAudit($userId, 'import', $definition, [
            'file_name' => (string)($result['file_name'] ?? ''),
            'row_count' => (int)($result['row_count'] ?? 0),
            'stored_path' => (string)($result['stored_path'] ?? ''),
            'execution_mode' => (string)($execution['mode'] ?? ''),
            'processed_rows' => (int)($execution['processed_rows'] ?? 0),
            'inserted_rows' => (int)($execution['inserted_rows'] ?? 0),
            'skipped_rows' => (int)($execution['skipped_rows'] ?? 0),
        ]);

        if (($execution['mode'] ?? '') === 'queued') {
            $jobId = \Apps\Shell\Services\DataExchangeService::enqueueImportJob(
                $definition,
                $userId,
                (string)($result['file_name'] ?? ''),
                (string)($result['stored_path'] ?? ''),
                (int)($result['row_count'] ?? 0),
                (array)($result['header'] ?? [])
            );
            $_SESSION['operator_data_exchange_flash_ok'] = $dxTr(
                'operator.data_exchange.flash.import_queued',
                'Import staged and queued for approval. Job #{job_id}, rows: {rows}',
                [
                    'job_id' => (string)$jobId,
                    'rows' => (string)((int)($result['row_count'] ?? 0)),
                ]
            );
        } else {
            $_SESSION['operator_data_exchange_flash_ok'] = $dxTr(
                'operator.data_exchange.flash.import_applied',
                'Import applied. Inserted: {inserted}, skipped: {skipped}',
                [
                    'inserted' => (string)((int)($execution['inserted_rows'] ?? 0)),
                    'skipped' => (string)((int)($execution['skipped_rows'] ?? 0)),
                ]
            );
        }
    } catch (\Throwable $e) {
        $_SESSION['operator_data_exchange_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/data-exchange/job/approve', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('data-exchange');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'data-exchange', (string)($_POST['redirect_to'] ?? ''));
    $dxTr = static function (string $key, string $fallback, array $params = []): string {
        if (function_exists('t')) {
            $translated = (string)t($key, $params);
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        if ($params === []) {
            return $fallback;
        }
        $replace = [];
        foreach ($params as $paramKey => $paramValue) {
            $replace['{' . $paramKey . '}'] = (string)$paramValue;
        }
        return strtr($fallback, $replace);
    };

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $user = \App\Core\Auth::user();
        $userArr = is_array($user) ? $user : (array)$user;
        $authorityRole = strtolower(trim((string)($userArr['authority_role'] ?? '')));
        if (!in_array($authorityRole, ['platform_admin', 'app_admin'], true)) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.approval_forbidden', 'Only admin roles can approve queued import jobs.'));
        }

        $jobId = (int)($_POST['job_id'] ?? 0);
        if ($jobId <= 0) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.invalid_job', 'Invalid job selected.'));
        }

        $userId = (int)($userArr['id'] ?? 0);
        $ctx = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext($user);
        $result = \Apps\Shell\Services\DataExchangeService::approveQueuedJob($jobId, $userId, $ctx);
        if (!$result['ok']) {
            throw new \RuntimeException($dxTr('operator.data_exchange.error.job_approval_failed', 'Job approval failed: {error}', [
                'error' => (string)($result['error'] ?? 'unknown'),
            ]));
        }

        $execution = (array)($result['execution'] ?? []);
        $definition = [
            'key' => (string)($execution['adapter_key'] ?? ''),
            'app_key' => (string)($execution['app_key'] ?? ''),
            'module_key' => (string)($execution['module_key'] ?? ''),
            'title' => (string)($execution['title'] ?? ''),
        ];
        \Apps\Shell\Services\DataExchangeService::logAudit($userId, 'approve', $definition, [
            'job_id' => $jobId,
            'mode' => (string)($result['status'] ?? ''),
            'execution' => $execution,
        ]);
        $_SESSION['operator_data_exchange_flash_ok'] = $dxTr(
            'operator.data_exchange.flash.job_approved',
            'Job approved and applied. Inserted: {inserted}, skipped: {skipped}',
            [
                'inserted' => (string)((int)($execution['inserted_rows'] ?? 0)),
                'skipped' => (string)((int)($execution['skipped_rows'] ?? 0)),
            ]
        );
    } catch (\Throwable $e) {
        $_SESSION['operator_data_exchange_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->get('/u/data-exchange/export-template', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('data-exchange/export-template');
    $dxTr = static function (string $key, string $fallback, array $params = []): string {
        if (function_exists('t')) {
            $translated = (string)t($key, $params);
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        if ($params === []) {
            return $fallback;
        }
        $replace = [];
        foreach ($params as $paramKey => $paramValue) {
            $replace['{' . $paramKey . '}'] = (string)$paramValue;
        }
        return strtr($fallback, $replace);
    };

    $user = \App\Core\Auth::user();
    $ctx = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext($user);
    $adapterKey = strtolower(trim((string)($_GET['adapter'] ?? '')));
    $definition = \Apps\Shell\Services\DataExchangeService::findDefinition($ctx, $adapterKey);
    if (!is_array($definition) || empty($definition['supports_export'])) {
        http_response_code(404);
        echo htmlspecialchars($dxTr('operator.data_exchange.error.export_unavailable', 'Export template not available.'));
        exit;
    }

    $content = \Apps\Shell\Services\DataExchangeService::buildExportTemplateCsv($definition);
    $fileName = trim((string)($definition['template_name'] ?? 'data_exchange_template.csv'));
    if ($fileName === '') {
        $fileName = 'data_exchange_template.csv';
    }

    $userId = (int)(is_array($user) ? ($user['id'] ?? 0) : ($user->id ?? 0));
    \Apps\Shell\Services\DataExchangeService::logAudit($userId, 'export', $definition, [
        'template_name' => $fileName,
    ]);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Cache-Control: no-store');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $fileName) . '"');
    echo $content;
    exit;
});

$router->get('/u/critical', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('critical');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'critical',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/recent', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('recent');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'recent',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/parts', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('parts');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'parts',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/production', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('production', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'production',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/production/plan/status', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $rawPlanId = $_POST['plan_id'] ?? null;
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $planId = ProductionOperationService::normalizeOperatorId($rawPlanId);
        $newStatus = trim((string)($_POST['new_status'] ?? ''));
        $action = strtolower(trim((string)($_POST['action'] ?? '')));
        // Explicit governance action (submit) is distinct from operational
        // status targets; a crafted new_status=Planned cannot invoke it.
        if ($action === 'submit') {
            if ($planId === null) {
                throw new \RuntimeException($operatorRouteTr('operator.production.error.invalid_status', 'Invalid plan or status.'));
            }
            ProductionOperationService::applyOperatorMutation($planId, 'submit', $operatorRoute['user']);
        } elseif ($planId === null || !in_array($newStatus, ['InProgress', 'Completed', 'Cancelled', 'Hold', 'Resume'], true)) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.invalid_status', 'Invalid plan or status.'));
        } else {
            $reason = trim((string)($_POST['reason'] ?? ''));
            if (($newStatus === 'Cancelled' || $newStatus === 'Hold') && $reason === '') {
                throw new \RuntimeException($operatorRouteTr('operator.production.error.invalid_status', 'Invalid plan or status.'));
            }
            // Stale-submission guard (Pass 248): forms carry the status
            // they were rendered with; a mismatch means the plan moved.
            $expectedStatus = trim((string)($_POST['expected_status'] ?? ''));
            if ($expectedStatus !== '') {
                $currentRow = \App\Core\DB::fetchOne('SELECT status FROM production_plans WHERE id = ? LIMIT 1', [$planId]) ?: [];
                if (strtolower(trim((string)($currentRow['status'] ?? ''))) !== strtolower($expectedStatus)) {
                    throw new \RuntimeException($operatorRouteTr('operator.production.error.invalid_status', 'Invalid plan or status.'));
                }
            }
            ProductionOperationService::applyOperatorMutation($planId, $newStatus, $operatorRoute['user'], $reason);
        }

        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.status_updated', 'Status updated.');
    } catch (\Throwable $e) {
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.status_update', 'Unable to update this production plan.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/production/plan/edit', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $rawPlanId = $_POST['plan_id'] ?? null;
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $planId = ProductionOperationService::normalizeOperatorId($rawPlanId);
        if ($planId === null) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.invalid_status', 'Invalid plan or status.'));
        }

        ProductionOperationService::updateOperatorDraftPlan($planId, [
            'plan_date' => $_POST['plan_date'] ?? null,
            'planned_qty' => $_POST['planned_qty'] ?? null,
            'machine_id' => $_POST['machine_id'] ?? null,
            'notes' => $_POST['notes'] ?? null,
        ], $operatorRoute['user']);

        unset($_SESSION['operator_plan_edit_old']);
        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.updated', 'Production plan updated.');
    } catch (\Throwable $e) {
        $_SESSION['operator_plan_edit_old'] = [
            'plan_id' => is_scalar($rawPlanId) ? (string)$rawPlanId : '',
            'plan_date' => is_scalar($_POST['plan_date'] ?? null) ? (string)$_POST['plan_date'] : '',
            'planned_qty' => is_scalar($_POST['planned_qty'] ?? null) ? (string)$_POST['planned_qty'] : '',
            'machine_id' => is_scalar($_POST['machine_id'] ?? null) ? (string)$_POST['machine_id'] : '',
            'notes' => is_scalar($_POST['notes'] ?? null) ? (string)$_POST['notes'] : '',
        ];
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr((string)$e->getMessage(), 'Unable to update this production plan.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/production/plan/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $rawPlanDate = $_POST['plan_date'] ?? date('Y-m-d');
    $planDate = is_scalar($rawPlanDate) ? trim((string)$rawPlanDate) : '';
    $rawMachineId = $_POST['machine_id'] ?? null;
    $rawProductId = $_POST['product_id'] ?? null;
    $rawMoldId = $_POST['mold_id'] ?? null;
    $rawRevisionId = $_POST['mold_revision_id'] ?? null;

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/production');

        $machineId = ProductionOperationService::normalizeOperatorId($rawMachineId);
        $productId = ProductionOperationService::normalizeOperatorId($rawProductId);
        $moldId = ProductionOperationService::normalizeOperatorId($rawMoldId);
        $revisionId = ProductionOperationService::normalizeOperatorId($rawRevisionId);
        // Presence is decided on the raw value: arrays and whitespace must
        // not collapse to null and fall back to ordinary-plan creation.
        $moldGiven = $rawMoldId !== null && $rawMoldId !== '';
        $revisionGiven = $rawRevisionId !== null && $rawRevisionId !== '';
        if (($moldGiven || $revisionGiven) && ($moldId === null || $revisionId === null)) {
            throw new \RuntimeException('operator.production.error.revision_incomplete');
        }
        $plannedQty = ProductionOperationService::normalizeOperatorQuantity($_POST['planned_qty'] ?? null);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) || $machineId === null || $productId === null || $plannedQty === null || $plannedQty <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.required', 'Plan date, machine, part, and planned quantity are required.'));
        }

        $user = $operatorRoute['user'];
        $createdPlanId = ProductionOperationService::createOperatorPlan([
            'plan_date' => $planDate,
            'machine_id' => $machineId,
            'product_id' => $productId,
            'mold_id' => $rawMoldId,
            'mold_revision_id' => $rawRevisionId,
            'planned_qty' => $plannedQty,
            'sequence_no' => ProductionOperationService::normalizeOperatorId($_POST['sequence_no'] ?? null),
            'runtime' => isset($_POST['runtime']) && is_numeric($_POST['runtime']) && (float)$_POST['runtime'] > 0 ? (float)$_POST['runtime'] : null,
            'notes' => (string)($_POST['notes'] ?? ''),
            'added_by' => trim((string)($user['email'] ?? $user['username'] ?? 'operator')),
        ], $user);

        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.created', 'Production plan created.');
    } catch (\Throwable $e) {
        $_SESSION['operator_production_flash_err'] = $e->getMessage();
    }

    $redirectTarget = '/u/' . rawurlencode($normalized) . '/production?focus=production&production_date=' . rawurlencode($planDate);
    if (($createdPlanId ?? 0) > 0) {
        $redirectTarget .= '&production_plan_id=' . $createdPlanId;
    }
    header('Location: ' . $redirectTarget, true, 302);
    exit;
});

$router->post('/u/stock-transfers/draft', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $user = $operatorRoute['user'];
        if (!\App\Core\AclPolicy::can('manufacturing.stock_transfer.create', $user)) {
            throw new \RuntimeException($operatorRouteTr('operator.production.transfer.error_forbidden', 'You are not authorized to create stock transfer drafts.'));
        }

        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        // Trusted session actor only (Pass 485): product/quantity/locations
        // are the sole accepted inputs; actor and organization authority
        // are never taken from request parameters. Draft creation only —
        // posting and reversal remain on the admin surfaces.
        \Plugins\Ledger\Services\StockTransferService::createDraft([
            'product_id' => (int)($_POST['product_id'] ?? 0),
            'qty' => (float)($_POST['qty'] ?? 0),
            'from_location_id' => trim((string)($_POST['from_location_id'] ?? '')),
            'to_location_id' => (int)($_POST['to_location_id'] ?? 0),
            'reference_no' => trim((string)($_POST['reference_no'] ?? '')),
        ], $user);

        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.transfer.flash_created', 'Stock transfer draft created. Postings are handled by an administrator.');
    } catch (\Throwable $e) {
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.transfer.error_failed', 'Unable to create this stock transfer draft.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/coverage/draft-plan', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('coverage', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $coverageUrl = '/u/' . rawurlencode($normalized) . '/coverage';

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $coverageUrl);
        $user = $operatorRoute['user'];
        // Single-use submission token: rejects accidental resubmission of
        // the same rendered form while permitting legitimate new intentions
        // from a freshly rendered form.
        if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
            (string)($_POST['submission_token'] ?? ''),
            null,
            \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_COVERAGE_DRAFT
        )) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.create_failed', 'Unable to create this draft plan.'));
        }
        // Reuse the ordinary /u production-plan creation authority: coverage
        // visibility alone does not grant recovery-draft creation.
        $coverageProductId = ProductionOperationService::normalizeOperatorId($_POST['product_id'] ?? null);
        if ($coverageProductId !== null) {
            $coverageMachineId = \Apps\Manufacturing\Controllers\ProductionPlansController::resolveCoverageDraftMachineId($coverageProductId);
            if ($coverageMachineId > 0) {
                $coverageDecision = ProductionOperationService::authorizeOperatorCreate($coverageMachineId, $coverageProductId, $user);
                if (!($coverageDecision['allowed'] ?? false)) {
                    $coverageReason = (string)($coverageDecision['reason'] ?? '');
                    throw new \RuntimeException($operatorRouteTr(match ($coverageReason) {
                        'operator_production_unauthorized' => 'operator.production.error.unauthorized',
                        'operator_production_record_denied' => 'operator.production.error.record_denied',
                        'operator_production_record_missing' => 'operator.production.error.record_missing',
                        'operator_production_organization_denied' => 'operator.production.error.organization_denied',
                        default => 'operator.production.error.create_failed',
                    }, 'Unable to create this draft plan.'));
                }
            }
        }
        $coverageDraftId = \Apps\Manufacturing\Controllers\ProductionPlansController::createCoverageDraft([
            'product_id' => $_POST['product_id'] ?? null,
            'daily_order_id' => $_POST['daily_order_id'] ?? null,
            'shortage_qty' => $_POST['shortage_qty'] ?? null,
            'required_date' => $_POST['required_date'] ?? null,
            'plan_type' => $_POST['plan_type'] ?? null,
            'reference_doctype' => $_POST['reference_doctype'] ?? null,
            'reference_name' => $_POST['reference_name'] ?? null,
        ], $user);
        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.created', 'Production plan created.');
        // Continuity: hand the actual persisted plan identity to the next
        // coverage render (server-side session only; never client-supplied).
        if ($coverageDraftId > 0) {
            $_SESSION['operator_coverage_created_plan_id'] = $coverageDraftId;
        }
    } catch (\Throwable $e) {
        $_SESSION['operator_production_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $coverageUrl, true, 302);
    exit;
});

$router->post('/u/production/plan/record', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    $recordOld = [
        'production_plan_id' => is_scalar($_POST['production_plan_id'] ?? null) ? (string)$_POST['production_plan_id'] : '',
        'submission_identity' => is_scalar($_POST['submission_identity'] ?? null) ? trim((string)$_POST['submission_identity']) : '',
        'production_date' => is_scalar($_POST['production_date'] ?? null) ? (string)$_POST['production_date'] : '',
        'shift' => is_scalar($_POST['shift'] ?? null) ? (string)$_POST['shift'] : '',
        'produced_qty' => is_scalar($_POST['produced_qty'] ?? null) ? (string)$_POST['produced_qty'] : '',
        'rejected_qty' => is_scalar($_POST['rejected_qty'] ?? null) ? (string)$_POST['rejected_qty'] : '',
        'notes' => is_scalar($_POST['notes'] ?? null) ? (string)$_POST['notes'] : '',
        'setup_minutes' => is_scalar($_POST['setup_minutes'] ?? null) ? (string)$_POST['setup_minutes'] : '',
        'changeover_minutes' => is_scalar($_POST['changeover_minutes'] ?? null) ? (string)$_POST['changeover_minutes'] : '',
        'downtime_minutes' => is_scalar($_POST['downtime_minutes'] ?? null) ? (string)$_POST['downtime_minutes'] : '',
    ];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $outcome = ProductionOperationService::recordOperatorProductionEntry($_POST, $operatorRoute['user']);

        if (($outcome['post_commit_error'] ?? null) !== null) {
            $_SESSION['operator_production_old'] = $recordOld;
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.recording_partial', 'Production was recorded, but a follow-up step failed. Please review before recording again.');
        } elseif ($outcome['state'] === 'replayed') {
            unset($_SESSION['operator_production_old']);
            $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.record_replayed', 'This submission was already recorded.');
        } else {
            unset($_SESSION['operator_production_old']);
            $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.recorded', 'Production recorded.');
            if (($outcome['coverage_error'] ?? null) !== null) {
                $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.recording_partial', 'Production was recorded, but a follow-up step failed. Please review before recording again.');
            }
        }
    } catch (\Throwable $e) {
        $_SESSION['operator_production_old'] = $recordOld;
        $recordingErrorKey = match ($e->getMessage()) {
            'operator_recording_invalid_date' => 'operator.production.error.recording_invalid_date',
            'operator_recording_invalid_plan' => 'operator.production.error.recording_invalid_plan',
            'operator_recording_unauthorized' => 'operator.production.error.recording_unauthorized',
            'operator_recording_not_member' => 'operator.production.error.recording_not_member',
            'operator_recording_machine_not_assigned' => 'operator.production.error.recording_machine_not_assigned',
            'operator_recording_product_not_assigned' => 'operator.production.error.recording_product_not_assigned',
            default => 'operator.production.error.recording',
        };
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr($recordingErrorKey, 'Unable to record production output.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/production/entry/lifecycle', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $redirect = '/u/' . rawurlencode($operatorRoute['username']) . '/production?focus=production';
    if (trim((string)($_POST['redirect_to'] ?? '')) !== '') {
        $redirect = $normalizeOperatorRedirect($operatorRoute['username'], 'production', (string)$_POST['redirect_to']);
    }
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($operatorRoute['user']);
        \Plugins\ProductionEntries\Controllers\ProductionEntriesController::lifecycleAction(
            $_POST,
            is_array($scope) ? $scope : ['denied' => true],
            $redirect
        );
    } catch (\Throwable) {
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.entry_lifecycle', 'Unable to update production entry status.');
        header('Location: ' . $redirect, true, 302);
        exit;
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

// Confined quantity correction for unposted production entries
// (Pass 244): Draft/Open only; Posted/Cancelled stay terminal
// (corrections via compensating entries per Owner Decision A3).
// The transactional update path re-checks scope + ledger resync.
$router->post('/u/production/entry/update', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $redirect = '/u/' . rawurlencode($operatorRoute['username']) . '/production?focus=production';
    if (trim((string)($_POST['redirect_to'] ?? '')) !== '') {
        $redirect = $normalizeOperatorRedirect($operatorRoute['username'], 'production', (string)$_POST['redirect_to']);
    }
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $entryId = (int)($_POST['id'] ?? 0);
        $producedQty = (float)($_POST['produced_qty'] ?? 0);
        $rejectedQty = (float)($_POST['rejected_qty'] ?? 0);
        if ($entryId <= 0 || $producedQty < 0 || $rejectedQty < 0 || $rejectedQty > $producedQty) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.recording', 'Unable to record production output.'));
        }
        $entryRow = \App\Core\DB::fetchOne('SELECT status FROM production_entries WHERE id = ? LIMIT 1', [$entryId]);
        $entryStatus = is_array($entryRow) ? trim((string)($entryRow['status'] ?? '')) : '';
        if (!in_array(strtolower($entryStatus), ['draft', 'open'], true)) {
            throw new \RuntimeException($operatorRouteTr('operator.production.error.entry_lifecycle', 'Unable to update production entry status.'));
        }
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($operatorRoute['user']);
        \Plugins\ProductionEntries\Controllers\ProductionEntriesController::update(
            $_POST,
            is_array($scope) ? $scope : ['denied' => true],
            $redirect
        );
    } catch (\Throwable $e) {
        $_SESSION['operator_production_flash_err'] = $e->getMessage() !== '' ? $e->getMessage() : $operatorRouteTr('operator.production.error.entry_lifecycle', 'Unable to update production entry status.');
        header('Location: ' . $redirect, true, 302);
        exit;
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->post('/u/production/qc/record', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    $qcOld = [
        'qc_plan_id' => is_scalar($_POST['qc_plan_id'] ?? null) ? (string)$_POST['qc_plan_id'] : '',
        'production_entry_id' => is_scalar($_POST['production_entry_id'] ?? null) ? (string)$_POST['production_entry_id'] : '',
        'qc_type' => is_scalar($_POST['qc_type'] ?? null) ? (string)$_POST['qc_type'] : '',
        'checked_qty' => is_scalar($_POST['checked_qty'] ?? null) ? (string)$_POST['checked_qty'] : '',
        'pass_qty' => is_scalar($_POST['pass_qty'] ?? null) ? (string)$_POST['pass_qty'] : '',
        'fail_qty' => is_scalar($_POST['fail_qty'] ?? null) ? (string)$_POST['fail_qty'] : '',
        'remarks' => is_scalar($_POST['remarks'] ?? null) ? (string)$_POST['remarks'] : '',
    ];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        // Single-use submission identity: consume before any QC/ledger
        // mutation. The session file lock serializes same-session replays.
        require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';
        if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume((string)($_POST['submission_token'] ?? ''))) {
            $_SESSION['operator_qc_old'] = $qcOld;
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.qc_replay', 'This inspection form was already submitted or has expired. Reopen the form and try again.');
            header('Location: ' . $redirectTo, true, 302);
            exit;
        }

        $outcome = \Apps\Manufacturing\Services\ProcessingOperationService::recordOperatorQcInspection($_POST, $operatorRoute['user']);

        if (($outcome['post_commit_error'] ?? null) !== null) {
            $_SESSION['operator_qc_old'] = $qcOld;
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.qc_recording_partial', 'Inspection was recorded, but a follow-up step failed. Please review before recording again.');
        } else {
            unset($_SESSION['operator_qc_old']);
            $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.qc_recorded', 'Inspection recorded.');
            if (($outcome['coverage_error'] ?? null) !== null) {
                $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.qc_recording_partial', 'Inspection was recorded, but a follow-up step failed. Please review before recording again.');
            }
        }
    } catch (\Throwable $e) {
        $_SESSION['operator_qc_old'] = $qcOld;
        $qcRecordingErrorKey = match ($e->getMessage()) {
            'operator_qc_recording_invalid_entry' => 'operator.production.error.qc_recording_invalid_entry',
            'operator_qc_recording_unauthorized' => 'operator.production.error.qc_recording_unauthorized',
            'operator_qc_recording_evidence_denied' => 'operator.production.error.qc_recording_evidence_denied',
            'operator_qc_recording_cancelled' => 'operator.production.error.qc_recording_cancelled',
            'operator_qc_recording_lifecycle_ineligible' => 'operator.production.error.qc_recording_lifecycle_ineligible',
            'operator_qc_recording_product_not_assigned' => 'operator.production.error.qc_recording_product_not_assigned',
            'operator_qc_recording_machine_not_assigned' => 'operator.production.error.qc_recording_machine_not_assigned',
            'operator_qc_recording_not_member' => 'operator.production.error.qc_recording_not_member',
            'operator_qc_plan_invalid' => 'operator.production.error.qc_recording_plan_invalid',
            'operator_qc_plan_not_found' => 'operator.production.error.qc_recording_plan_not_found',
            'operator_qc_plan_mismatch' => 'operator.production.error.qc_recording_plan_mismatch',
            'operator_qc_plan_ineligible' => 'operator.production.error.qc_recording_plan_ineligible',
            default => 'operator.production.error.qc_recording',
        };
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr($qcRecordingErrorKey, 'Unable to record inspection.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/production/qc/approval-action', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    $qcApprovalOld = [
        'qc_entry_id' => is_scalar($_POST['qc_entry_id'] ?? null) ? (string)$_POST['qc_entry_id'] : '',
        'production_entry_id' => is_scalar($_POST['production_entry_id'] ?? null) ? (string)$_POST['production_entry_id'] : '',
        'action' => is_scalar($_POST['action'] ?? null) ? (string)$_POST['action'] : '',
        'reason' => is_scalar($_POST['reason'] ?? null) ? (string)$_POST['reason'] : '',
        'note' => is_scalar($_POST['note'] ?? null) ? (string)$_POST['note'] : '',
    ];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $outcome = \Apps\Manufacturing\Services\ProcessingOperationService::approveOperatorQcInspection($_POST, $operatorRoute['user']);

        unset($_SESSION['operator_qc_approval_old']);
        $appliedAction = (string)($outcome['requested_action'] ?? $outcome['action'] ?? '');
        $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.qc_approval.applied', 'Inspection governance updated:')
            . ' ' . $operatorRouteTr('operator.production.qc_approval.action.' . $appliedAction, ucfirst(str_replace('_', ' ', $appliedAction))) . '.';
    } catch (\Throwable $e) {
        $_SESSION['operator_qc_approval_old'] = $qcApprovalOld;
        $deniedReasons = [
            'operator_qc_approval_unauthorized',
            'operator_qc_approval_evidence_denied',
            'operator_qc_approval_action_denied',
            'operator_qc_approval_not_member',
            'operator_qc_approval_product_not_assigned',
            'operator_qc_approval_machine_not_assigned',
        ];
        $invalidReasons = ['operator_qc_approval_invalid', 'operator_qc_approval_unlinked'];
        if (in_array($e->getMessage(), $deniedReasons, true)) {
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.qc_approval.denied', 'You are not authorized to apply this governance action.');
        } elseif (in_array($e->getMessage(), $invalidReasons, true)) {
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.qc_approval.invalid', 'This governance request is invalid.');
        } else {
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.qc_approval.failed', 'Unable to update inspection governance.');
        }
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/production/disposition/record', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('production', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = $normalizeOperatorRedirect($normalized, 'production', (string)($_POST['redirect_to'] ?? ''));

    $dispositionOld = [
        'production_entry_id' => is_scalar($_POST['production_entry_id'] ?? null) ? (string)$_POST['production_entry_id'] : '',
        'disposition' => is_scalar($_POST['disposition'] ?? null) ? (string)$_POST['disposition'] : '',
        'quantity' => is_scalar($_POST['quantity'] ?? null) ? (string)$_POST['quantity'] : '',
        'reason_code' => is_scalar($_POST['reason_code'] ?? null) ? (string)$_POST['reason_code'] : '',
        'qc_entry_id' => is_scalar($_POST['qc_entry_id'] ?? null) ? (string)$_POST['qc_entry_id'] : '',
        'note' => is_scalar($_POST['note'] ?? null) ? (string)$_POST['note'] : '',
    ];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $outcome = \Apps\Manufacturing\Services\ProductionOperationService::recordOperatorDisposition($_POST, $operatorRoute['user']);

        if (($outcome['state'] ?? '') === 'recorded') {
            unset($_SESSION['operator_disposition_old']);
            $_SESSION['operator_production_flash_ok'] = $operatorRouteTr('operator.production.flash.disposition_recorded', 'Disposition recorded.');
        } else {
            $_SESSION['operator_disposition_old'] = $dispositionOld;
            $_SESSION['operator_production_flash_err'] = $operatorRouteTr(
                ($outcome['reason'] ?? '') === 'disposition_exceeds_rejected_quantity'
                    ? 'operator.production.error.disposition_exceeded'
                    : 'operator.production.error.disposition_failed',
                ($outcome['reason'] ?? '') === 'disposition_exceeds_rejected_quantity'
                    ? 'Quantity exceeds the remaining rejected quantity.'
                    : 'Unable to record disposition.'
            );
        }
    } catch (\Throwable) {
        $_SESSION['operator_disposition_old'] = $dispositionOld;
        $_SESSION['operator_production_flash_err'] = $operatorRouteTr('operator.production.error.disposition_failed', 'Unable to record disposition.');
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->get('/u/processing', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('processing', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'processing',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/fulfillment', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('fulfillment', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'fulfillment',
    ]), $operatorRoute['canonical_path']);
    return null;
});

// Legacy aliases — redirect to unified fulfillment page
$router->get('/u/preparation', function () use ($resolveOperatorGetRoute, $buildOperatorCanonicalPath) {
    $operatorRoute = $resolveOperatorGetRoute('preparation', 'manufacturing');
    $qs = $operatorRoute['query_string'];

    header('Location: ' . $buildOperatorCanonicalPath($operatorRoute['username'], 'fulfillment') . ($qs !== '' ? '?' . $qs : ''), true, 302);
    exit;
});

$router->get('/u/dispatch', function () use ($resolveOperatorGetRoute, $buildOperatorCanonicalPath) {
    $operatorRoute = $resolveOperatorGetRoute('dispatch', 'manufacturing');
    $qs = $operatorRoute['query_string'];

    header('Location: ' . $buildOperatorCanonicalPath($operatorRoute['username'], 'fulfillment') . '?tab=dispatch' . ($qs !== '' ? '&' . $qs : ''), true, 302);
    exit;
});

$router->get('/u/dispatch/detail', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('dispatch/detail', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'dispatch-detail',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/coverage', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('coverage', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'coverage',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/demand', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('demand', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'demand',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/orders', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('orders', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'orders',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/qc', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('qc', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'qc',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/machines', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('machines', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'machines',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/assembly', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('assembly', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'assembly',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/impact', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('impact', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'impact',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/materials', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('materials', 'manufacturing');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'materials',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/sbaio', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('sbaio', 'sbaio');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'sbaio',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->get('/u/hospitality', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('hospitality', 'hospitality');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'hospitality',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/hospitality/reservations/create', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Operator mutations are self-workspace only; admin inspection of another
    // user's workspace does not confer cross-user mutation authority.
    $authenticatedHandleRc = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleRc === '' || !hash_equals($authenticatedHandleRc, (string)$operatorRoute['username'])) {
        $safeHandleRc = $authenticatedHandleRc !== '' ? $authenticatedHandleRc : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleRc) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::reservationCreate($operatorRoute);
    return null;
});

$router->post('/u/hospitality/housekeeping/status', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Operator mutations are self-workspace only: the requested /u/{username}
    // must belong to the authenticated user. Privileged admin inspection of
    // another user's workspace does not confer cross-user mutation authority;
    // admins use the Hospitality admin surface for other-user changes.
    $authenticatedHandle = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandle === '' || !hash_equals($authenticatedHandle, (string)$operatorRoute['username'])) {
        $safeHandle = $authenticatedHandle !== '' ? $authenticatedHandle : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandle) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::housekeepingStatus($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/check-in', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Same self-workspace rule as the Housekeeping action: mutation executes only
    // for the authenticated user's own handle; admin inspection of another user's
    // workspace confers no cross-user operator mutation authority.
    $authenticatedHandleFc = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleFc === '' || !hash_equals($authenticatedHandleFc, (string)$operatorRoute['username'])) {
        $safeHandleFc = $authenticatedHandleFc !== '' ? $authenticatedHandleFc : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleFc) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskCheckIn($operatorRoute);
    return null;
});

$router->post('/u/hospitality/reservations/assign-room', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Same self-workspace rule as the other Hospitality operator actions.
    $authenticatedHandleAr = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleAr === '' || !hash_equals($authenticatedHandleAr, (string)$operatorRoute['username'])) {
        $safeHandleAr = $authenticatedHandleAr !== '' ? $authenticatedHandleAr : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleAr) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskAssignRoom($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/check-out', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Same self-workspace rule as the other Hospitality operator actions.
    $authenticatedHandleCo = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleCo === '' || !hash_equals($authenticatedHandleCo, (string)$operatorRoute['username'])) {
        $safeHandleCo = $authenticatedHandleCo !== '' ? $authenticatedHandleCo : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleCo) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskCheckOut($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/charges/add', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    // Same self-workspace rule as the other Hospitality operator actions.
    $authenticatedHandleAc = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleAc === '' || !hash_equals($authenticatedHandleAc, (string)$operatorRoute['username'])) {
        $safeHandleAc = $authenticatedHandleAc !== '' ? $authenticatedHandleAc : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleCa) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskAddCharge($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/charges/void', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    $authenticatedHandleVc = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleVc === '' || !hash_equals($authenticatedHandleVc, (string)$operatorRoute['username'])) {
        $safeHandleVc = $authenticatedHandleVc !== '' ? $authenticatedHandleVc : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleVc) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskVoidCharge($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/cancel', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');

    $authenticatedHandleCa = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authenticatedHandleCa === '' || !hash_equals($authenticatedHandleCa, (string)$operatorRoute['username'])) {
        $safeHandleCa = $authenticatedHandleCa !== '' ? $authenticatedHandleAc : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHandleCa) . '/dashboard', true, 302);
        exit;
    }

    \Apps\Hospitality\Controllers\OperatorActions::frontDeskCancelReservation($operatorRoute);
    return null;
});

$router->post('/u/hospitality/front-desk/no-show', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('hospitality', false, 'hospitality');
    // Self-workspace binding guard (same pattern as cancel/check-in/checkout).
    $authHandleNs = WorkspaceWrapperRegistry::handleFromIdentity([
        'username' => (string)($operatorRoute['user']['username'] ?? ''),
        'email' => (string)($operatorRoute['user']['email'] ?? ''),
    ]);
    if ($authHandleNs === '' || !hash_equals($authHandleNs, (string)$operatorRoute['username'])) {
        $safeHdl = $authHandleNs !== '' ? $authHandleNs : (string)$operatorRoute['username'];
        header('Location: /u/' . rawurlencode($safeHdl) . '/dashboard', true, 302);
        exit;
    }
    \Apps\Hospitality\Controllers\OperatorActions::frontDeskMarkNoShow($operatorRoute);
    return null;
});

$router->get('/u/notifications', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('notifications');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'notifications',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/notifications/read', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('notifications', true);
    $normalized = $operatorRoute['username'];
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::markRead((int)($_POST['id'] ?? 0), $operatorRoute['user']);
    $redirectTo = $normalizeOperatorRedirect($normalized, 'notifications', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/notifications/dismiss', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('notifications', true);
    $normalized = $operatorRoute['username'];
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::dismiss((int)($_POST['id'] ?? 0), $operatorRoute['user']);
    $redirectTo = $normalizeOperatorRedirect($normalized, 'notifications', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/notifications/read-all', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('notifications', true);
    $normalized = $operatorRoute['username'];
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::markAllRead($operatorRoute['user'], NotificationService::messageEventTypes(), true);
    $redirectTo = $normalizeOperatorRedirect($normalized, 'notifications', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->get('/u/messages', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('messages');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'messages',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/messages/read', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('messages', true);
    $normalized = $operatorRoute['username'];

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::markRead((int)($_POST['id'] ?? 0), $operatorRoute['user']);

    $redirectTo = $normalizeOperatorRedirect($normalized, 'messages', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/messages/dismiss', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('messages', true);
    $normalized = $operatorRoute['username'];

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::dismiss((int)($_POST['id'] ?? 0), $operatorRoute['user']);

    $redirectTo = $normalizeOperatorRedirect($normalized, 'messages', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/messages/read-all', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('messages', true);
    $normalized = $operatorRoute['username'];

    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    NotificationService::markAllRead($operatorRoute['user'], NotificationService::messageEventTypes());

    $redirectTo = $normalizeOperatorRedirect($normalized, 'messages', (string)($_POST['redirect_to'] ?? ''));
    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->get('/u/alerts', function () use ($resolveOperatorGetRoute, $buildOperatorCanonicalPath) {
    $operatorRoute = $resolveOperatorGetRoute('alerts');
    $qs = $operatorRoute['query_string'];

    header('Location: ' . $buildOperatorCanonicalPath($operatorRoute['username'], 'notifications') . ($qs !== '' ? '?' . $qs : ''), true, 302);
    return null;
});

$router->get('/u/handoff', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('handoff', 'manufacturing');
    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'handoff',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/handoff/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('handoff', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = '/u/' . rawurlencode($normalized) . '/handoff';

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

    $authUser    = \App\Core\Auth::user();
    $userId      = (int)($authUser['id'] ?? 0);
    $displayName = htmlspecialchars((string)($authUser['display_name'] ?? $authUser['username'] ?? $authUser['email'] ?? ''));
    $noteText    = trim((string)($_POST['note_text'] ?? ''));
    $shiftLabel  = trim((string)($_POST['shift_label'] ?? ''));

    $result = \Apps\Shell\Services\ShiftHandoffService::createNote([
        'author_user_id' => $userId,
        'author_display'  => $displayName,
        'note_text'       => $noteText,
        'shift_date'      => date('Y-m-d'),
        'shift_label'     => $shiftLabel,
    ]);

    if (!$result['ok']) {
        header('Location: ' . $redirectTo . '?error=' . rawurlencode($result['error']), true, 302);
        exit;
    }

    header('Location: ' . $redirectTo . '?saved=1', true, 302);
    exit;
});

$router->post('/u/handoff/ack', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('handoff', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirectTo = '/u/' . rawurlencode($normalized) . '/handoff';

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

    $userId    = (int)(\App\Core\Auth::user()['id'] ?? 0);
    $handoffId = (int)($_POST['handoff_id'] ?? 0);
    $ackAll    = (($_POST['ack_all'] ?? '') === '1');

    if ($ackAll) {
        \Apps\Shell\Services\ShiftHandoffService::acknowledgeAll($userId);
    } elseif ($handoffId > 0) {
        \Apps\Shell\Services\ShiftHandoffService::acknowledgeNote($handoffId, $userId);
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

// Operator Tasks
$router->get('/u/tasks', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('tasks');
    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'tasks',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/tasks/advance', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect) {
    $operatorRoute = $resolveOperatorPostRoute('tasks', true);
    $normalized    = $operatorRoute['username'];
    $redirectTo    = '/u/' . rawurlencode($normalized) . '/tasks';

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

    $userId = (int)(\App\Core\Auth::user()['id'] ?? 0);
    $operatorProfile = 'read_only';
    try {
        $operatorContext = UserAssignmentContext::context()->resolveUserContext((array)\App\Core\Auth::user());
        $operatorAuthority = strtolower(trim((string)($operatorContext['authority_role'] ?? '')));
        $operatorHomeEligible = !in_array($operatorAuthority, ['tv_display', 'platform_admin', 'app_admin'], true);
        if ($operatorHomeEligible) {
            $operatorProfile = OperatorRoleHomeComposer::fromAssignmentContext($operatorContext);
        }
    } catch (\Throwable) {
        // Missing effective-access evidence must never authorize a mutation.
    }
    if ($operatorProfile === 'read_only') {
        header('Location: ' . $redirectTo . '?error=' . rawurlencode('operator.tasks.error.read_only'), true, 302);
        exit;
    }
    $rawTaskId = $_POST['task_id'] ?? null;
    $maxTaskId = (string)PHP_INT_MAX;
    if (!is_string($rawTaskId)
        || !preg_match('/^[1-9][0-9]*$/D', $rawTaskId)
        || strlen($rawTaskId) > strlen($maxTaskId)
        || (strlen($rawTaskId) === strlen($maxTaskId) && strcmp($rawTaskId, $maxTaskId) > 0)
    ) {
        header('Location: ' . $redirectTo . '?error=' . rawurlencode('operator.tasks.error.invalid_id'), true, 302);
        exit;
    }
    $taskId = (int)$rawTaskId;

    $result = \Apps\Shell\Services\OperatorTaskService::advanceStatus($taskId, $userId);
    $focusQuery = '?task_id=' . $taskId;
    header('Location: ' . $redirectTo . $focusQuery . ($result['ok'] ? '&saved=1' : '&error=' . rawurlencode($result['error'])), true, 302);
    exit;
});

$router->get('/u/preferences', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('preferences');
    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'preferences',
    ]), $operatorRoute['canonical_path']);
    return null;
});

// Live KPI feed — lightweight JSON endpoint for client-side polling (Phase 8).
// Returns [{key, value}] for all six dashboard tiles. Auth-gated; no page render.
$router->get('/u/kpi-feed', function () use ($resolveOperatorGetRoute) {
    \App\Core\Auth::bootSession();
    if (!\App\Core\Auth::isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'unauthenticated'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $kpis = \Apps\Shell\Services\OperatorKpiFeedService::getKpis();
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['kpis' => $kpis, 'ts' => time()], JSON_UNESCAPED_UNICODE);
    exit;
});

$router->post('/u/preferences/save', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('preferences');
    $normalized    = $operatorRoute['username'];
    $redirectTo    = '/u/' . rawurlencode($normalized) . '/preferences';

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

    $userId = (int)((\App\Core\Auth::user())['id'] ?? 0);
    $values = [
        'date_range'         => trim((string)($_POST['date_range']         ?? '')),
        'refresh_rate'       => trim((string)($_POST['refresh_rate']       ?? '')),
        'notification_level' => trim((string)($_POST['notification_level'] ?? '')),
        'realtime_enabled'   => trim((string)($_POST['realtime_enabled']   ?? '')),
        'default_view'       => trim((string)($_POST['default_view']       ?? '')),
        'theme'              => trim((string)($_POST['theme']              ?? '')),
    ];

    $result = \Apps\Shell\Services\OperatorPreferencesService::saveAll($userId, $values);

    if (!$result['ok']) {
        header('Location: ' . $redirectTo . '?error=' . rawurlencode($result['error']), true, 302);
        exit;
    }

    header('Location: ' . $redirectTo . '?saved=1', true, 302);
    exit;
});

$router->post('/u/theme/apply', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('account');
    $normalized    = $operatorRoute['username'];
    $redirectTo    = '/u/' . rawurlencode($normalized) . '/account';

    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

    $user = \App\Core\Auth::user();
    $userId = (int)((is_array($user) ? ($user['id'] ?? 0) : ($user->id ?? 0)) ?? 0);
    if ($userId <= 0) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'user_required'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $requested = (string)($_POST['theme'] ?? '');
    $normalizedTheme = \Apps\Shell\Services\ThemePreferenceService::normalizePreference($requested);
    $result = \Apps\Shell\Services\OperatorPreferencesService::saveAll($userId, [
        'theme' => $normalizedTheme,
    ]);

    if (!isset($_SESSION['operator_theme_preference_overrides']) || !is_array($_SESSION['operator_theme_preference_overrides'])) {
        $_SESSION['operator_theme_preference_overrides'] = [];
    }
    $_SESSION['operator_theme_preference_overrides'][(string)$userId] = $normalizedTheme;

    if (!$result['ok']) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => true,
            'theme' => $normalizedTheme,
            'persisted' => 'session_fallback',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'theme' => $normalizedTheme,
        'persisted' => 'operator_preferences',
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

$router->get('/u/parts/detail', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('parts/detail');
    $normalized = $operatorRoute['username'];

    $partId = (int)($_GET['part_id'] ?? 0);
    $hasLegacyParams = isset($_GET['focus']) || isset($_GET['q']) || isset($_GET['part_number']) || isset($_GET['part_q']);
    if ($partId > 0 && $hasLegacyParams) {
        header('Location: /u/' . rawurlencode($normalized) . '/parts/detail?part_id=' . rawurlencode((string)$partId), true, 302);
        exit;
    }

    OperatorLayerService::render($normalized, array_merge($_GET, [
        'focus' => 'parts-detail',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/processing/assembly/status', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('processing', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $demandId = (int)($_POST['demand_id'] ?? 0);
    $redirectTo = $normalizeOperatorRedirect($normalized, 'processing', (string)($_POST['redirect_to'] ?? ''));

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $newStatus = trim((string)($_POST['new_status'] ?? ''));
        $allowed = ['approved'];
        if ($demandId <= 0 || !in_array(strtolower($newStatus), $allowed, true)) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.invalid_status', 'Invalid demand or status.'));
        }
        $authority = ProcessingOperationService::authorizeOperatorMutation('assembly_status', $demandId, 0, $newStatus, (array)$operatorRoute['user']);
        if (!$authority['allowed']) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.invalid_status', 'Invalid demand or status.'));
        }

        ProcessingOperationService::approveAssemblyDemandPlan($demandId, (array)$operatorRoute['user']);

        $_SESSION['operator_processing_flash_ok'] = $operatorRouteTr('operator.processing.flash.assembly_approved', 'Assembly plan approved.');
    } catch (\Throwable $e) {
        $_SESSION['operator_processing_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/processing/qc/status', function () use ($resolveOperatorPostRoute, $normalizeOperatorRedirect, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('processing', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $qcPlanId = (int)($_POST['qc_plan_id'] ?? 0);
    $redirectTo = $normalizeOperatorRedirect($normalized, 'processing', (string)($_POST['redirect_to'] ?? ''));

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirectTo);

        $newStatus = trim((string)($_POST['new_status'] ?? ''));
        $allowed = ['verified by qc', 'approved by authority'];
        if ($qcPlanId <= 0 || !in_array(strtolower($newStatus), $allowed, true)) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.invalid_qc_status', 'Invalid QC plan or status.'));
        }
        $authority = ProcessingOperationService::authorizeOperatorMutation('qc_status', $qcPlanId, 0, $newStatus, (array)$operatorRoute['user']);
        if (!$authority['allowed']) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.invalid_qc_status', 'Invalid QC plan or status.'));
        }

        ProcessingOperationService::transitionQcPlanStatus($qcPlanId, $newStatus, (array)$operatorRoute['user']);

        $_SESSION['operator_processing_flash_ok'] = $operatorRouteTr('operator.processing.flash.qc_updated', 'QC plan status updated.');
    } catch (\Throwable $e) {
        $_SESSION['operator_processing_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $redirectTo, true, 302);
    exit;
});

$router->post('/u/processing/assembly/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('processing', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $planDate = trim((string)($_POST['plan_date'] ?? date('Y-m-d')));
    $productId = (int)($_POST['product_id'] ?? 0);

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/processing');

        $plannedQty = (float)($_POST['planned_qty'] ?? 0);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) || $productId <= 0 || $plannedQty <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.required', 'Plan date, part, and planned quantity are required.'));
        }

        $authority = ProcessingOperationService::authorizeOperatorMutation('assembly_create', 0, $productId, '', (array)$operatorRoute['user']);
        if (!$authority['allowed']) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.required', 'Plan date, part, and planned quantity are required.'));
        }

        ProcessingOperationService::saveAssemblyDemandPlan(
            $planDate,
            $productId,
            $plannedQty,
            trim((string)($_POST['notes'] ?? '')),
            (array)$operatorRoute['user']
        );

        $_SESSION['operator_processing_flash_ok'] = $operatorRouteTr('operator.processing.flash.assembly_saved', 'Assembly plan saved.');
    } catch (\Throwable $e) {
        $_SESSION['operator_processing_flash_err'] = $e->getMessage();
    }

    header('Location: /u/' . rawurlencode($normalized) . '/processing?focus=processing&processing_date=' . rawurlencode($planDate) . '&product_id=' . rawurlencode((string)$productId), true, 302);
    exit;
});

$router->post('/u/processing/qc/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('processing', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $planDate = trim((string)($_POST['plan_date'] ?? date('Y-m-d')));
    $productId = (int)($_POST['product_id'] ?? 0);

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/processing');

        $plannedQty = (float)($_POST['planned_qty'] ?? 0);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) || $productId <= 0 || $plannedQty <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.required', 'Plan date, part, and planned quantity are required.'));
        }

        $authority = ProcessingOperationService::authorizeOperatorMutation('qc_create', 0, $productId, '', (array)$operatorRoute['user']);
        if (!$authority['allowed']) {
            throw new \RuntimeException($operatorRouteTr('operator.processing.error.required', 'Plan date, part, and planned quantity are required.'));
        }

        $priority = trim((string)($_POST['priority'] ?? 'Normal'));
        if (!in_array($priority, ['Critical', 'High', 'Medium', 'Normal', 'Low'], true)) {
            $priority = 'Normal';
        }

        $notes = trim((string)($_POST['notes'] ?? ''));
        $user = $operatorRoute['user'];
        $userLabel = (string)($user['email'] ?? $user['username'] ?? 'operator');

        ProcessingOperationService::createQcPlan($planDate, $productId, $plannedQty, $priority, $notes, (array)$operatorRoute['user']);

        $_SESSION['operator_processing_flash_ok'] = $operatorRouteTr('operator.processing.flash.qc_saved', 'QC plan saved.');
    } catch (\Throwable $e) {
        $_SESSION['operator_processing_flash_err'] = $e->getMessage();
    }

    header('Location: /u/' . rawurlencode($normalized) . '/processing?focus=processing&processing_date=' . rawurlencode($planDate) . '&product_id=' . rawurlencode((string)$productId), true, 302);
    exit;
});

$router->post('/u/preparation/bundle/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    // SECURITY CONTAINMENT (Owner D1 granted 2026-12-26): fail-closed until
    // a governed preparation workflow is authorized. The previous inline
    // writer lacked mutation/capability/org admission and performed fuzzy
    // multi-row updates without transaction, audit or replay protection.
    // Preserve only the session/CSRF/redirect contract; write nothing.
    $operatorRoute = $resolveOperatorPostRoute('preparation', false, 'manufacturing');
    $normalized = $operatorRoute['username'];

    $dispatchDate = trim((string)($_POST['dispatch_date'] ?? date('Y-m-d')));
    $productId = (int)($_POST['product_id'] ?? 0);

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/preparation');
        throw new \RuntimeException($operatorRouteTr('operator.preparation.error.contained', 'Preparation creation is currently unavailable.'));
    } catch (\Throwable $e) {
        $_SESSION['operator_preparation_flash_err'] = $e->getMessage();
    }

    header('Location: /u/' . rawurlencode($normalized) . '/preparation?focus=preparation&preparation_date=' . rawurlencode($dispatchDate) . '&product_id=' . rawurlencode((string)$productId), true, 302);
    exit;
});

$router->post('/u/machines/setup/open', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('machines', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirect = '/u/' . rawurlencode($normalized) . '/machines';
    require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
    require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $user = (array)$operatorRoute['user'];
        $machineId = (int)($_POST['machine_id'] ?? 0);
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($user);
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])
            || ($scope['machine_ids'] ?? []) !== [] && !in_array($machineId, array_map('intval', (array)$scope['machine_ids']), true)) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $machineRow = \App\Core\DB::fetchOne('SELECT id, organization_id FROM machines WHERE id = ? LIMIT 1', [$machineId]);
        $organizationId = is_array($machineRow) ? (int)($machineRow['organization_id'] ?? 0) : 0;
        if (!is_array($machineRow) || $organizationId <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): array => $user
        );
        $context = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $result = \Plugins\Machines\Services\MachineOperationalStateService::openIntervention(
            $machineId,
            'mold_change',
            trim((string)($_POST['note'] ?? '')),
            (int)($user['id'] ?? 0),
            $context
        );
        if (($result['state'] ?? '') !== 'recorded') {
            $setupOpenErrorKey = match ((string)($result['reason'] ?? '')) {
                'intervention_already_open' => 'operator.machines.setup.already_open',
                'intervention_note_too_long' => 'operator.machines.setup.note_too_long',
                'machine_not_available_in_organization' => 'operator.machines.setup.denied',
                default => 'operator.machines.setup.failed',
            };
            throw new \RuntimeException($operatorRouteTr($setupOpenErrorKey, 'Could not record the setup.'));
        }
        $_SESSION['operator_machines_flash_ok'] = $operatorRouteTr('operator.machines.setup.opened', 'Mold setup started.');
    } catch (\Throwable $e) {
        $_SESSION['operator_machines_flash_err'] = $e->getMessage();
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->post('/u/machines/setup/close', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('machines', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirect = '/u/' . rawurlencode($normalized) . '/machines';
    require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
    require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $user = (array)$operatorRoute['user'];
        $interventionId = (int)($_POST['intervention_id'] ?? 0);
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($user);
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $intervention = \App\Core\DB::fetchOne(
            "SELECT id, machine_id, organization_id, reason_code, intervention_state FROM machine_interventions WHERE id = ? LIMIT 1",
            [$interventionId]
        );
        if (!is_array($intervention)) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.no_longer_open', 'This setup is no longer open. Refresh the setup queue.'));
        }
        $machineId = (int)$intervention['machine_id'];
        if (($scope['machine_ids'] ?? []) !== [] && !in_array($machineId, array_map('intval', (array)$scope['machine_ids']), true)) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $organizationId = (int)($intervention['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): array => $user
        );
        $context = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.denied', 'You are not authorized to record machine setup.'));
        }
        if (($intervention['intervention_state'] ?? '') !== 'open' || ($intervention['reason_code'] ?? '') !== 'mold_change') {
            throw new \RuntimeException($operatorRouteTr('operator.machines.setup.no_longer_open', 'This setup is no longer open. Refresh the setup queue.'));
        }
        $result = \Plugins\Machines\Services\MachineOperationalStateService::closeIntervention(
            $interventionId,
            (int)($user['id'] ?? 0),
            $context
        );
        if (($result['state'] ?? '') !== 'recorded') {
            $setupCloseErrorKey = ((string)($result['reason'] ?? '') === 'intervention_not_available')
                ? 'operator.machines.setup.no_longer_open'
                : 'operator.machines.setup.failed';
            throw new \RuntimeException($operatorRouteTr($setupCloseErrorKey, 'Could not record the setup.'));
        }
        $_SESSION['operator_machines_flash_ok'] = $operatorRouteTr('operator.machines.setup.closed', 'Mold setup completed.');
    } catch (\Throwable $e) {
        $_SESSION['operator_machines_flash_err'] = $e->getMessage();
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->post('/u/dispatch/create', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('dispatch', false, 'manufacturing');
    $normalized = $operatorRoute['username'];
    $redirect = '/u/' . rawurlencode($normalized) . '/dispatch?focus=dispatch';

    $dispatchDate = trim((string)($_POST['dispatch_date'] ?? date('Y-m-d')));
    $productionEntryRaw = $_POST['production_entry_id'] ?? null;
    $productionEntryId = is_scalar($productionEntryRaw) ? trim((string)$productionEntryRaw) : '';

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);

        $destination = trim((string)($_POST['destination'] ?? ''));
        $dispatchQty = round((float)($_POST['dispatchable_qty'] ?? 0), 2);
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        if (preg_match('/^[1-9][0-9]*$/', $productionEntryId) !== 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dispatchDate) || $dispatchQty <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.dispatch.error.governed_preparation_required', 'Select an exact production entry, date and quantity.'));
        }
        $dispatchScope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($operatorRoute['user']);
        if (!is_array($dispatchScope) || !empty($dispatchScope['denied']) || empty($dispatchScope['can_mutate'])
            || !\Apps\Manufacturing\Services\ProductionOperationService::dispatchModuleAccessible($operatorRoute['user'])) {
            throw new \RuntimeException($operatorRouteTr('operator.dispatch.error.denied', 'You are not authorized to create dispatch entries.'));
        }

        require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php';
        $result = \Plugins\DispatchEntries\Services\DispatchPreparationService::prepareDraft([
            'production_entry_id' => $productionEntryId,
            'dispatch_date' => $dispatchDate,
            'dispatchable_qty' => $dispatchQty,
            'destination' => $destination,
            'remarks' => $remarks,
        ], \App\Core\EntityContext::fromUser($operatorRoute['user']), $dispatchScope);
        $_SESSION['operator_dispatch_flash_ok'] = $operatorRouteTr('operator.dispatch.flash.draft_saved', 'Draft dispatch preparation saved.') . ' #' . (int)$result['dispatch_entry_id'];
    } catch (\Throwable $e) {
        $_SESSION['operator_dispatch_flash_err'] = $e->getMessage();
    }

    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->post('/u/dispatch/release', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('dispatch', false, 'manufacturing');
    $redirect = '/u/' . rawurlencode($operatorRoute['username']) . '/dispatch?focus=dispatch';
    require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseExecutor.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($operatorRoute['user']);
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])
            || !\Apps\Manufacturing\Services\ProductionOperationService::dispatchModuleAccessible($operatorRoute['user'])) {
            throw new \RuntimeException($operatorRouteTr('operator.dispatch.error.denied', 'You are not authorized to prepare dispatch entries.'));
        }
        \Plugins\DispatchEntries\Services\DispatchReleaseExecutor::execute([
            'dispatch_entry_id' => $_POST['dispatch_entry_id'] ?? null,
            'action' => (string)($_POST['action'] ?? 'release'),
            'expected_status' => (string)($_POST['expected_status'] ?? ''),
            'reason' => (string)($_POST['reason'] ?? ''),
            'note' => (string)($_POST['note'] ?? ''),
        ], \App\Core\EntityContext::fromUser($operatorRoute['user']), $scope, $operatorRoute['user']);
        $_SESSION['operator_dispatch_flash_ok'] = $operatorRouteTr('operator.dispatch.flash.released', 'Dispatch release action saved.');
    } catch (\Throwable $e) {
        $_SESSION['operator_dispatch_flash_err'] = $e->getMessage();
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->post('/u/dispatch/execute', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('dispatch', false, 'manufacturing');
    $redirect = '/u/' . rawurlencode($operatorRoute['username']) . '/dispatch?focus=dispatch';
    require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchExecutionService.php';
    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), $redirect);
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($operatorRoute['user']);
        if (!is_array($scope) || !empty($scope['denied']) || empty($scope['can_mutate'])
            || !\Apps\Manufacturing\Services\ProductionOperationService::dispatchModuleAccessible($operatorRoute['user'])) {
            throw new \RuntimeException($operatorRouteTr('operator.dispatch.error.denied', 'You are not authorized to execute dispatch entries.'));
        }
        \Plugins\DispatchEntries\Services\DispatchExecutionService::execute(
            (int)($_POST['dispatch_entry_id'] ?? 0),
            (array)$operatorRoute['user'],
            $scope
        );
        $_SESSION['operator_dispatch_flash_ok'] = $operatorRouteTr('operator.dispatch.flash.executed', 'Dispatch executed and stock posted.');
    } catch (\Throwable $e) {
        $_SESSION['operator_dispatch_flash_err'] = $e->getMessage();
    }
    header('Location: ' . $redirect, true, 302);
    exit;
});

$router->get('/u/account', function () use ($resolveOperatorGetRoute) {
    $operatorRoute = $resolveOperatorGetRoute('account');

    OperatorLayerService::render($operatorRoute['username'], array_merge($_GET, [
        'focus' => 'account',
    ]), $operatorRoute['canonical_path']);
    return null;
});

$router->post('/u/account/profile', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('account');
    $normalized = $operatorRoute['username'];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/account');
        $userId = (int)($operatorRoute['user']['id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.account.error.user_required', 'Could not resolve the current user.'));
        }

        $service = new MyAccountService();
        $service->updateProfile($userId, $_POST);
        $_SESSION['my_account_flash_ok'] = $operatorRouteTr('operator.account.flash.profile_updated', 'Profile updated.');
    } catch (\Throwable $e) {
        $_SESSION['my_account_flash_err'] = $e->getMessage();
    }

    header('Location: /u/' . rawurlencode($normalized) . '/account', true, 302);
    exit;
});

$router->post('/u/account/password', function () use ($resolveOperatorPostRoute, $operatorRouteTr) {
    $operatorRoute = $resolveOperatorPostRoute('account');
    $normalized = $operatorRoute['username'];

    try {
        \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''), '/u/' . $normalized . '/account');
        $userId = (int)($operatorRoute['user']['id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException($operatorRouteTr('operator.account.error.user_required', 'Could not resolve the current user.'));
        }

        $service = new MyAccountService();
        $service->changePassword($userId, $_POST);
        $_SESSION['my_account_flash_ok'] = $operatorRouteTr('operator.account.flash.password_updated', 'Password changed successfully.');
    } catch (\Throwable $e) {
        $_SESSION['my_account_flash_err'] = $e->getMessage();
    }

    header('Location: /u/' . rawurlencode($normalized) . '/account', true, 302);
    exit;
});

$router->post('/u/work-entry', function () use ($resolveOperatorPostRoute) {
    $operatorRoute = $resolveOperatorPostRoute('work-entry');
    $normalized = $operatorRoute['username'];
    $user = $operatorRoute['user'];
    $ctx  = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext($user);
    \Apps\Shell\Composers\WorkEntryComposer::handlePost($normalized, [
        'user_email'     => (string)($user['email'] ?? ''),
        'authority_role'   => (string)($ctx['authority_role'] ?? 'app_user'),
        'dashboard_type' => (string)($ctx['dashboard_type'] ?? 'operator'),
        'assigned_apps'  => array_values((array)($ctx['assigned_apps'] ?? [])),
        'user_id'        => (int)($user['id'] ?? 0),
    ], $_POST);
    return null;
});

// Display layer: /displays base route — redirects to user or device display
$router->get('/displays', function () {
    DisplayLayerService::renderBase($_GET);
    return null;
});

// Display layer: /displays/user/{username} — user-specific readonly floor display
$router->get('/displays/user', function () {
    $username = trim((string)($_GET['display_username'] ?? ''));
    if ($username === '') {
        http_response_code(400);
        echo '<h1>Bad Request</h1><p>Username is required. Use: /displays/user/your-username</p>';
        exit;
    }
    DisplayLayerService::renderUser($username, $_GET);
    return null;
});

// Display layer: /displays/device/{device_id} — device-specific readonly kiosk display
$router->get('/displays/device', function () {
    $deviceId = trim((string)($_GET['display_device_id'] ?? ''));
    if ($deviceId === '') {
        http_response_code(400);
        echo '<h1>Bad Request</h1><p>Device ID is required. Use: /displays/device/your-device-id</p>';
        exit;
    }
    DisplayLayerService::renderDevice($deviceId, $_GET);
    return null;
});
