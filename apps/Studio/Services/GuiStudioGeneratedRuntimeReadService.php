<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio generated-module runtime reads
 * (extracted Pass 274 from GuiStudioService; behavior verbatim).
 * Read-only: module definitions and definition loading, runtime
 * data/contract/workflow/SLA enrichment, app lifecycle entries,
 * generated app listing, studio registry apps and dashboard
 * task aggregation. Submission writes, workflow transitions and
 * persistence stay in their owning services/facade paths;
 * GuiStudioService keeps delegating facades. Storage constants
 * are mirrored here and must stay in sync with facade copies.
 */
final class GuiStudioGeneratedRuntimeReadService
{
    private const GENERATED_ROOT = 'apps/Generated';

    private const APPSTUDIO_STORAGE_ROOT = 'storage/appstudio';

    public static function generatedModuleDefinitions(bool $enabledOnly = true): array
    {
        $root = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . self::GENERATED_ROOT;
        if (!is_dir($root)) {
            return [];
        }
        $appRegistry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();

        $definitions = [];
        foreach (glob($root . '/*/*/manifest.json') ?: [] as $manifestFile) {
            if (!is_file($manifestFile)) {
                continue;
            }
            if (basename(dirname(dirname($manifestFile))) === 'tmp') {
                continue;
            }
            $raw = @file_get_contents($manifestFile);
            if ($raw === false || $raw === '') {
                continue;
            }
            $manifest = json_decode($raw, true);
            if (!is_array($manifest) || (string)($manifest['schema_version'] ?? '') !== 'studio.generated-module.v1') {
                continue;
            }
            $generatedBy = strtolower(trim((string)($manifest['generated_by'] ?? '')));
            $managed = $generatedBy === 'studio';
            $appKey = StudioMetadataService::generatedKey((string)($manifest['app_key'] ?? ''));
            $moduleKey = StudioMetadataService::generatedKey((string)($manifest['module_key'] ?? ''));
            $routePath = trim((string)($manifest['route_path'] ?? ''));
            if ($appKey === '' || $moduleKey === '' || !GuiStudioGeneratedApplyPlanService::isSafeGeneratedRoutePath($routePath)) {
                continue;
            }
            $registryEntry = is_array($appRegistry[$appKey] ?? null) ? $appRegistry[$appKey] : [];
            if ($enabledOnly) {
                if ((string)($registryEntry['status'] ?? '') !== 'enabled') {
                    continue;
                }
                if (empty($registryEntry['publish_approved'])) {
                    continue;
                }
                $registryModules = is_array($registryEntry['modules'] ?? null) ? $registryEntry['modules'] : [];
                if (!in_array($moduleKey, array_map('strval', $registryModules), true)) {
                    continue;
                }
            }
            $moduleDir = dirname($manifestFile);
            $viewFile = basename((string)($manifest['view_file'] ?? 'index.php'));
            if (!preg_match('/^[a-z0-9_\\-]+\\.php$/i', $viewFile)) {
                $viewFile = 'index.php';
            }
            $statusLabel = (string)($registryEntry['status'] ?? '');
            if (!$managed) {
                $statusLabel = 'unmanaged';
            } elseif ($statusLabel === 'enabled' && empty($registryEntry['publish_approved'])) {
                $statusLabel = 'pending_publish';
            }
            $definitions[] = [
                'app_key' => $appKey,
                'module_key' => $moduleKey,
                'display_name' => (string)($manifest['display_name'] ?? StudioMetadataService::displayName($moduleKey)),
                'section' => (string)($manifest['navigation']['section'] ?? StudioMetadataService::displayName($appKey)),
                'label' => (string)($manifest['navigation']['label'] ?? $manifest['display_name'] ?? StudioMetadataService::displayName($moduleKey)),
                'route_path' => $routePath,
                'namespace' => 'generated_' . $appKey . '_' . $moduleKey,
                'views_path' => $moduleDir . '/Views',
                'view_file' => $viewFile,
                'manifest_path' => str_replace(rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/', '', $manifestFile),
                'status' => $statusLabel,
                'current_version' => (string)($registryEntry['current_version'] ?? ''),
                'managed' => $managed,
                'origin' => $generatedBy !== '' ? $generatedBy : 'unmanaged',
                'publish_approved' => !empty($registryEntry['publish_approved']),
                'publish_decision_id' => (string)($registryEntry['publish_decision_id'] ?? ''),
                'fields' => GuiStudioGeneratedApplyPlanService::normalizeGeneratedFields(is_array($manifest['fields'] ?? null) ? $manifest['fields'] : []),
            ];
        }

        usort($definitions, static fn (array $a, array $b): int => strcmp((string)$a['route_path'], (string)$b['route_path']));
        return $definitions;
    }

    public static function generatedModuleDefinitionByKeys(string $appKey, string $moduleKey, bool $enabledOnly = true): ?array
    {
        $safeAppKey = StudioMetadataService::generatedKey($appKey);
        $safeModuleKey = StudioMetadataService::generatedKey($moduleKey);
        if ($safeAppKey === '' || $safeModuleKey === '') {
            return null;
        }

        foreach (self::generatedModuleDefinitions($enabledOnly) as $definition) {
            if (!is_array($definition)) {
                continue;
            }
            if ((string)($definition['app_key'] ?? '') === $safeAppKey && (string)($definition['module_key'] ?? '') === $safeModuleKey) {
                return $definition;
            }
        }

        return null;
    }

    public static function resolveGeneratedRuntimeRole(array $user): string
    {
        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? $user['account_type'] ?? '')));
        $role = strtolower(trim((string)($user['role'] ?? '')));

        if (in_array($authorityRole, ['platform_admin', 'app_admin', 'sysadmin'], true) || in_array($role, ['admin', 'manager'], true)) {
            return 'admin';
        }

        if (str_contains($authorityRole, 'dispatch') || str_contains($role, 'dispatch')) {
            return 'dispatch';
        }

        if (str_contains($authorityRole, 'qc') || str_contains($authorityRole, 'quality') || str_contains($role, 'qc') || str_contains($role, 'quality')) {
            return 'qc';
        }

        if (in_array($authorityRole, ['app_user', 'operator', 'leader'], true) || str_contains($authorityRole, 'operator') || str_contains($role, 'operator')) {
            return 'operator';
        }

        return 'read_only';
    }

    public static function generatedRuntimeWorkflow(array $module = []): array
    {
        $sla = self::generatedRuntimeSlaConfig($module);
        return [
            'status_field' => 'status',
            'states' => ['draft', 'in_progress', 'completed', 'approved', 'dispatched'],
            'transitions' => [
                'draft' => ['in_progress'],
                'in_progress' => ['completed'],
                'completed' => ['approved'],
                'approved' => ['dispatched'],
                'dispatched' => [],
            ],
            'transition_roles' => [
                'draft->in_progress' => ['operator', 'admin'],
                'in_progress->completed' => ['admin'],
                'completed->approved' => ['qc', 'admin'],
                'approved->dispatched' => ['dispatch', 'admin'],
            ],
            'editable_roles' => ['operator', 'admin'],
            'max_time_per_state' => $sla,
        ];
    }

    public static function generatedRuntimeCanEdit(string $runtimeRole): bool
    {
        $role = strtolower(trim($runtimeRole));
        $workflow = self::generatedRuntimeWorkflow();
        $editableRoles = array_map('strval', (array)($workflow['editable_roles'] ?? []));
        return in_array($role, $editableRoles, true);
    }

    public static function generatedRuntimeAllowedTransitions(string $runtimeRole, string $fromStatus): array
    {
        $role = strtolower(trim($runtimeRole));
        $from = self::normalizeGeneratedWorkflowStatus($fromStatus);
        $workflow = self::generatedRuntimeWorkflow();
        $transitions = is_array($workflow['transitions'] ?? null) ? $workflow['transitions'] : [];
        $transitionRoles = is_array($workflow['transition_roles'] ?? null) ? $workflow['transition_roles'] : [];
        $candidates = array_values(array_filter((array)($transitions[$from] ?? []), 'is_string'));

        $allowed = [];
        foreach ($candidates as $candidate) {
            $candidateState = self::normalizeGeneratedWorkflowStatus((string)$candidate);
            if ($candidateState === '' || $candidateState === $from) {
                continue;
            }
            $mapKey = $from . '->' . $candidateState;
            $roles = array_values(array_filter((array)($transitionRoles[$mapKey] ?? []), 'is_string'));
            if ($roles === [] || in_array($role, $roles, true)) {
                $allowed[] = $candidateState;
            }
        }

        return array_values(array_unique($allowed));
    }

    public static function generatedRuntimeContract(array $module, array $runtimeData): array
    {
        $fields = GuiStudioGeneratedApplyPlanService::normalizeGeneratedFields(is_array($runtimeData['fields'] ?? null) ? $runtimeData['fields'] : []);
        $rows = is_array($runtimeData['rows'] ?? null) ? array_values(array_filter($runtimeData['rows'], 'is_array')) : [];
        $primaryField = (string)($fields[0]['key'] ?? '');

        $layout = [
            'type' => 'grid',
            'columns' => 12,
            'rows' => 'auto',
            'items' => [
                [
                    'id' => 'filter_1',
                    'component' => 'filter',
                    'x' => 0,
                    'y' => 0,
                    'w' => 3,
                    'h' => 3,
                    'group' => 'controls',
                    'props' => [
                        'label' => 'Filter',
                        'field' => $primaryField,
                        'placeholder' => 'Type to filter',
                    ],
                    'data_binding' => 'module.rows',
                ],
                [
                    'id' => 'kpi_card_1',
                    'component' => 'kpi_card',
                    'x' => 3,
                    'y' => 0,
                    'w' => 3,
                    'h' => 3,
                    'group' => 'summary',
                    'props' => [
                        'label' => 'Records',
                        'value' => (string)count($rows),
                        'delta' => '',
                    ],
                    'data_binding' => 'module.metrics.total',
                ],
                [
                    'id' => 'form_1',
                    'component' => 'form',
                    'x' => 6,
                    'y' => 0,
                    'w' => 6,
                    'h' => 4,
                    'group' => 'actions',
                    'props' => [
                        'title' => 'Create Record',
                        'submit_label' => 'Save',
                        'show_required' => true,
                    ],
                    'data_binding' => 'module.fields',
                ],
                [
                    'id' => 'table_main',
                    'component' => 'table',
                    'x' => 0,
                    'y' => 4,
                    'w' => 12,
                    'h' => 7,
                    'group' => 'data',
                    'props' => [
                        'title' => (string)($module['display_name'] ?? 'Data Table'),
                        'sample_rows' => 8,
                        'density' => 'comfortable',
                    ],
                    'data_binding' => 'module.rows',
                ],
            ],
            'relations' => [
                ['source_id' => 'filter_1', 'target_id' => 'table_main', 'type' => 'filter_to_table'],
                ['source_id' => 'filter_1', 'target_id' => 'kpi_card_1', 'type' => 'filter_to_kpi'],
                ['source_id' => 'form_1', 'target_id' => 'table_main', 'type' => 'form_refresh_table'],
                ['source_id' => 'table_main', 'target_id' => 'kpi_card_1', 'type' => 'table_to_kpi_derived'],
            ],
        ];

        return [
            'layout' => $layout,
            'component_registry' => [
                'version' => 'runtime.generated.v1',
                'components' => ['filter', 'table', 'form', 'kpi_card'],
            ],
            'workflow' => self::generatedRuntimeWorkflow($module),
        ];
    }

    public static function generatedAppLifecycleEntries(): array
    {
        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        $entries = [];
        foreach ($registry as $appKey => $entry) {
            $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
            $moduleDetails = [];
            foreach ($modules as $moduleKey) {
                $manifest = GuiStudioApplyExecutionService::loadGeneratedLiveManifest(self::GENERATED_ROOT . '/' . $appKey . '/' . (string)$moduleKey);
                $moduleDetails[] = [
                    'module_key' => (string)$moduleKey,
                    'display_name' => (string)($manifest['display_name'] ?? StudioMetadataService::displayName((string)$moduleKey)),
                    'route_path' => (string)($manifest['route_path'] ?? ''),
                    'files_present' => $manifest !== [],
                ];
            }
            $entries[] = [
                'app_key' => (string)$appKey,
                'display_name' => StudioMetadataService::displayName((string)$appKey),
                'current_version' => (string)($entry['current_version'] ?? ''),
                'status' => (string)($entry['status'] ?? 'disabled'),
                'modules' => $modules,
                'module_details' => $moduleDetails,
                'created_at' => (string)($entry['created_at'] ?? ''),
                'updated_at' => (string)($entry['updated_at'] ?? ''),
            ];
        }
        usort($entries, static fn (array $a, array $b): int => strcmp((string)($a['app_key'] ?? ''), (string)($b['app_key'] ?? '')));
        return $entries;
    }

    public static function listGeneratedAppsWithModules(): array
    {
        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        if ($registry === []) {
            return [];
        }

        $list = [];
        foreach ($registry as $appKey => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $safeAppKey = StudioMetadataService::generatedKey((string)$appKey);
            if ($safeAppKey === '' || $safeAppKey === 'tmp') {
                continue;
            }

            $moduleKeys = [];
            foreach ((array)($entry['modules'] ?? []) as $moduleKey) {
                $safeModuleKey = StudioMetadataService::generatedKey((string)$moduleKey);
                if ($safeModuleKey !== '') {
                    $moduleKeys[] = $safeModuleKey;
                }
            }
            $moduleKeys = array_values(array_unique($moduleKeys));

            $modules = [];
            foreach ($moduleKeys as $moduleKey) {
                $baseRelativePath = self::GENERATED_ROOT . '/' . $safeAppKey . '/' . $moduleKey;
                if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($baseRelativePath)) {
                    continue;
                }
                $baseAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($baseRelativePath);
                $manifest = GuiStudioSnapshotPersistenceService::readJsonFileSafely($baseAbsolutePath . '/manifest.json');
                if (!is_array($manifest) || (string)($manifest['schema_version'] ?? '') !== 'studio.generated-module.v1') {
                    continue;
                }

                $moduleManifest = GuiStudioSnapshotPersistenceService::readJsonFileSafely($baseAbsolutePath . '/module.json');
                $routePath = trim((string)($manifest['route_path'] ?? $moduleManifest['route_path'] ?? ''));
                if ($routePath === '') {
                    $routePath = self::extractGeneratedRoutePathFromFile($baseAbsolutePath . '/routes.php');
                }

                $compileId = trim((string)($moduleManifest['compile_id'] ?? $manifest['compile_id'] ?? $entry['current_version'] ?? ''));
                $snapshotId = trim((string)($manifest['snapshot_id'] ?? $moduleManifest['snapshot_id'] ?? ''));
                $snapshotRecord = $compileId !== '' ? GuiStudioApplyExecutionService::loadGeneratedSnapshotByCompileId($compileId) : [];
                if (!is_array($snapshotRecord) || $snapshotRecord === []) {
                    $snapshotRecord = self::findGeneratedSnapshotByModule($safeAppKey, $moduleKey);
                }
                if ($snapshotId === '') {
                    $snapshotId = trim((string)($snapshotRecord['snapshot_id'] ?? ''));
                }

                $generatedAt = trim((string)($manifest['created_at'] ?? $moduleManifest['created_at'] ?? $snapshotRecord['created_at'] ?? $snapshotRecord['timestamp'] ?? ''));
                $lastUpdated = trim((string)($entry['updated_at'] ?? $snapshotRecord['timestamp'] ?? $generatedAt));
                if ($lastUpdated === '') {
                    $mtime = @filemtime($baseAbsolutePath . '/manifest.json');
                    if ($mtime !== false) {
                        $lastUpdated = gmdate('c', (int)$mtime);
                    }
                }

                $modules[] = [
                    'module_key' => $moduleKey,
                    'display_name' => (string)($manifest['display_name'] ?? StudioMetadataService::displayName($moduleKey)),
                    'route_path' => $routePath,
                    'version' => $compileId !== '' ? $compileId : null,
                    'snapshot_id' => $snapshotId !== '' ? $snapshotId : null,
                    'last_updated' => $lastUpdated !== '' ? $lastUpdated : null,
                ];
            }

            usort($modules, static fn (array $a, array $b): int => strcmp((string)($a['module_key'] ?? ''), (string)($b['module_key'] ?? '')));
            $list[] = [
                'app_key' => $safeAppKey,
                'status' => (string)($entry['status'] ?? 'disabled'),
                'publish_approved' => !empty($entry['publish_approved']),
                'modules' => $modules,
            ];
        }

        usort($list, static fn (array $a, array $b): int => strcmp((string)($a['app_key'] ?? ''), (string)($b['app_key'] ?? '')));
        return $list;
    }

    public static function loadGeneratedModuleDefinition(string $appKey, string $moduleKey): ?array
    {
        $safeAppKey = StudioMetadataService::generatedKey($appKey);
        $safeModuleKey = StudioMetadataService::generatedKey($moduleKey);
        if ($safeAppKey === '' || $safeModuleKey === '') {
            return null;
        }

        $baseRelativePath = self::GENERATED_ROOT . '/' . $safeAppKey . '/' . $safeModuleKey;
        if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($baseRelativePath)) {
            return null;
        }
        $baseAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($baseRelativePath);
        $manifest = GuiStudioSnapshotPersistenceService::readJsonFileSafely($baseAbsolutePath . '/manifest.json');
        $moduleManifest = GuiStudioSnapshotPersistenceService::readJsonFileSafely($baseAbsolutePath . '/module.json');
        if (!is_array($manifest) && !is_array($moduleManifest)) {
            return null;
        }

        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        $registryEntry = is_array($registry[$safeAppKey] ?? null) ? $registry[$safeAppKey] : [];
        $routePath = trim((string)($manifest['route_path'] ?? $moduleManifest['route_path'] ?? ''));
        if ($routePath === '') {
            $routePath = self::extractGeneratedRoutePathFromFile($baseAbsolutePath . '/routes.php');
        }

        $compileId = trim((string)($moduleManifest['compile_id'] ?? $manifest['compile_id'] ?? $registryEntry['current_version'] ?? ''));
        $snapshotRecord = $compileId !== '' ? GuiStudioApplyExecutionService::loadGeneratedSnapshotByCompileId($compileId) : [];
        if (!is_array($snapshotRecord) || $snapshotRecord === []) {
            $snapshotRecord = self::findGeneratedSnapshotByModule($safeAppKey, $safeModuleKey);
        }
        $snapshotId = trim((string)($manifest['snapshot_id'] ?? $moduleManifest['snapshot_id'] ?? $snapshotRecord['snapshot_id'] ?? ''));
        $generatedAt = trim((string)($manifest['created_at'] ?? $snapshotRecord['created_at'] ?? $snapshotRecord['timestamp'] ?? ''));
        $displayName = (string)($manifest['display_name'] ?? $moduleManifest['display_name'] ?? StudioMetadataService::displayName($safeModuleKey));
        $appDisplayName = (string)($manifest['app_display_name'] ?? StudioMetadataService::displayName($safeAppKey));

        $navContract = self::extractGeneratedNavigationContractFromFile($baseAbsolutePath . '/navigation.php');
        $manifestNav = is_array($manifest['navigation'] ?? null) ? $manifest['navigation'] : [];
        $navSection = trim((string)($navContract['section'] ?? $manifestNav['section'] ?? $appDisplayName));
        $navLabel = trim((string)($navContract['label'] ?? $manifestNav['label'] ?? $displayName));
        $navUrl = trim((string)($navContract['url'] ?? $routePath));
        $navKey = trim((string)($navContract['key'] ?? $manifestNav['key'] ?? ($safeAppKey . '.' . $safeModuleKey)));
        $navVisibleIf = trim((string)($navContract['visible_if'] ?? 'role_platform_admin_or_sysadmin'));
        $navOrder = (int)($navContract['order'] ?? $manifestNav['order'] ?? 10);
        $navPriority = (int)($navContract['priority'] ?? $manifestNav['priority'] ?? 100);

        $template = trim((string)($moduleManifest['template'] ?? $manifest['templates']['module'] ?? 'crud_module'));
        $moduleType = self::inferStudioModuleTypeFromTemplate($template);
        $viewKind = self::inferStudioViewKindFromTemplate((string)($manifest['templates']['view'] ?? 'table_view'));

        $defaultRoutePrefix = self::generatedAppRoutePrefix($safeAppKey);
        $defaultLandingPage = $routePath !== '' ? $routePath : $defaultRoutePrefix;
        $createdBy = trim((string)($snapshotRecord['approved_by'] ?? $registryEntry['approved_by'] ?? ''));

        $appManifestBundle = [
            'schema_version' => 'studio.app-manifest.v1',
            'status' => 'draft',
            'app' => [
                'app_key' => $safeAppKey,
                'display_name' => $appDisplayName,
                'app_taxonomy' => 'business_app',
                'owner' => 'platform',
                'description' => 'studio.' . $safeAppKey . '.library.description',
                'route_prefix' => $defaultRoutePrefix,
                'default_landing_page' => $defaultLandingPage,
                'is_active' => (string)($registryEntry['status'] ?? 'disabled') === 'enabled',
            ],
            'governance' => [
                'created_from' => 'erp-app-studio-library',
                'requires_platform_admin_approval' => true,
                'requires_i18n_keys' => true,
                'requires_schema_check' => true,
                'publish_locked' => true,
            ],
            'i18n' => [
                'title_key' => 'app.' . $safeAppKey . '.title',
                'display_name_key' => 'app.' . $safeAppKey . '.display_name',
                'description_key' => 'app.' . $safeAppKey . '.description',
                'supported_locales' => ['en', 'ja', 'ne'],
            ],
            'audit' => [
                'draft_id' => (string)($compileId !== '' ? $compileId : ''),
                'created_by' => $createdBy,
                'created_at' => $generatedAt,
            ],
        ];

        $moduleManifestBundle = [
            'schema_version' => 'studio.module-manifest.v1',
            'status' => 'draft',
            'module' => [
                'app_key' => $safeAppKey,
                'module_key' => $safeModuleKey,
                'display_name' => $displayName,
                'title_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.title',
                'display_name_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.display_name',
                'description' => 'studio.' . $safeModuleKey . '.library.description',
                'module_type' => $moduleType,
                'target_maturity_level' => 'L1',
                'declared_capabilities' => [],
                'route_base' => $routePath !== '' ? $routePath : ($moduleManifest['route_path'] ?? ''),
            ],
            'data_policy' => [
                'surface_mode' => 'readonly_first',
                'mutations_require_csrf' => true,
                'direct_db_mutation_allowed' => false,
            ],
            'contracts' => [
                'owns_routes' => true,
                'owns_views' => true,
                'requires_health_check' => true,
                'requires_localization' => true,
                'requires_permission_policy' => true,
            ],
            'audit' => [
                'draft_id' => (string)($compileId !== '' ? $compileId : ''),
                'created_by' => $createdBy,
                'created_at' => $generatedAt,
            ],
        ];

        $viewManifestBundle = [
            'schema_version' => 'studio.view-manifest.v1',
            'status' => 'draft',
            'view' => [
                'app_key' => $safeAppKey,
                'module_key' => $safeModuleKey,
                'view_key' => 'index',
                'view_kind' => $viewKind,
                'route_path' => $routePath,
                'surface' => 'admin',
                'wrapper' => 'admin',
                'required_role' => 'platform_admin',
                'title_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.index.' . $viewKind . '.title',
                'display_name_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.index.' . $viewKind . '.display_name',
                'description_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.index.' . $viewKind . '.description',
            ],
            'layout' => [
                'kind' => $viewKind,
                'uses_shared_tokens' => true,
                'local_style_system' => false,
            ],
            'data_contract' => [
                'adapter_class' => '',
                'allowed_filters' => [],
                'required_fields' => [],
                'empty_state_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.index.' . $viewKind . '.empty',
            ],
            'security' => [
                'requires_auth' => true,
                'required_role' => 'platform_admin',
                'allowed_roles' => ['platform_admin'],
                'csrf_for_mutations' => true,
                'direct_db_mutation_allowed' => false,
            ],
            'audit' => [
                'draft_id' => (string)($compileId !== '' ? $compileId : ''),
                'created_by' => $createdBy,
                'created_at' => $generatedAt,
            ],
        ];

        $navigationManifestBundle = [
            'schema_version' => 'studio.navigation-manifest.v1',
            'status' => 'draft',
            'navigation' => [
                'scope' => 'admin',
                'owner_app' => $safeAppKey,
                'key' => $navKey,
                'label_key' => 'app.' . $safeAppKey . '.' . $safeModuleKey . '.nav',
                'url' => $navUrl,
                'section' => $navSection,
                'order' => $navOrder,
                'priority' => $navPriority,
                'visible_if' => $navVisibleIf !== '' ? $navVisibleIf : 'role_platform_admin_or_sysadmin',
            ],
            'active_patterns' => [
                'exact' => $navUrl !== '' ? [$navUrl] : [],
                'prefix' => $defaultRoutePrefix !== '' ? [$defaultRoutePrefix] : [],
            ],
            'governance' => [
                'wrapper_confinement_valid' => true,
                'no_cross_layer_escape' => true,
                'publish_locked' => true,
            ],
            'audit' => [
                'draft_id' => (string)($compileId !== '' ? $compileId : ''),
                'created_by' => $createdBy,
                'created_at' => $generatedAt,
            ],
        ];

        return [
            'app_manifest' => $appManifestBundle,
            'module_manifest' => $moduleManifestBundle,
            'view_definition' => $viewManifestBundle,
            'navigation_definition' => $navigationManifestBundle,
            'metadata' => [
                'compile_id' => $compileId,
                'snapshot_id' => $snapshotId,
                'version' => $compileId,
                'generated_at' => $generatedAt,
            ],
        ];
    }

    public static function generatedModuleRuntimeData(array $module, array $query = []): array
    {
        $appKey = StudioMetadataService::generatedKey((string)($module['app_key'] ?? ''));
        $moduleKey = StudioMetadataService::generatedKey((string)($module['module_key'] ?? ''));
        $fields = GuiStudioGeneratedApplyPlanService::normalizeGeneratedFields(is_array($module['fields'] ?? null) ? $module['fields'] : []);
        $provider = self::generatedModuleProvider($module);
        $providerResult = $provider !== null
            ? $provider::records($query)
            : ['rows' => self::loadGeneratedModuleRows($appKey, $moduleKey), 'filters' => [], 'sort' => []];
        $rows = is_array($providerResult['rows'] ?? null) ? array_values(array_filter($providerResult['rows'], 'is_array')) : [];
        $workflow = self::generatedRuntimeWorkflow($module);
        $slaConfig = is_array($workflow['max_time_per_state'] ?? null) ? $workflow['max_time_per_state'] : [];
        $nowTs = time();
        $rows = array_map(static function (array $row) use ($slaConfig, $nowTs): array {
            return self::enrichGeneratedRuntimeTimeIntelligence($row, $slaConfig, $nowTs);
        }, $rows);
        $search = trim((string)($query['q'] ?? ''));
        if ($provider === null && $search !== '') {
            $needle = strtolower($search);
            $rows = array_values(array_filter($rows, static function (array $row) use ($needle): bool {
                foreach ($row as $value) {
                    if (str_contains(strtolower((string)$value), $needle)) {
                        return true;
                    }
                }
                return false;
            }));
        }

        $editId = trim((string)($query['edit'] ?? ''));
        $editRow = [];
        if ($editId !== '') {
            foreach ($rows as $row) {
                if ((string)($row['id'] ?? '') === $editId) {
                    $editRow = $row;
                    break;
                }
            }
        }

        $flash = [];
        if (isset($_SESSION['generated_module_flash']) && is_array($_SESSION['generated_module_flash'])) {
            $sessionFlash = $_SESSION['generated_module_flash'];
            if ((string)($sessionFlash['route_path'] ?? '') === (string)($module['route_path'] ?? '')) {
                $flash = [
                    'status' => (string)($sessionFlash['status'] ?? ''),
                    'message' => (string)($sessionFlash['message'] ?? ''),
                ];
                unset($_SESSION['generated_module_flash']);
            }
        }

        return [
            'module' => [
                'app_key' => $appKey,
                'module_key' => $moduleKey,
                'route_path' => (string)($module['route_path'] ?? ''),
                'manifest_path' => (string)($module['manifest_path'] ?? ''),
                'display_name' => (string)($module['display_name'] ?? StudioMetadataService::displayName($moduleKey)),
                'fields' => $fields,
            ],
            'fields' => $fields,
            'rows' => $rows,
            'edit_row' => $editRow,
            'search' => $search,
            'filters' => is_array($providerResult['filters'] ?? null) ? $providerResult['filters'] : [],
            'sort' => is_array($providerResult['sort'] ?? null) ? $providerResult['sort'] : [],
            'flash' => $flash,
        ];
    }

    public static function generatedModuleProvider(array $module): ?string
    {
        $manifestPath = (string)($module['manifest_path'] ?? '');
        if ($manifestPath === '' || str_starts_with($manifestPath, '/') || str_contains($manifestPath, '\\') || str_contains($manifestPath, '..')) {
            return null;
        }
        if (!preg_match('#^apps/Generated/[a-z0-9_]+/[a-z0-9_]+/manifest\\.json$#', $manifestPath)) {
            return null;
        }

        $baseRelativePath = dirname($manifestPath);
        $providerFiles = glob(GuiStudioGeneratedApplyPlanService::absolutePath($baseRelativePath . '/Providers/*Provider.php')) ?: [];
        sort($providerFiles);
        foreach ($providerFiles as $providerFile) {
            if (!is_file($providerFile)) {
                continue;
            }
            $before = get_declared_classes();
            require_once $providerFile;
            $after = array_values(array_diff(get_declared_classes(), $before));
            foreach ($after as $class) {
                if (is_string($class) && str_starts_with($class, 'Generated\\') && method_exists($class, 'records') && method_exists($class, 'save')) {
                    return $class;
                }
            }
        }

        $appKey = StudioMetadataService::studlyPathSegment((string)($module['app_key'] ?? ''));
        $moduleKey = StudioMetadataService::studlyPathSegment((string)($module['module_key'] ?? ''));
        $class = 'Generated\\' . $appKey . '\\Providers\\' . $moduleKey . 'Provider';
        return class_exists($class) && method_exists($class, 'records') && method_exists($class, 'save') ? $class : null;
    }

    public static function normalizeGeneratedWorkflowStatus(string $status): string
    {
        $normalized = strtolower(trim($status));
        $workflow = self::generatedRuntimeWorkflow();
        $states = array_values(array_filter((array)($workflow['states'] ?? []), 'is_string'));
        return in_array($normalized, $states, true) ? $normalized : 'draft';
    }

    public static function normalizeGeneratedWorkflowHistory(mixed $historyRaw): array
    {
        $history = [];
        if (!is_array($historyRaw)) {
            return $history;
        }

        foreach ($historyRaw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $fromStatus = self::normalizeGeneratedWorkflowStatus((string)($entry['from_status'] ?? 'draft'));
            $toStatus = self::normalizeGeneratedWorkflowStatus((string)($entry['to_status'] ?? 'draft'));
            $role = StudioMetadataService::generatedKey((string)($entry['role'] ?? 'read_only'));
            if ($role === '') {
                $role = 'read_only';
            }
            $timestamp = trim((string)($entry['timestamp'] ?? ''));
            if ($timestamp === '') {
                $timestamp = gmdate('c');
            }
            $history[] = [
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'role' => $role,
                'timestamp' => $timestamp,
                'actor' => self::safeGeneratedAuditActor((string)($entry['actor'] ?? 'system')),
                'duration_in_previous_state_seconds' => max(0, (int)($entry['duration_in_previous_state_seconds'] ?? 0)),
                'duration_in_previous_state_label' => self::formatGeneratedDurationLabel(max(0, (int)($entry['duration_in_previous_state_seconds'] ?? 0))),
            ];
        }

        return array_values($history);
    }

    public static function safeGeneratedAuditActor(string $value): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? '';
        $value = substr($value, 0, 120);
        return $value !== '' ? $value : 'system';
    }

    public static function generatedRuntimeSlaConfig(array $module): array
    {
        $defaults = [
            'in_progress' => 4 * 3600,
            'completed' => 2 * 3600,
        ];

        $raw = [];
        if (is_array($module['max_time_per_state'] ?? null)) {
            $raw = $module['max_time_per_state'];
        }

        if ($raw === []) {
            $manifestPath = (string)($module['manifest_path'] ?? '');
            if ($manifestPath !== '' && !str_starts_with($manifestPath, '/') && !str_contains($manifestPath, '..') && !str_contains($manifestPath, '\\')) {
                $manifest = GuiStudioSnapshotPersistenceService::readJsonFileSafely(GuiStudioGeneratedApplyPlanService::absolutePath($manifestPath));
                if (is_array($manifest['max_time_per_state'] ?? null)) {
                    $raw = $manifest['max_time_per_state'];
                } elseif (is_array($manifest['workflow']['max_time_per_state'] ?? null)) {
                    $raw = $manifest['workflow']['max_time_per_state'];
                } elseif (is_array($manifest['sla']['max_time_per_state'] ?? null)) {
                    $raw = $manifest['sla']['max_time_per_state'];
                } elseif (is_array($manifest['runtime']['max_time_per_state'] ?? null)) {
                    $raw = $manifest['runtime']['max_time_per_state'];
                }
            }
        }

        $states = ['draft', 'in_progress', 'completed', 'approved', 'dispatched'];
        $normalized = $defaults;
        foreach ($raw as $state => $value) {
            $safeState = self::normalizeGeneratedWorkflowStatus((string)$state);
            if ($safeState === '' || !in_array($safeState, $states, true)) {
                continue;
            }
            $seconds = self::parseGeneratedDurationSeconds($value);
            if ($seconds > 0) {
                $normalized[$safeState] = $seconds;
            }
        }

        return $normalized;
    }

    public static function parseGeneratedDurationSeconds(mixed $value): int
    {
        if (is_int($value) || is_float($value)) {
            $numeric = (float)$value;
            return $numeric > 0 ? (int)round($numeric * 3600) : 0;
        }

        $raw = strtolower(trim((string)$value));
        if ($raw === '') {
            return 0;
        }
        if (!preg_match('/^(\d+(?:\.\d+)?)\s*([hms])?$/', $raw, $matches)) {
            return 0;
        }
        $amount = (float)($matches[1] ?? 0.0);
        $unit = (string)($matches[2] ?? 'h');
        if ($amount <= 0) {
            return 0;
        }
        return match ($unit) {
            's' => (int)round($amount),
            'm' => (int)round($amount * 60),
            default => (int)round($amount * 3600),
        };
    }

    public static function parseGeneratedIsoTimestamp(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return 0;
        }
        $ts = strtotime($trimmed);
        return $ts === false ? 0 : max(0, (int)$ts);
    }

    public static function formatGeneratedDurationLabel(int $seconds): string
    {
        $safe = max(0, $seconds);
        $hours = intdiv($safe, 3600);
        $minutes = intdiv($safe % 3600, 60);
        if ($hours > 0 && $minutes > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }
        if ($hours > 0) {
            return $hours . 'h';
        }
        if ($minutes > 0) {
            return $minutes . 'm';
        }
        return $safe . 's';
    }

    public static function enrichGeneratedRuntimeTimeIntelligence(array $row, array $slaConfig, int $nowTs): array
    {
        $status = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
        $history = self::normalizeGeneratedWorkflowHistory($row['history'] ?? []);

        $stateEnteredAtTs = self::parseGeneratedIsoTimestamp((string)($row['created_at'] ?? ''));
        if ($stateEnteredAtTs <= 0) {
            $stateEnteredAtTs = $nowTs;
        }

        $delayedTransitions = 0;
        foreach ($history as $index => $entry) {
            $entryTs = self::parseGeneratedIsoTimestamp((string)($entry['timestamp'] ?? ''));
            $durationSeconds = max(0, (int)($entry['duration_in_previous_state_seconds'] ?? 0));
            if ($durationSeconds <= 0 && $entryTs > 0 && $stateEnteredAtTs > 0) {
                $durationSeconds = max(0, $entryTs - $stateEnteredAtTs);
            }

            $fromState = self::normalizeGeneratedWorkflowStatus((string)($entry['from_status'] ?? 'draft'));
            $slaForFrom = max(0, (int)($slaConfig[$fromState] ?? 0));
            $isDelayed = $slaForFrom > 0 && $durationSeconds > $slaForFrom;
            if ($isDelayed) {
                $delayedTransitions++;
            }

            $history[$index]['duration_in_previous_state_seconds'] = $durationSeconds;
            $history[$index]['duration_in_previous_state_label'] = self::formatGeneratedDurationLabel($durationSeconds);
            $history[$index]['is_delayed'] = $isDelayed;
            $history[$index]['delay_by_seconds'] = $isDelayed ? ($durationSeconds - $slaForFrom) : 0;
            $history[$index]['delay_by_label'] = self::formatGeneratedDurationLabel(max(0, (int)($history[$index]['delay_by_seconds'] ?? 0)));
            $history[$index]['sla_max_seconds'] = $slaForFrom;

            if ($entryTs > 0) {
                $stateEnteredAtTs = $entryTs;
            }
        }

        $timeInStateSeconds = max(0, $nowTs - $stateEnteredAtTs);
        $slaMaxSeconds = max(0, (int)($slaConfig[$status] ?? 0));
        $isOverdue = $slaMaxSeconds > 0 && $timeInStateSeconds > $slaMaxSeconds;
        $overdueBySeconds = $isOverdue ? max(0, $timeInStateSeconds - $slaMaxSeconds) : 0;

        $row['status'] = $status;
        $row['history'] = $history;
        $row['time_in_state_seconds'] = $timeInStateSeconds;
        $row['time_in_state_label'] = self::formatGeneratedDurationLabel($timeInStateSeconds);
        $row['sla_max_seconds'] = $slaMaxSeconds;
        $row['sla_max_label'] = $slaMaxSeconds > 0 ? self::formatGeneratedDurationLabel($slaMaxSeconds) : '';
        $row['is_overdue'] = $isOverdue;
        $row['overdue_by_seconds'] = $overdueBySeconds;
        $row['overdue_by_label'] = self::formatGeneratedDurationLabel($overdueBySeconds);
        $row['delayed_transition_count'] = $delayedTransitions;
        $row['has_delayed_transition'] = $delayedTransitions > 0;

        return $row;
    }

    public static function generatedModuleDataPath(string $appKey, string $moduleKey): string
    {
        $safeAppKey = StudioMetadataService::generatedKey($appKey);
        $safeModuleKey = StudioMetadataService::generatedKey($moduleKey);
        if ($safeAppKey === '' || $safeModuleKey === '') {
            return '';
        }
        return self::APPSTUDIO_STORAGE_ROOT . '/generated_data/' . $safeAppKey . '/' . $safeModuleKey . '.json';
    }

    public static function loadGeneratedModuleRows(string $appKey, string $moduleKey): array
    {
        $relativePath = self::generatedModuleDataPath($appKey, $moduleKey);
        if ($relativePath === '') {
            return [];
        }
        $path = GuiStudioSnapshotPersistenceService::storageAbsolutePath($relativePath);
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $decoded = $raw !== false ? json_decode((string)$raw, true) : null;
        $rows = is_array($decoded['rows'] ?? null) ? $decoded['rows'] : (is_array($decoded) ? $decoded : []);
        return array_values(array_map(static function (array $row): array {
            $row['status'] = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
            $row['history'] = self::normalizeGeneratedWorkflowHistory($row['history'] ?? []);
            return $row;
        }, array_values(array_filter($rows, 'is_array'))));
    }

    public static function findGeneratedSnapshotByModule(string $appKey, string $moduleKey): array
    {
        $snapshotDir = dirname(GuiStudioSnapshotPersistenceService::storageAbsolutePath(GuiStudioApplyExecutionService::snapshotPathForCompileId('sample')));
        if (!is_dir($snapshotDir)) {
            return [];
        }

        $matched = [];
        foreach (glob($snapshotDir . '/*.json') ?: [] as $snapshotPath) {
            if (!is_file($snapshotPath)) {
                continue;
            }
            $record = GuiStudioSnapshotPersistenceService::readJsonFileSafely($snapshotPath);
            if (!is_array($record)) {
                continue;
            }
            $context = is_array($record['generated_context'] ?? null) ? $record['generated_context'] : [];
            $contextAppKey = StudioMetadataService::generatedKey((string)($context['app_key'] ?? ''));
            $contextModuleKey = StudioMetadataService::generatedKey((string)($context['module_key'] ?? ''));
            if ($contextAppKey !== $appKey || $contextModuleKey !== $moduleKey) {
                continue;
            }
            $timestamp = trim((string)($record['timestamp'] ?? $record['created_at'] ?? ''));
            $matched[] = ['timestamp' => $timestamp, 'record' => $record];
        }

        if ($matched === []) {
            return [];
        }

        usort($matched, static function (array $a, array $b): int {
            return strcmp((string)($b['timestamp'] ?? ''), (string)($a['timestamp'] ?? ''));
        });
        return is_array($matched[0]['record'] ?? null) ? $matched[0]['record'] : [];
    }

    public static function extractGeneratedRoutePathFromFile(string $filePath): string
    {
        if (!is_file($filePath)) {
            return '';
        }
        $raw = @file_get_contents($filePath);
        if ($raw === false || $raw === '') {
            return '';
        }
        if (preg_match("/'route_path'\\s*=>\\s*'([^']+)'/", $raw, $matches) === 1) {
            return trim((string)($matches[1] ?? ''));
        }
        if (preg_match('/"route_path"\\s*=>\\s*"([^"]+)"/', $raw, $matches) === 1) {
            return trim((string)($matches[1] ?? ''));
        }
        return '';
    }

    public static function extractGeneratedNavigationContractFromFile(string $filePath): array
    {
        if (!is_file($filePath)) {
            return [];
        }
        $raw = @file_get_contents($filePath);
        if ($raw === false || $raw === '') {
            return [];
        }

        $extractString = static function (string $pattern) use ($raw): string {
            return preg_match($pattern, $raw, $matches) === 1 ? trim((string)($matches[1] ?? '')) : '';
        };
        $extractInt = static function (string $pattern) use ($raw): int {
            return preg_match($pattern, $raw, $matches) === 1 ? (int)($matches[1] ?? 0) : 0;
        };

        return [
            'key' => $extractString("/'key'\\s*=>\\s*'([^']+)'/"),
            'label' => $extractString("/'label'\\s*=>\\s*'([^']+)'/"),
            'url' => $extractString("/'url'\\s*=>\\s*'([^']+)'/"),
            'section' => $extractString("/'section'\\s*=>\\s*'([^']+)'/"),
            'visible_if' => $extractString("/'visible_if'\\s*=>\\s*'([^']+)'/"),
            'order' => $extractInt("/'order'\\s*=>\\s*([0-9]+)/"),
            'priority' => $extractInt("/'priority'\\s*=>\\s*([0-9]+)/"),
        ];
    }

    public static function generatedAppRoutePrefix(string $appKey): string
    {
        $safeAppKey = StudioMetadataService::generatedKey($appKey);
        if ($safeAppKey === '') {
            return '';
        }
        return '/apps/' . str_replace('_', '-', $safeAppKey);
    }

    public static function inferStudioModuleTypeFromTemplate(string $template): string
    {
        $normalized = strtolower(trim($template));
        return match ($normalized) {
            'dashboard_module' => 'dashboard',
            'queue_workflow_module' => 'queue_workflow',
            default => 'crud',
        };
    }

    public static function inferStudioViewKindFromTemplate(string $template): string
    {
        $normalized = strtolower(trim($template));
        return match ($normalized) {
            'form_view' => 'form',
            'detail_view' => 'detail',
            default => 'table',
        };
    }

    public static function studioRegistryApps(): array
    {
        $registry = GuiStudioPackageRegistryService::loadRegistry();
        $apps = [];

        foreach ($registry as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $appKey = trim((string)($entry['app_key'] ?? $entry['package_id'] ?? ''));
            if ($appKey === '') {
                continue;
            }

            $status = strtolower(trim((string)($entry['status'] ?? 'disabled')));
            $status = $status === 'enabled' ? 'enabled' : 'disabled';

            $displayName = trim((string)($entry['display_name'] ?? ''));
            if ($displayName === '') {
                $displayName = 'Studio App ' . substr((string)($entry['snapshot_id'] ?? ''), 0, 8);
            }

            $routePath = trim((string)($entry['route_path'] ?? ''));
            if ($routePath === '') {
                $routePath = '/apps/' . GuiStudioPackageRegistryService::studioSlugFromAppKey($appKey);
            }

            $apps[] = [
                'app_key' => $appKey,
                'display_name' => $displayName,
                'source' => 'studio',
                'status' => $status,
                'installed_at' => (string)($entry['installed_at'] ?? ''),
                'snapshot_id' => (string)($entry['snapshot_id'] ?? ''),
                'version' => (string)($entry['version'] ?? ''),
                'route_path' => $routePath,
                'view_manifest' => is_array($entry['view_manifest'] ?? null) ? $entry['view_manifest'] : [],
            ];
        }

        usort($apps, static fn (array $a, array $b): int => strcmp(
            (string)($a['display_name'] ?? ''),
            (string)($b['display_name'] ?? '')
        ));

        return $apps;
    }

    public static function isStudioAppEnabled(string $appKey): bool
    {
        foreach (self::studioRegistryApps() as $app) {
            if ((string)($app['app_key'] ?? '') === $appKey) {
                return (string)($app['status'] ?? 'disabled') === 'enabled';
            }
        }
        return false;
    }

    public static function generatedDashboardData(string $dashboardType, array $user = []): array
    {
        $dashboardType = strtolower(trim($dashboardType));
        if (!in_array($dashboardType, ['operator', 'qc', 'dispatch', 'admin'], true)) {
            $dashboardType = 'operator';
        }

        $userId = (string)($user['id'] ?? '');
        $userEmail = (string)($user['email'] ?? '');
        $nowTs = time();

        // Collect all tasks from all generated modules
        $allTasks = self::aggregateDashboardTasks($dashboardType, $userId, $userEmail);

        // Compute KPI counts
        $kpis = self::computeDashboardKpis($allTasks);

        // Prioritize tasks: overdue > near SLA breach > normal
        $prioritizedTasks = self::prioritizeDashboardTasks($allTasks, $nowTs);

        // Add delay indicators and action visibility
        $enhancedTasks = array_map(static function (array $task) use ($dashboardType, $nowTs): array {
            return self::enrichDashboardTaskUI($task, $dashboardType, $nowTs);
        }, $prioritizedTasks);

        return [
            'dashboard_type' => $dashboardType,
            'user_id' => $userId,
            'user_email' => $userEmail,
            'timestamp' => gmdate('c'),
            'kpis' => $kpis,
            'task_count' => count($enhancedTasks),
            'tasks' => array_values($enhancedTasks),
            'has_overdue' => $kpis['overdue_count'] > 0,
            'has_delayed' => $kpis['near_sla_count'] > 0,
        ];
    }

    public static function aggregateDashboardTasks(string $dashboardType, string $userId, string $userEmail): array
    {
        $tasks = [];

        foreach (self::generatedModuleDefinitions(false) as $module) {
            if (!is_array($module)) {
                continue;
            }

            $appKey = StudioMetadataService::generatedKey((string)($module['app_key'] ?? ''));
            $moduleKey = StudioMetadataService::generatedKey((string)($module['module_key'] ?? ''));
            if ($appKey === '' || $moduleKey === '') {
                continue;
            }

            $rows = self::loadGeneratedModuleRows($appKey, $moduleKey);
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                // Apply role-based visibility filtering
                if (!self::shouldShowTaskInDashboard($row, $dashboardType, $userId)) {
                    continue;
                }

                $slaConfig = is_array($row['_sla_config'] ?? null) ? $row['_sla_config'] : [];
                $tasks[] = [
                    'id' => (string)($row['id'] ?? ''),
                    'app_key' => $appKey,
                    'module_key' => $moduleKey,
                    'app_display_name' => (string)($module['display_name'] ?? StudioMetadataService::displayName($appKey)),
                    'module_display_name' => (string)($module['module_key'] ?? ''),
                    'status' => self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft')),
                    'title' => (string)($row['title'] ?? $row['name'] ?? ''),
                    'description' => (string)($row['description'] ?? ''),
                    'created_at' => (string)($row['created_at'] ?? gmdate('c')),
                    'updated_at' => (string)($row['updated_at'] ?? gmdate('c')),
                    'time_in_state_seconds' => (int)($row['time_in_state_seconds'] ?? 0),
                    'time_in_state_label' => (string)($row['time_in_state_label'] ?? ''),
                    'max_time_in_state_seconds' => (int)($row['max_time_in_state_seconds'] ?? 0),
                    'is_overdue' => !empty($row['is_overdue']),
                    'is_delayed' => !empty($row['is_delayed']),
                    'history' => self::normalizeGeneratedWorkflowHistory($row['history'] ?? []),
                ];
            }
        }

        return $tasks;
    }

    public static function shouldShowTaskInDashboard(array $row, string $dashboardType, string $userId): bool
    {
        $status = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));

        // operator: only in_progress tasks
        if ($dashboardType === 'operator') {
            return $status === 'in_progress';
        }

        // qc: only completed and awaiting approval
        if ($dashboardType === 'qc') {
            return in_array($status, ['completed', 'approved'], true);
        }

        // dispatch: only approved and not yet dispatched
        if ($dashboardType === 'dispatch') {
            return in_array($status, ['approved', 'dispatched'], true);
        }

        // admin: all tasks
        return true;
    }

    public static function computeDashboardKpis(array $tasks): array
    {
        $inProgress = 0;
        $overdue = 0;
        $nearSla = 0;

        foreach ($tasks as $task) {
            if ($task['status'] === 'in_progress') {
                $inProgress++;
            }
            if ($task['is_overdue']) {
                $overdue++;
            }
            if ($task['is_delayed'] && !$task['is_overdue']) {
                $nearSla++;
            }
        }

        return [
            'total_count' => count($tasks),
            'in_progress_count' => $inProgress,
            'overdue_count' => $overdue,
            'near_sla_count' => $nearSla,
            'on_track_count' => count($tasks) - $overdue - $nearSla,
        ];
    }

    public static function prioritizeDashboardTasks(array $tasks, int $nowTs): array
    {
        usort($tasks, static function (array $a, array $b) use ($nowTs): int {
            // Overdue tasks first
            if ($a['is_overdue'] && !$b['is_overdue']) {
                return -1;
            }
            if (!$a['is_overdue'] && $b['is_overdue']) {
                return 1;
            }

            // Near SLA breach next
            if ($a['is_delayed'] && !$b['is_delayed']) {
                return -1;
            }
            if (!$a['is_delayed'] && $b['is_delayed']) {
                return 1;
            }

            // Within same priority, sort by time in state (longest first)
            $aTimeInState = (int)($a['time_in_state_seconds'] ?? 0);
            $bTimeInState = (int)($b['time_in_state_seconds'] ?? 0);
            if ($aTimeInState !== $bTimeInState) {
                return $bTimeInState - $aTimeInState;
            }

            // Fallback: by creation time (oldest first)
            $aCreated = strtotime($a['created_at']) ?: $nowTs;
            $bCreated = strtotime($b['created_at']) ?: $nowTs;
            return $aCreated - $bCreated;
        });

        return $tasks;
    }

    public static function enrichDashboardTaskUI(array $task, string $dashboardType, int $nowTs): array
    {
        $task['dashboard_type'] = $dashboardType;
        $task['is_high_priority'] = $task['is_overdue'];
        $task['is_attention_needed'] = $task['is_delayed'];

        // Set visible actions based on role
        $task['visible_actions'] = [];
        $currentStatus = $task['status'];

        if ($dashboardType === 'operator' && $currentStatus === 'in_progress') {
            $task['visible_actions'] = ['mark_completed'];
        } elseif ($dashboardType === 'qc' && $currentStatus === 'completed') {
            $task['visible_actions'] = ['approve', 'show_history'];
        } elseif ($dashboardType === 'dispatch' && $currentStatus === 'approved') {
            $task['visible_actions'] = ['dispatch', 'show_history'];
        } elseif ($dashboardType === 'admin') {
            $task['visible_actions'] = ['mark_in_progress', 'mark_completed', 'approve', 'dispatch', 'show_history'];
        }

        // Add delay badge/highlight class
        $task['delay_indicator'] = 'on_track';
        if ($task['is_overdue']) {
            $task['delay_indicator'] = 'overdue';
        } elseif ($task['is_delayed']) {
            $task['delay_indicator'] = 'near_breach';
        }

        return $task;
    }

    public static function computeTaskExplanation(array $nextAction): string
    {
        $reason = $nextAction['reason'] ?? 'normal_priority';
        $blockedCount = $nextAction['blocked_downstream_count'] ?? 0;
        $title = $nextAction['title'] ?? 'Untitled Task';

        $baseExplanation = match ($reason) {
            'overdue' => 'This task has exceeded its SLA deadline.',
            'blocking_others' => 'This task is blocking ' . $blockedCount . ' downstream operation' . ($blockedCount !== 1 ? 's' : '') . '.',
            'near_sla_breach' => 'This task is approaching its SLA deadline.',
            default => 'This is your next task in the queue.',
        };

        $unblocksExplanation = '';
        if ($blockedCount > 0) {
            $unblocksExplanation = ' Completing it will unblock ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.';
        }

        return $baseExplanation . $unblocksExplanation;
    }

    public static function mapUserRoleToDashboardType(string $accountType): string
    {
        $mapping = [
            'platform_admin' => 'admin',
            'app_admin' => 'admin',
            'operator' => 'operator',
            'qc_inspector' => 'qc',
            'dispatch_manager' => 'dispatch',
        ];
        return $mapping[strtolower($accountType)] ?? 'operator';
    }
}
