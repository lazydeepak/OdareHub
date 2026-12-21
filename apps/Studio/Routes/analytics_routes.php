<?php

declare(strict_types=1);

namespace Apps\Studio\Routes;

use App\Core\Router;
use App\Core\View;
use Apps\Studio\Authorization\StudioAuthorizationService;
use Apps\Studio\Repositories\StudioSchemaGovernanceService;

/**
 * Responsibility: Register the Studio-owned analytics surface migrated from Platform compatibility routes.
 * Layer: Apps\Studio\Routes
 * Dependencies: App\Core\{Router,View}, Studio authorization and schema services, Analytics provider/service.
 * Key Side Effects: Registers GET routes and renders Studio analytics views.
 */
final class StudioAnalyticsRoutes
{
    public static function register(Router $router, View $view): void
    {
        $router->get('/apps/studio/analytics', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics', [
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


        $router->get('/apps/studio/analytics/drilldown', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics/drilldown');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics-drilldown', [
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


        $router->get('/apps/studio/analytics/drilldown/qc', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics/drilldown/qc');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics-drilldown-qc', [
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


        $router->get('/apps/studio/analytics/drilldown/dispatch', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics/drilldown/dispatch');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics-drilldown-dispatch', [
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


        $router->get('/apps/studio/analytics/drilldown/assembly', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics/drilldown/assembly');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics-drilldown-assembly', [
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


        $router->get('/apps/studio/analytics/drilldown/production', function () use ($view) {
            \App\Core\Auth::bootSession();
            if (!\App\Core\Auth::isLoggedIn()) {
                \App\Core\Auth::rememberIntendedUrl('/apps/studio/analytics/drilldown/production');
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

            $csrf = \App\Core\Auth::csrfToken();

            $view->render('studio::analytics-drilldown-production', [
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
    }
}
