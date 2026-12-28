<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

/**
 * Effective-permission audit construction for user dashboard
 * assignments (extracted Pass 262 from UserDashboardAssignmentService;
 * behavior verbatim). Read-only diagnostics: builds the effective
 * permission/area/visibility audit (with source traces and surface
 * classification) that assignment rows expose. Defaults and
 * normalization are consumed from UserAccessDefaultsService, module
 * visibility reads from UserScopeResolutionService; the assignment
 * service keeps same-signature delegates.
 */
final class UserPermissionAuditService
{
    public const SURFACE_CLASS_OPERATIONAL = 'operational';

    public const SURFACE_CLASS_SUPERVISORY = 'supervisory';

    public const SURFACE_CLASS_GOVERNANCE = 'governance_system';

    public const ALLOWED_SURFACE_CLASSES_BY_ACCOUNT = [
        'app_user' => [self::SURFACE_CLASS_OPERATIONAL],
        'app_admin' => [self::SURFACE_CLASS_OPERATIONAL, self::SURFACE_CLASS_SUPERVISORY],
        'platform_admin' => [self::SURFACE_CLASS_OPERATIONAL, self::SURFACE_CLASS_SUPERVISORY, self::SURFACE_CLASS_GOVERNANCE],
    ];

    public const SUPERVISORY_PERMISSION_TOKENS = [
        'ops.approval_inbox.view',
        'ops.cockpit.view',
        'ops.notifications.manage',
    ];

    public const GOVERNANCE_PERMISSION_TOKENS = [
        'ops.audit_explorer.view',
        'acl.manage',
        'admin.tools.access',
        'workflow.dispatch.override',
    ];

    public const SUPERVISORY_DUTY_CODES = [
        'approve_governance',
    ];

    public const GOVERNANCE_DUTY_CODES = [
        'user_assignment',
        'acl_review',
    ];

    public const SUPERVISORY_VIEW_TOKENS = [];

    public const GOVERNANCE_VIEW_TOKENS = [
        'governance_board',
        'platform_health',
        'security_posture',
    ];

    public const SUPERVISORY_TABLE_TOKENS = [
        'approval_inbox',
    ];

    public const GOVERNANCE_TABLE_TOKENS = [
        'route_registry',
        'acl_overrides',
    ];

    public const SUPERVISORY_CHART_TOKENS = [
        'ops_pressure',
    ];

    public const GOVERNANCE_CHART_TOKENS = [
        'schema_sync',
        'security_alerts',
    ];

    public const SUPERVISORY_MODULE_TOKENS = [
        'ops',
    ];

    public const GOVERNANCE_MODULE_TOKENS = [
        'admin',
    ];

    public const SOURCE_PRIORITY = [
        'account_class' => 1,
        'assigned_app' => 2,
        'role_pack' => 3,
        'cross_bundle' => 4,
        'advanced_override' => 5,
        'manual' => 6,
    ];

