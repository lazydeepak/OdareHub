<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use App\Core\DB;

/**
 * Route/path access classification for user dashboard assignments
 * (extracted Pass 259 from UserDashboardAssignmentService; behavior
 * verbatim). Owns path -> app/module/token classification, module-key
 * synonyms, enabled-app lookup and governance/QC execution path gates;
 * the assignment service delegates here and keeps context resolution.
 */
final class UserPathClassificationService
{
    /** @var null|array<string,bool> */
    private static ?array $enabledAppCache = null;

    public const MODULE_SYNONYMS = [
        'sbaio_staff' => 'sbaio_staff',
        'staff' => 'sbaio_staff',
        'sbaio_attendance' => 'sbaio_attendance',
        'attendance' => 'sbaio_attendance',
        'sbaio_schedules' => 'sbaio_schedules',
        'schedules' => 'sbaio_schedules',
        'sbaio_leave' => 'sbaio_leave',
        'leave' => 'sbaio_leave',
        'sbaio_timecards' => 'sbaio_timecards',
        'timecards' => 'sbaio_timecards',
        'sbaio_payroll' => 'sbaio_payroll',
        'payroll' => 'sbaio_payroll',
        'sbaio_customers' => 'sbaio_customers',
        'customers' => 'sbaio_customers',
        'sbaio_tasks' => 'sbaio_tasks',
        'tasks' => 'sbaio_tasks',
        'sbaio_sales' => 'sbaio_sales',
        'sales' => 'sbaio_sales',
        'sbaio_expenses' => 'sbaio_expenses',
        'expenses' => 'sbaio_expenses',
        'sbaio_notices' => 'sbaio_notices',
        'notices' => 'sbaio_notices',
        'production' => 'production',
        'mfg.production' => 'production',
        'production_plan' => 'production',
        'production_plans' => 'production',
        'qc' => 'qc',
        'mfg.qc' => 'qc',
        'qc_entry' => 'qc',
        'qc_entries' => 'qc',
        'assembly' => 'assembly',
        'mfg.assembly' => 'assembly',
        'assembly_plan' => 'assembly',
        'assembly_plans' => 'assembly',
        'dispatch' => 'dispatch',
        'mfg.dispatch' => 'dispatch',
        'dispatch_entry' => 'dispatch',
        'dispatch_entries' => 'dispatch',
        'demands' => 'demands',
        'coverage' => 'coverage',
        'materials' => 'materials',
        'admin' => 'admin',
        'ops' => 'ops',
    ];

    private const PATH_MODULE_RULES = [
        ['prefix' => '/apps/sbaio/staff', 'module' => 'sbaio_staff'],
        ['prefix' => '/apps/sbaio/attendance', 'module' => 'sbaio_attendance'],
        ['prefix' => '/apps/sbaio/schedules', 'module' => 'sbaio_schedules'],
        ['prefix' => '/apps/sbaio/leave', 'module' => 'sbaio_leave'],
        ['prefix' => '/apps/sbaio/timecards', 'module' => 'sbaio_timecards'],
        ['prefix' => '/apps/sbaio/payroll', 'module' => 'sbaio_payroll'],
        ['prefix' => '/apps/sbaio/customers', 'module' => 'sbaio_customers'],
        ['prefix' => '/apps/sbaio/tasks', 'module' => 'sbaio_tasks'],
        ['prefix' => '/apps/sbaio/sales', 'module' => 'sbaio_sales'],
        ['prefix' => '/apps/sbaio/expenses', 'module' => 'sbaio_expenses'],
        ['prefix' => '/apps/sbaio/notices', 'module' => 'sbaio_notices'],
        ['prefix' => '/apps/manufacturing/production-plans', 'module' => 'production'],
        ['prefix' => '/apps/manufacturing/daily-orders', 'module' => 'demands'],
        ['prefix' => '/apps/manufacturing/products', 'module' => 'demands'],
        ['prefix' => '/apps/manufacturing/production-dashboard', 'module' => 'production'],
        ['prefix' => '/apps/manufacturing/assembly-dashboard', 'module' => 'assembly'],
        ['prefix' => '/apps/manufacturing/qc-dashboard', 'module' => 'qc'],
        ['prefix' => '/apps/manufacturing/dispatch-dashboard', 'module' => 'dispatch'],
        ['prefix' => '/production', 'module' => 'production'],
        ['prefix' => '/manufacturing/production-queue', 'module' => 'production'],
        ['prefix' => '/production-plans', 'module' => 'production'],
        ['prefix' => '/daily-orders', 'module' => 'demands'],
        ['prefix' => '/apps/manufacturing/materials', 'module' => 'materials'],
        ['prefix' => '/dispatch-entries', 'module' => 'dispatch'],
        ['prefix' => '/qc-entries', 'module' => 'qc'],
        ['prefix' => '/qc-plans', 'module' => 'qc'],
        ['prefix' => '/ops/access-control', 'module' => 'ops'],
        ['prefix' => '/ops/user-dashboard', 'module' => 'ops'],
        ['prefix' => '/ops/dashboard-assignments', 'module' => 'ops'],
        ['prefix' => '/ops/navigation-tree', 'module' => 'ops'],
        ['prefix' => '/ops/organization', 'module' => 'ops'],
        ['prefix' => '/ops/audit-log', 'module' => 'ops'],
    ];

    private const PATH_TOKEN_RULES = [
        ['prefix' => '/ops/access-control', 'view' => 'user_control_board', 'table' => 'user_dashboard_assignments'],
        ['prefix' => '/ops/user-dashboard', 'view' => 'user_control_board', 'table' => 'user_dashboard_assignments'],
        ['prefix' => '/ops/dashboard-assignments', 'view' => 'user_control_board', 'table' => 'user_dashboard_assignments'],
        ['prefix' => '/ops/navigation-tree', 'view' => 'platform_health', 'table' => 'route_registry'],
        ['prefix' => '/apps/manufacturing/production-dashboard', 'view' => 'prod_kpi', 'table' => 'production_queue', 'chart' => 'throughput_trend'],
        ['prefix' => '/apps/manufacturing/assembly-dashboard', 'view' => 'assembly_queue_view', 'table' => 'assembly_queue', 'chart' => 'assembly_output'],
        ['prefix' => '/apps/manufacturing/qc-dashboard', 'view' => 'qc_release_board', 'table' => 'qc_entries', 'chart' => 'qc_pass_rate'],
        ['prefix' => '/apps/manufacturing/dispatch-dashboard', 'view' => 'dispatch_board', 'table' => 'dispatch_entries', 'chart' => 'dispatch_volume'],
        ['prefix' => '/manufacturing/production-queue', 'table' => 'production_queue'],
        ['prefix' => '/apps/manufacturing/production-plans', 'table' => 'production_plans'],
        ['prefix' => '/production-plans', 'table' => 'production_plans'],
        ['prefix' => '/apps/manufacturing/daily-orders', 'table' => 'daily_orders'],
        ['prefix' => '/apps/manufacturing/products', 'table' => 'products'],
        ['prefix' => '/qc-entries', 'table' => 'qc_entries'],
        ['prefix' => '/qc-plans', 'table' => 'qc_plans'],
        ['prefix' => '/dispatch-entries', 'table' => 'dispatch_entries'],
    ];

    public static function normalizeModuleKey(string $module): string
    {
        $v = strtolower(trim($module));
        if ($v === '') {
            return '';
        }
        return self::MODULE_SYNONYMS[$v] ?? $v;
    }

    /**
     * @return array{view?:string,table?:string,chart?:string}
     */
    public static function tokensForPath(string $path): array
    {
        foreach (self::PATH_TOKEN_RULES as $rule) {
            $prefix = (string)($rule['prefix'] ?? '');
            if ($prefix !== '' && str_starts_with($path, $prefix)) {
                $out = [];
                foreach (['view', 'table', 'chart'] as $kind) {
                    $token = trim((string)($rule[$kind] ?? ''));
                    if ($token !== '') {
                        $out[$kind] = $token;
                    }
                }
                return $out;
            }
        }
        return [];
    }

    public static function moduleForPath(string $path): string
    {
        if (str_starts_with($path, '/apps/manufacturing/materials')) {
            return 'materials';
        }

        if (str_starts_with($path, '/manufacturing/')) {
            if (str_starts_with($path, '/manufacturing/coverage')) {
                return 'coverage';
            }
            if (str_starts_with($path, '/manufacturing/dispatch')) {
                return 'dispatch';
            }
            if (str_starts_with($path, '/manufacturing/assembly')) {
                return 'assembly';
            }
            if (str_starts_with($path, '/manufacturing/qc')) {
                return 'qc';
            }
            if (str_starts_with($path, '/manufacturing/stage-board')) {
                return 'production';
            }
            return 'production';
        }

        foreach (self::PATH_MODULE_RULES as $rule) {
            $prefix = (string)($rule['prefix'] ?? '');
            if ($prefix !== '' && str_starts_with($path, $prefix)) {
                return self::normalizeModuleKey((string)($rule['module'] ?? ''));
            }
        }
        return '';
    }

    public static function appForPath(string $path): string
    {
        if ($path === '/' || str_starts_with($path, '/admin/') || $path === '/admin' || str_starts_with($path, '/ops/access-control') || str_starts_with($path, '/ops/user-dashboard') || str_starts_with($path, '/ops/dashboard-assignments') || str_starts_with($path, '/ops/navigation-tree') || str_starts_with($path, '/ops/organization') || str_starts_with($path, '/ops/display-manager')) {
            return 'platform';
        }

        if (str_starts_with($path, '/apps/')) {
            $parts = explode('/', trim($path, '/'));
            return strtolower(trim((string)($parts[1] ?? '')));
        }

        if (
            str_starts_with($path, '/manufacturing/')
            || str_starts_with($path, '/production')
            || str_starts_with($path, '/daily-orders')
            || str_starts_with($path, '/pre-orders')
            || str_starts_with($path, '/machines')
            || str_starts_with($path, '/products')
            || str_starts_with($path, '/part-machine-map')
            || str_starts_with($path, '/qc-')
            || str_starts_with($path, '/dispatch-entries')
        ) {
            return 'manufacturing';
        }

        return '';
    }