    public static function buildEffectivePermissionAudit(array $row): array
    {
        $role = (string)($row['role'] ?? '');
        $authorityRole = UserAccessDefaultsService::normalizeAccountType(
            (string)($row['authority_role'] ?? ''),
            $role,
            '',
            (string)($row['default_app'] ?? '')
        );
        $defaults = UserAccessDefaultsService::suggestedDefaultsForRole($role, $authorityRole);
        $dashboardType = UserAccessDefaultsService::normalizeDashboardType((string)($row['dashboard_type'] ?? ''), $authorityRole, $role);
        $defaultApp = UserAccessDefaultsService::resolveDefaultApp((string)($row['default_app'] ?? ''), (string)($defaults['default_app'] ?? ''));
        $accountClass = UserAccessDefaultsService::normalizeAccountClass((string)($row['account_class'] ?? ''), $authorityRole, $role);
        $accountClassDefaults = UserAccessDefaultsService::composeAccountClassDefaults($accountClass);

        $primaryCanonical = UserAccessDefaultsService::canonicalMappingForProfileAccount($role, $authorityRole);
        $primaryRolePackKeys = UserAccessDefaultsService::resolveAccessProfileKeys(implode(',', (array)($primaryCanonical['recommended_access_profiles'] ?? [])));

        $profileKeys = UserAccessDefaultsService::resolveRolePackKeys((string)($row['selected_role_packs'] ?? ($row['access_profiles'] ?? ($defaults['access_profiles'] ?? ''))));
        $profileDefaults = UserAccessDefaultsService::composeAccessProfileDefaults($profileKeys);

        $crossAccess = UserAccessDefaultsService::parseCrossFunctionalAccess((string)($row['cross_functional_access'] ?? ''));
        $crossDefaults = UserAccessDefaultsService::composeCrossFunctionalDefaults($crossAccess);

        $assignedApps = UserAccessDefaultsService::resolveAssignedApps(
            UserAccessDefaultsService::mergeTokenCsv(
                UserAccessDefaultsService::mergeTokenCsv(
                    UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['assigned_apps'] ?? ''), (string)($profileDefaults['assigned_apps'] ?? '')),
                    (string)($crossDefaults['assigned_apps'] ?? '')
                ),
                (string)($row['assigned_apps'] ?? '')
            ),
            $defaultApp,
            (string)($defaults['assigned_apps'] ?? '')
        );
        $assignedAppsDefaults = UserAccessDefaultsService::normalizeAssignedAppDefaultsForContext(
            UserAccessDefaultsService::composeAssignedAppsDefaults($assignedApps),
            $authorityRole,
            $dashboardType
        );

        $moduleUserCsv = implode(',', UserScopeResolutionService::moduleVisibilityForUser((int)($row['id'] ?? 0)));

        $basePermissions = UserAccessDefaultsService::normalizePermissionTokensForContext(self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['permissions'] ?? ''), (string)($assignedAppsDefaults['permissions'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['permissions'] ?? ''), (string)($crossDefaults['permissions'] ?? ''))
        )), 'permission', $authorityRole), $authorityRole, $dashboardType);
        $baseViews = self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['view_access'] ?? ''), (string)($assignedAppsDefaults['view_access'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['view_access'] ?? ''), (string)($crossDefaults['view_access'] ?? ''))
        )), 'view', $authorityRole);
        $baseTables = self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['table_access'] ?? ''), (string)($assignedAppsDefaults['table_access'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['table_access'] ?? ''), (string)($crossDefaults['table_access'] ?? ''))
        )), 'table', $authorityRole);
        $baseCharts = self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['chart_access'] ?? ''), (string)($assignedAppsDefaults['chart_access'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['chart_access'] ?? ''), (string)($crossDefaults['chart_access'] ?? ''))
        )), 'chart', $authorityRole);
        $baseDutyCodes = self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['duty_codes'] ?? ''), (string)($assignedAppsDefaults['duty_codes'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['duty_codes'] ?? ''), (string)($crossDefaults['duty_codes'] ?? ''))
        )), 'duty_code', $authorityRole);
        $baseModules = self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['module_visibility'] ?? ''), (string)($assignedAppsDefaults['module_visibility'] ?? '')),
            UserAccessDefaultsService::mergeTokenCsv((string)($profileDefaults['module_visibility'] ?? ''), (string)($crossDefaults['module_visibility'] ?? ''))
        )), 'module', $authorityRole);

        $manualPermissionExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens((string)($row['permissions'] ?? '')), $basePermissions);
        $manualViewExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens((string)($row['view_access'] ?? '')), $baseViews);
        $manualTableExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens((string)($row['table_access'] ?? '')), $baseTables);
        $manualChartExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens((string)($row['chart_access'] ?? '')), $baseCharts);
        $manualDutyExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens((string)($row['duty_codes'] ?? '')), $baseDutyCodes);
        $manualModuleExtras = self::tokensDifference(UserAccessDefaultsService::csvTokens($moduleUserCsv), $baseModules);

        $effectivePermissions = UserAccessDefaultsService::normalizePermissionTokensForContext(
            UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $basePermissions), (string)($row['permissions'] ?? ($defaults['permissions'] ?? '')))),
            $authorityRole,
            $dashboardType
        );
        $effectiveViews = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseViews), (string)($row['view_access'] ?? '')));
        $effectiveTables = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseTables), (string)($row['table_access'] ?? '')));
        $effectiveCharts = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseCharts), (string)($row['chart_access'] ?? '')));
        $effectiveDutyCodes = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseDutyCodes), (string)($row['duty_codes'] ?? '')));
        $effectiveModules = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseModules), $moduleUserCsv));

        $primaryProfileDefaults = UserAccessDefaultsService::composeAccessProfileDefaults($primaryRolePackKeys);
        $primaryBaselinePermissions = UserAccessDefaultsService::normalizePermissionTokensForContext(self::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['permissions'] ?? ''), (string)($assignedAppsDefaults['permissions'] ?? '')),
            (string)($primaryProfileDefaults['permissions'] ?? '')
        )), 'permission', $authorityRole), $authorityRole, $dashboardType);

        $permissionSources = [];
        $viewSources = [];
        $tableSources = [];
        $chartSources = [];
        $dutySources = [];
        $moduleSources = [];

        self::appendSourceTokens($permissionSources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['permissions'] ?? '')), 'account_class', $accountClass);
        self::appendSourceTokens($viewSources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['view_access'] ?? '')), 'account_class', $accountClass);
        self::appendSourceTokens($tableSources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['table_access'] ?? '')), 'account_class', $accountClass);
        self::appendSourceTokens($chartSources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['chart_access'] ?? '')), 'account_class', $accountClass);
        self::appendSourceTokens($dutySources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['duty_codes'] ?? '')), 'account_class', $accountClass);
        self::appendSourceTokens($moduleSources, UserAccessDefaultsService::csvTokens((string)($accountClassDefaults['module_visibility'] ?? '')), 'account_class', $accountClass);

        foreach ($assignedApps as $appKey) {
            $appDefaults = UserAccessDefaultsService::normalizeAssignedAppDefaultsForContext(
                UserAccessDefaultsService::composeAssignedAppsDefaults([$appKey]),
                $authorityRole,
                $dashboardType
            );
            self::appendSourceTokens($permissionSources, UserAccessDefaultsService::csvTokens((string)($appDefaults['permissions'] ?? '')), 'assigned_app', $appKey);
            self::appendSourceTokens($viewSources, UserAccessDefaultsService::csvTokens((string)($appDefaults['view_access'] ?? '')), 'assigned_app', $appKey);
            self::appendSourceTokens($tableSources, UserAccessDefaultsService::csvTokens((string)($appDefaults['table_access'] ?? '')), 'assigned_app', $appKey);
            self::appendSourceTokens($chartSources, UserAccessDefaultsService::csvTokens((string)($appDefaults['chart_access'] ?? '')), 'assigned_app', $appKey);
            self::appendSourceTokens($dutySources, UserAccessDefaultsService::csvTokens((string)($appDefaults['duty_codes'] ?? '')), 'assigned_app', $appKey);
            self::appendSourceTokens($moduleSources, UserAccessDefaultsService::csvTokens((string)($appDefaults['module_visibility'] ?? '')), 'assigned_app', $appKey);
        }

        foreach ($profileKeys as $profileKey) {
            $profileCfg = UserAccessDefaultsService::accessProfileRegistry()[$profileKey] ?? null;
            if (!is_array($profileCfg)) {
                continue;
            }
            self::appendSourceTokens($permissionSources, self::normalizeTokenArray((array)($profileCfg['permissions'] ?? [])), 'role_pack', $profileKey);
            self::appendSourceTokens($viewSources, self::normalizeTokenArray((array)($profileCfg['view_access'] ?? [])), 'role_pack', $profileKey);
            self::appendSourceTokens($tableSources, self::normalizeTokenArray((array)($profileCfg['table_access'] ?? [])), 'role_pack', $profileKey);
            self::appendSourceTokens($chartSources, self::normalizeTokenArray((array)($profileCfg['chart_access'] ?? [])), 'role_pack', $profileKey);
            self::appendSourceTokens($dutySources, self::normalizeTokenArray((array)($profileCfg['duty_codes'] ?? [])), 'role_pack', $profileKey);
            self::appendSourceTokens($moduleSources, self::normalizeTokenArray((array)($profileCfg['module_visibility'] ?? [])), 'role_pack', $profileKey);
        }

        foreach ($crossAccess as $bundleKey => $level) {
            $bundleCfg = UserAccessDefaultsService::CROSS_FUNCTIONAL_BUNDLES[$bundleKey] ?? null;
            if (!is_array($bundleCfg)) {
                continue;
            }
            $rank = array_search($level, UserAccessDefaultsService::CROSS_PERMISSION_LEVELS, true);
            if ($rank === false) {
                $rank = 0;
            }
            foreach (UserAccessDefaultsService::CROSS_PERMISSION_LEVELS as $idx => $candidateLevel) {
                if ($idx > $rank) {
                    break;
                }
                $caps = (array)($bundleCfg['levels'][$candidateLevel] ?? []);
                $sourceName = $bundleKey . ':' . $candidateLevel;
                self::appendSourceTokens($permissionSources, self::normalizeTokenArray((array)($caps['permissions'] ?? [])), 'cross_bundle', $sourceName);
                self::appendSourceTokens($viewSources, self::normalizeTokenArray((array)($caps['view_access'] ?? [])), 'cross_bundle', $sourceName);
                self::appendSourceTokens($tableSources, self::normalizeTokenArray((array)($caps['table_access'] ?? [])), 'cross_bundle', $sourceName);
                self::appendSourceTokens($chartSources, self::normalizeTokenArray((array)($caps['chart_access'] ?? [])), 'cross_bundle', $sourceName);
                self::appendSourceTokens($dutySources, self::normalizeTokenArray((array)($caps['duty_codes'] ?? [])), 'cross_bundle', $sourceName);
                self::appendSourceTokens($moduleSources, self::normalizeTokenArray((array)($caps['module_visibility'] ?? [])), 'cross_bundle', $sourceName);
            }
        }

        self::appendSourceTokens($permissionSources, $manualPermissionExtras, 'manual', 'manual override');
        self::appendSourceTokens($viewSources, $manualViewExtras, 'manual', 'manual override');
        self::appendSourceTokens($tableSources, $manualTableExtras, 'manual', 'manual override');
        self::appendSourceTokens($chartSources, $manualChartExtras, 'manual', 'manual override');
        self::appendSourceTokens($dutySources, $manualDutyExtras, 'manual', 'manual override');
        self::appendSourceTokens($moduleSources, $manualModuleExtras, 'manual', 'manual override');

        $effective = [
            'permissions' => $effectivePermissions,
            'view_access' => $effectiveViews,
            'table_access' => $effectiveTables,
            'chart_access' => $effectiveCharts,
            'duty_codes' => $effectiveDutyCodes,
            'module_visibility' => $effectiveModules,
            'cross_functional_access' => $crossAccess,
        ];

        $permissionTrace = self::buildPermissionTraceAudit($effectivePermissions, $permissionSources, $primaryBaselinePermissions, $authorityRole);
        $areaAudit = self::buildAreaAccessAudit($effective, $permissionSources, $primaryBaselinePermissions, $authorityRole);
        $visibilityAudit = self::buildVisibilityAudit($effective, $viewSources, $tableSources, $chartSources, $dutySources, $moduleSources);

        $manualOverrides = [];
        if (UserAccessDefaultsService::normalizeMode((string)($row['dashboard_mode'] ?? 'auto')) === 'manual') {
            $manualOverrides[] = 'Dashboard';
        }
        if (UserAccessDefaultsService::normalizeMode((string)($row['default_app_mode'] ?? 'auto')) === 'manual') {
            $manualOverrides[] = 'Default App';
        }
        if (UserAccessDefaultsService::normalizeMode((string)($row['landing_mode'] ?? 'auto')) === 'manual') {
            $manualOverrides[] = 'Landing';
        }
        if (UserAccessDefaultsService::normalizeMode((string)($row['access_profiles_mode'] ?? 'auto')) === 'manual') {
            $manualOverrides[] = 'Permission Packs';
        }
        if (UserAccessDefaultsService::normalizeMode((string)($row['module_visibility_mode'] ?? 'auto')) === 'manual') {
            $manualOverrides[] = 'Module Visibility';
        }
        if (!empty($manualPermissionExtras)) {
            $manualOverrides[] = 'Permissions';
        }
        if (!empty($manualViewExtras)) {
            $manualOverrides[] = 'Views';
        }
        if (!empty($manualTableExtras)) {
            $manualOverrides[] = 'Tables';
        }
        if (!empty($manualChartExtras)) {
            $manualOverrides[] = 'Charts';
        }
        if (!empty($manualDutyExtras)) {
            $manualOverrides[] = 'Duty Codes';
        }

        $elevatedTokens = [];
        foreach ($permissionTrace as $traceRow) {
            if (empty($traceRow['granted'])) {
                continue;
            }
            $flags = array_map('strtolower', (array)($traceRow['flags'] ?? []));
            if (in_array('elevated', $flags, true) || in_array('admin-level', $flags, true)) {
                $elevatedTokens[] = (string)($traceRow['token'] ?? '');
            }
        }

        $hasAdminLike = $authorityRole !== 'app_user';
        foreach ($permissionTrace as $traceRow) {
            $flags = array_map('strtolower', (array)($traceRow['flags'] ?? []));
            if (in_array('admin-level', $flags, true) && !empty($traceRow['granted'])) {
                $hasAdminLike = true;
                break;
            }
        }

        $shapeTags = [];
        $additionalPacks = array_values(array_diff($profileKeys, $primaryRolePackKeys));
        if (empty($additionalPacks) && empty($crossAccess) && empty($manualOverrides) && empty($elevatedTokens)) {
            $shapeTags[] = 'Baseline';
        }
        if (!empty($crossAccess)) {
            $shapeTags[] = 'Cross-functional';
        }
        if (!empty($manualOverrides) || !empty($additionalPacks)) {
            $shapeTags[] = 'Custom';
        }
        if (!empty($elevatedTokens)) {
            $shapeTags[] = 'Elevated';
        }
        if ($hasAdminLike) {
            $shapeTags[] = 'Admin-like';
        }
        if (str_contains(strtolower((string)($row['email'] ?? '')), 'test')) {
            $shapeTags[] = 'Test/Super User';
        }

        $crossSummary = [];
        foreach ($crossAccess as $bundleKey => $level) {
            $label = (string)((UserAccessDefaultsService::CROSS_FUNCTIONAL_BUNDLES[$bundleKey]['label'] ?? $bundleKey));
            $crossSummary[] = $label . ' (' . ucfirst((string)$level) . ')';
        }

        return [
            'merge_order' => 'account class -> apps -> role packs -> cross bundles -> advanced overrides',
            'effective' => $effective,
            'baseline_deviation' => [
                'account_class' => $accountClass,
                'authority_role' => $authorityRole,
                'operational_role' => UserAccessDefaultsService::normalizeOperationalRole($role),
                'dashboard_type' => UserAccessDefaultsService::normalizeDashboardType((string)($row['dashboard_type'] ?? ''), $authorityRole, UserAccessDefaultsService::roleSlug($role)),
                'default_app' => $defaultApp,
                'default_landing' => '/',
                'baseline_packs' => array_values($primaryRolePackKeys),
                'selected_packs' => array_values($profileKeys),
                'additional_packs' => $additionalPacks,
                'cross_functional' => $crossSummary,
                'manual_overrides' => array_values(array_unique($manualOverrides)),
                'elevated_tokens' => array_slice(array_values(array_unique($elevatedTokens)), 0, 8),
                'shape_tags' => array_values(array_unique($shapeTags)),
            ],
            'areas' => $areaAudit,
            'permission_trace' => $permissionTrace,
            'visibility_trace' => $visibilityAudit,
        ];
    }

    public static function buildPermissionTraceAudit(array $effectivePermissions, array $permissionSources, array $primaryBaselinePermissions, string $authorityRole): array
    {
        $catalog = [];
        foreach (UserAccessDefaultsService::ACCOUNT_CLASS_BASELINES as $cfg) {
            foreach (UserAccessDefaultsService::csvTokens((string)($cfg['permissions'] ?? '')) as $token) {
                $catalog[$token] = $token;
            }
        }
        foreach (UserAccessDefaultsService::accessProfileRegistry() as $cfg) {
            foreach (self::normalizeTokenArray((array)($cfg['permissions'] ?? [])) as $token) {
                $catalog[$token] = $token;
            }
        }
        foreach (UserAccessDefaultsService::CROSS_FUNCTIONAL_BUNDLES as $bundleCfg) {
            foreach ((array)($bundleCfg['levels'] ?? []) as $caps) {
                foreach (self::normalizeTokenArray((array)($caps['permissions'] ?? [])) as $token) {
                    $catalog[$token] = $token;
                }
            }
        }
        foreach ($effectivePermissions as $token) {
            $catalog[$token] = $token;
        }

        $effectiveSet = array_fill_keys($effectivePermissions, true);
        $baselineSet = array_fill_keys($primaryBaselinePermissions, true);
        ksort($catalog);

        $rows = [];
        foreach (array_values($catalog) as $token) {
            $granted = isset($effectiveSet[$token]);
            $sources = $granted ? (array)($permissionSources[$token] ?? []) : [];
            $primarySource = self::primarySource($sources);
            $flags = self::classifyFlags($token, $sources, isset($baselineSet[$token]), $authorityRole);
            $rows[] = [
                'token' => $token,
                'granted' => $granted,
                'source_type' => (string)($primarySource['type'] ?? '-'),
                'source_name' => (string)($primarySource['name'] ?? '-'),
                'authority' => self::authorityLevelForToken($token),
                'sources' => self::sourceLabels($sources),
                'flags' => $flags,
            ];
        }

        return $rows;
    }

    public static function buildAreaAccessAudit(array $effective, array $permissionSources, array $primaryBaselinePermissions, string $authorityRole): array
    {
        $permissionSet = array_fill_keys((array)($effective['permissions'] ?? []), true);
        $baselineSet = array_fill_keys($primaryBaselinePermissions, true);
        $crossGrants = (array)($effective['cross_functional_access'] ?? []);

        $areas = [
            'Order / Planning' => [
                'view' => ['daily_orders.360.view', 'products.360.view'],
                'work' => ['workflow.production_plan.submit', 'workflow.assembly_plan.submit'],
                'approve' => ['workflow.production_plan.approve', 'workflow.assembly_plan.approve'],
                'manage' => ['ops.cockpit.view'],
            ],
            'Production' => [
                'view' => ['machines.leader.view'],
                'work' => ['workflow.production_plan.submit'],
                'approve' => ['workflow.production_plan.approve'],
                'manage' => ['workflow.production_plan.cancel', 'workflow.production_plan.hold', 'workflow.production_plan.resume'],
            ],
            'Assembly' => [
                'view' => ['workflow.assembly_plan.submit'],
                'work' => ['workflow.assembly_plan.submit'],
                'approve' => ['workflow.assembly_plan.approve'],
                'manage' => ['workflow.assembly_plan.cancel', 'workflow.assembly_plan.hold', 'workflow.assembly_plan.resume'],
            ],
            'QC' => [
                'view' => ['qc_entries.leader.view'],
                'work' => ['workflow.qc_entry.submit'],
                'approve' => ['workflow.qc_entry.approve'],
                'manage' => ['workflow.qc_entry.cancel'],
            ],
            'Dispatch' => [
                'view' => ['dispatch_entries.leader.view'],
                'work' => ['workflow.dispatch_entry.submit', 'dispatch_entries.quick_status', 'dispatch_entries.transition'],
                'approve' => ['workflow.dispatch_entry.approve', 'workflow.dispatch_entry.handoff'],
                'manage' => ['workflow.dispatch_entry.cancel', 'workflow.dispatch_entry.hold', 'workflow.dispatch_entry.resume'],
            ],
            'Ops' => [
                'view' => ['ops.my_work.view'],
                'work' => ['ops.my_work.view'],
                'approve' => ['ops.approval_inbox.view'],
                'manage' => ['ops.notifications.manage'],
            ],
            'Admin' => [
                'view' => ['admin.tools.access'],
                'work' => ['acl.manage'],
                'approve' => ['acl.manage'],
                'manage' => ['admin.tools.access', 'acl.manage'],
            ],
            'Reporting' => [
                'view' => ['products.360.view', 'daily_orders.360.view'],
                'work' => [],
                'approve' => [],
                'manage' => ['ops.cockpit.view'],
            ],
            'Notifications' => [
                'view' => ['ops.notifications.view'],
                'work' => [],
                'approve' => [],
                'manage' => ['ops.notifications.manage'],
            ],
            'Approvals' => [
                'view' => ['ops.approval_inbox.view'],
                'work' => [],
                'approve' => ['workflow.production_plan.approve', 'workflow.assembly_plan.approve', 'workflow.qc_entry.approve', 'workflow.dispatch_entry.approve'],
                'manage' => ['workflow.production_plan.finalize', 'workflow.assembly_plan.finalize', 'workflow.qc_entry.finalize', 'workflow.dispatch_entry.finalize'],
            ],
        ];

        $rows = [];
        foreach ($areas as $areaName => $rules) {
            $sourceTokens = [];
            $cells = [];
            foreach (['view', 'work', 'approve', 'manage'] as $action) {
                $granted = false;
                foreach ((array)($rules[$action] ?? []) as $token) {
                    $tk = strtolower(trim((string)$token));
                    if ($tk === '' || !isset($permissionSet[$tk])) {
                        continue;
                    }
                    $granted = true;
                    $sourceTokens[] = $tk;
                }
                $cells[$action] = $granted;
            }

            $sources = [];
            foreach (array_values(array_unique($sourceTokens)) as $token) {
                foreach ((array)($permissionSources[$token] ?? []) as $src) {
                    $sources[] = $src;
                }
            }

            $flags = [];
            foreach (array_values(array_unique($sourceTokens)) as $token) {
                $tokenFlags = self::classifyFlags($token, (array)($permissionSources[$token] ?? []), isset($baselineSet[$token]), $authorityRole);
                foreach ($tokenFlags as $flag) {
                    $flags[$flag] = $flag;
                }
            }
            if (!empty($crossGrants)) {
                $areaKey = strtolower(str_replace([' / ', ' '], ['_', '_'], $areaName));
                foreach ($crossGrants as $bundle => $_level) {
                    if (str_contains((string)$bundle, $areaKey === 'order_planning' ? 'order' : $areaKey)) {
                        $flags['Cross-functional'] = 'Cross-functional';
                    }
                }
            }

            $rows[] = [
                'area' => $areaName,
                'view' => (bool)$cells['view'],
                'work' => (bool)$cells['work'],
                'approve' => (bool)$cells['approve'],
                'manage' => (bool)$cells['manage'],
                'source' => implode(', ', self::sourceLabels($sources)),
                'flags' => array_values($flags),
            ];
        }

        return $rows;
    }

    public static function buildVisibilityAudit(array $effective, array $viewSources, array $tableSources, array $chartSources, array $dutySources, array $moduleSources): array
    {
        $rows = [];

        $surfaceMap = [
            'Module' => ['tokens' => (array)($effective['module_visibility'] ?? []), 'sources' => $moduleSources],
            'View' => ['tokens' => (array)($effective['view_access'] ?? []), 'sources' => $viewSources],
            'Table' => ['tokens' => (array)($effective['table_access'] ?? []), 'sources' => $tableSources],
            'Chart' => ['tokens' => (array)($effective['chart_access'] ?? []), 'sources' => $chartSources],
            'Duty Code' => ['tokens' => (array)($effective['duty_codes'] ?? []), 'sources' => $dutySources],
        ];

        foreach ($surfaceMap as $surfaceType => $cfg) {
            $grantedSet = array_fill_keys((array)($cfg['tokens'] ?? []), true);
            $sourceTokens = [];
            foreach ((array)($cfg['sources'] ?? []) as $token => $_list) {
                $sourceTokens[(string)$token] = (string)$token;
            }
            foreach ((array)($cfg['tokens'] ?? []) as $token) {
                $sourceTokens[(string)$token] = (string)$token;
            }
            ksort($sourceTokens);
            foreach (array_values($sourceTokens) as $token) {
                $sources = (array)(($cfg['sources'] ?? [])[$token] ?? []);
                $rows[] = [
                    'surface_type' => $surfaceType,
                    'token' => $token,
                    'granted' => isset($grantedSet[$token]),
                    'source' => implode(', ', self::sourceLabels($sources)),
                ];
            }
        }

        return $rows;
    }

    public static function appendSourceTokens(array &$sourceMap, array $tokens, string $sourceType, string $sourceName): void
    {
        foreach ($tokens as $token) {
            $tk = strtolower(trim((string)$token));
            if ($tk === '') {
                continue;
            }
            if (!isset($sourceMap[$tk])) {
                $sourceMap[$tk] = [];
            }
            $dedupeKey = $sourceType . '|' . $sourceName;
            $seen = false;
            foreach ($sourceMap[$tk] as $entry) {
                if (((string)($entry['type'] ?? '')) . '|' . ((string)($entry['name'] ?? '')) === $dedupeKey) {
                    $seen = true;
                    break;
                }
            }
            if ($seen) {
                continue;
            }
            $sourceMap[$tk][] = ['type' => $sourceType, 'name' => $sourceName];
        }
    }

    public static function primarySource(array $sources): array
    {
        if (empty($sources)) {
            return [];
        }
        usort($sources, static function (array $a, array $b): int {
            $aType = (string)($a['type'] ?? '');
            $bType = (string)($b['type'] ?? '');
            $aRank = self::SOURCE_PRIORITY[$aType] ?? 0;
            $bRank = self::SOURCE_PRIORITY[$bType] ?? 0;
            if ($aRank === $bRank) {
                return strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
            }
            return $bRank <=> $aRank;
        });
        return $sources[0] ?? [];
    }

    public static function sourceLabels(array $sources): array
    {
        $labels = [];
        foreach ($sources as $src) {
            $type = (string)($src['type'] ?? '');
            $name = (string)($src['name'] ?? '');
            if ($type === '' || $name === '') {
                continue;
            }
            $prefix = match ($type) {
                'assigned_app' => 'assigned_app',
                'role_pack' => 'role_pack',
                'account_class' => 'account_class',
                'manual', 'advanced_override' => 'manual_override',
                'cross_bundle' => 'cross_bundle',
                default => $type,
            };
            $labels[$type . ':' . $name] = $prefix . ':' . $name;
        }
        return array_values($labels);
    }

    public static function normalizeOperatorViewsCsv(string $csv): ?string
    {
        $allowed = array_flip([
            'dashboard', 'work-entry', 'data-exchange', 'critical', 'recent', 'tasks',
            'production', 'demand', 'orders', 'parts', 'coverage', 'machines',
            'processing', 'assembly', 'qc',
            'fulfillment', 'preparation', 'dispatch',
            'materials', 'handoff', 'account', 'notifications', 'messages', 'preferences',
            'sbaio',
        ]);
        $aliases = [
            'parts-detail' => 'parts',
            'dispatch-detail' => 'dispatch',
            'dispatch-adapter' => 'dispatch',
            'alerts' => 'notifications',
        ];
        $out = [];
        foreach (UserAccessDefaultsService::csvTokens($csv) as $token) {
            $token = $aliases[$token] ?? $token;
            if (isset($allowed[$token])) {
                $out[$token] = $token;
            }
        }
        $out['dashboard'] = 'dashboard';
        $out['account'] = 'account';
        return UserAccessDefaultsService::nullIfEmpty(implode(',', array_values($out)));
    }

    public static function classifyFlags(string $token, array $sources, bool $inBaseline, string $authorityRole): array
    {
        $flags = [];
        foreach ($sources as $src) {
            $type = (string)($src['type'] ?? '');
            if ($type === 'cross_bundle') {
                $flags['Cross-functional'] = 'Cross-functional';
            }
            if ($type === 'manual' || $type === 'advanced_override') {
                $flags['Manual override'] = 'Manual override';
            }
        }
        if (!$inBaseline && $authorityRole === 'app_user') {
            $flags['Elevated'] = 'Elevated';
        }
        if (
            str_starts_with($token, 'admin.')
            || $token === 'acl.manage'
            || str_contains($token, '.cancel')
            || str_contains($token, '.finalize')
            || str_contains($token, '.hold')
            || str_contains($token, '.resume')
        ) {
            $flags['Admin-level'] = 'Admin-level';
        }
        return array_values($flags);
    }

    public static function authorityLevelForToken(string $token): string
    {
        if (
            str_starts_with($token, 'admin.')
            || $token === 'acl.manage'
            || str_contains($token, '.cancel')
            || str_contains($token, '.finalize')
        ) {
            return 'High';
        }
        if (str_contains($token, '.approve') || str_contains($token, '.reject') || str_contains($token, '.handoff')) {
            return 'Elevated';
        }
        if (str_contains($token, '.submit') || str_contains($token, '.manage')) {
            return 'Standard';
        }
        return 'View';
    }

    public static function allowedSurfaceClassesForAccountType(string $authorityRole): array
    {
        return self::ALLOWED_SURFACE_CLASSES_BY_ACCOUNT[$authorityRole]
            ?? self::ALLOWED_SURFACE_CLASSES_BY_ACCOUNT['app_user'];
    }

    public static function surfaceClassForToken(string $surfaceType, string $token): string
    {
        $tk = strtolower(trim($token));
        if ($tk === '') {
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'permission') {
            if (in_array($tk, self::GOVERNANCE_PERMISSION_TOKENS, true) || str_starts_with($tk, 'admin.')) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (
                str_contains($tk, '.assign_owner')
                || str_contains($tk, '.escalate')
                || str_contains($tk, '.approve')
                || str_contains($tk, '.reject')
                || str_contains($tk, '.finalize')
                || str_contains($tk, '.cancel')
                || str_contains($tk, '.hold')
                || str_contains($tk, '.resume')
                || str_contains($tk, '.override_lock')
                || str_contains($tk, '.handoff')
            ) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            if (in_array($tk, self::SUPERVISORY_PERMISSION_TOKENS, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'duty_code') {
            if (in_array($tk, self::GOVERNANCE_DUTY_CODES, true)) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (in_array($tk, self::SUPERVISORY_DUTY_CODES, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'view') {
            if (in_array($tk, self::GOVERNANCE_VIEW_TOKENS, true)) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (in_array($tk, self::SUPERVISORY_VIEW_TOKENS, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'table') {
            if (in_array($tk, self::GOVERNANCE_TABLE_TOKENS, true)) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (in_array($tk, self::SUPERVISORY_TABLE_TOKENS, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'chart') {
            if (in_array($tk, self::GOVERNANCE_CHART_TOKENS, true)) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (in_array($tk, self::SUPERVISORY_CHART_TOKENS, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        if ($surfaceType === 'module') {
            if (in_array($tk, self::GOVERNANCE_MODULE_TOKENS, true)) {
                return self::SURFACE_CLASS_GOVERNANCE;
            }
            if (in_array($tk, self::SUPERVISORY_MODULE_TOKENS, true)) {
                return self::SURFACE_CLASS_SUPERVISORY;
            }
            return self::SURFACE_CLASS_OPERATIONAL;
        }

        return self::SURFACE_CLASS_OPERATIONAL;
    }

    public static function filterGeneratedTokensForAccountType(array $tokens, string $surfaceType, string $authorityRole): array
    {
        $allowedClasses = array_fill_keys(self::allowedSurfaceClassesForAccountType($authorityRole), true);
        $filtered = [];
        foreach ($tokens as $token) {
            $tk = strtolower(trim((string)$token));
            if ($tk === '') {
                continue;
            }
            $class = self::surfaceClassForToken($surfaceType, $tk);
            if (isset($allowedClasses[$class])) {
                $filtered[$tk] = $tk;
            }
        }
        return array_values($filtered);
    }

    public static function tokensDifference(array $left, array $right): array
    {
        $rightSet = array_fill_keys($right, true);
        $out = [];
        foreach ($left as $token) {
            if (!isset($rightSet[$token])) {
                $out[$token] = $token;
            }
        }
        return array_values($out);
    }

    public static function normalizeTokenArray(array $tokens): array
    {
        $out = [];
        foreach ($tokens as $token) {
            $v = strtolower(trim((string)$token));
            if ($v === '') {
                continue;
            }
            $out[$v] = $v;
        }
        return array_values($out);
    }
}