    public static function dashboardTypeForPath(string $path): string
    {
        return match ($path) {
            '/apps/manufacturing/production-dashboard' => 'production_leader',
            '/apps/manufacturing/assembly-dashboard' => 'assembly_leader',
            '/apps/manufacturing/qc-dashboard' => 'qc_leader',
            '/apps/manufacturing/dispatch-dashboard' => 'dispatch_leader',
            default => '',
        };
    }

    public static function canAccessDashboardTypeForContext(array $ctx, string $targetType, string $dashboardRoute, string $path): bool
    {
        $authorityRole = (string)($ctx['authority_role'] ?? 'app_user');
        if ($authorityRole === 'platform_admin') {
            return true;
        }

        if ($authorityRole === 'app_admin') {
            return $targetType === 'app_admin';
        }

        return $targetType === (string)($ctx['dashboard_type'] ?? 'production_leader');
    }

    public static function canAccessAssignedApp(array $ctx, string $appKey): bool
    {
        $authorityRole = (string)($ctx['authority_role'] ?? 'app_user');
        if ($authorityRole === 'platform_admin') {
            return true;
        }

        $normalizedApp = strtolower(trim($appKey));
        if ($normalizedApp === '' || $normalizedApp === 'shared') {
            return true;
        }

        if ($normalizedApp === 'platform' || $normalizedApp === 'erp_core') {
            return in_array($authorityRole, ['platform_admin', 'app_admin'], true)
                && self::isAppEnabled($normalizedApp);
        }

        return self::isAppEnabled($normalizedApp)
            && in_array($normalizedApp, array_values((array)($ctx['active_assigned_apps'] ?? [])), true);
    }

    public static function isAppEnabled(string $appKey): bool
    {
        $appKey = strtolower(trim($appKey));
        if ($appKey === '') {
            return false;
        }

        $map = self::enabledAppMap();
        return (bool)($map[$appKey] ?? false);
    }

    /**
     * @return array<string,bool>
     */
    public static function enabledAppMap(): array
    {
        if (self::$enabledAppCache !== null) {
            return self::$enabledAppCache;
        }

        $map = [];
        try {
            $rows = DB::fetchAll("SELECT app_key FROM core_apps WHERE status='enabled'");
            foreach ($rows as $row) {
                $key = strtolower(trim((string)($row['app_key'] ?? '')));
                if ($key !== '') {
                    $map[$key] = true;
                }
            }
        } catch (\Throwable $e) {
            // Keep host boot-safe if app registry is unavailable.
        }

        self::$enabledAppCache = $map;
        return $map;
    }

    public static function isPlatformOnlyPath(string $path): bool
    {
        return $path === '/'
            || str_starts_with($path, '/admin/')
            || $path === '/admin'
            || str_starts_with($path, '/ops/access-control')
            || str_starts_with($path, '/ops/user-dashboard')
            || str_starts_with($path, '/ops/dashboard-assignments')
            || str_starts_with($path, '/ops/navigation-tree')
                || str_starts_with($path, '/ops/display-manager')
            || str_starts_with($path, '/ops/audit-log')
            || str_starts_with($path, '/ops/audit-explorer');
    }

    public static function isSupervisoryOnlyPath(string $path): bool
    {
        return str_starts_with($path, '/ops/approval-inbox')
            || str_starts_with($path, '/ops/handoff-board')
            || str_starts_with($path, '/apps/manufacturing/handoffs');
    }

    public static function isGovernanceOnlyPath(string $path): bool
    {
        return self::isPlatformOnlyPath($path);
    }

    public static function isDashboardRoute(string $path): bool
    {
        return in_array($path, [
            '/apps/manufacturing/production-dashboard',
            '/apps/manufacturing/assembly-dashboard',
            '/apps/manufacturing/qc-dashboard',
            '/apps/manufacturing/dispatch-dashboard',
        ], true);
    }

    public static function isQcEntryExecutionPath(string $path, string $method): bool
    {
        $normalizedMethod = strtoupper(trim($method));
        if ($normalizedMethod === 'GET') {
            return in_array($path, ['/qc-entries/add', '/qc-entries/edit'], true);
        }

        if ($normalizedMethod === 'POST') {
            return in_array($path, ['/qc-entries/add', '/qc-entries/edit', '/qc-entries/start-draft'], true);
        }

        return false;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public static function canAccessQcEntryExecutionForContext(array $ctx): bool
    {
        if (!self::canAccessAssignedApp($ctx, 'manufacturing')) {
            return false;
        }

        $permissions = array_values(array_map(
            static fn (string $token): string => strtolower(trim($token)),
            (array)($ctx['permissions'] ?? [])
        ));

        foreach (['qc_entries.leader.view', 'workflow.qc_entry.submit', 'workflow.qc_entry.approve', 'workflow.qc_entry.reopen'] as $token) {
            if (in_array($token, $permissions, true)) {
                return true;
            }
        }

        return false;
    }
}
