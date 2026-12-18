<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Structured diff / impact / simulation slice extracted from GuiStudioService.
 *
 * Responsibility: pure array transforms over studio editor bundles —
 * payload mapping/decoding, structured diff computation, risk escalation,
 * migration planning, dependency graph + field downstream mapping, impact
 * computation/acknowledgment, and future-state simulation with override
 * validation.
 * Layer: Apps\Studio service (no DB writes, no filesystem access).
 * Key side effects: none; all methods are deterministic pure transforms.
 */
final class GuiStudioStructuredDiffService
{
    /** @param array<string,mixed> $post @return array<string,string> */
    public static function mapStructuredEditorPayload(array $post): array
    {
        $payload = [
            'app_manifest' => trim((string)($post['app_manifest'] ?? '')),
            'module_manifest' => trim((string)($post['module_manifest'] ?? '')),
            'view_definition' => trim((string)($post['view_definition'] ?? '')),
            'navigation_definition' => trim((string)($post['navigation_definition'] ?? '')),
            'studio_mode' => (string)($post['studio_mode'] ?? '') === 'edit_existing' ? 'edit_existing' : 'create_new',
        ];

        if ((string)($post['se_editor_enabled'] ?? '0') !== '1') {
            return $payload;
        }

        $appManifest = is_array(json_decode($payload['app_manifest'], true)) ? (array)json_decode($payload['app_manifest'], true) : [];
        $moduleManifest = is_array(json_decode($payload['module_manifest'], true)) ? (array)json_decode($payload['module_manifest'], true) : [];
        $viewDefinition = is_array(json_decode($payload['view_definition'], true)) ? (array)json_decode($payload['view_definition'], true) : [];
        $navigationDefinition = is_array(json_decode($payload['navigation_definition'], true)) ? (array)json_decode($payload['navigation_definition'], true) : [];

        $existingApp = is_array($appManifest['app'] ?? null) ? $appManifest['app'] : [];
        $existingModule = is_array($moduleManifest['module'] ?? null) ? $moduleManifest['module'] : [];
        $existingView = is_array($viewDefinition['view'] ?? null) ? $viewDefinition['view'] : [];
        $existingNav = is_array($navigationDefinition['navigation'] ?? null) ? $navigationDefinition['navigation'] : [];

        $appKey = self::generatedKey((string)($existingApp['app_key'] ?? ''));
        $moduleKey = self::generatedKey((string)($post['se_module_key'] ?? $existingModule['module_key'] ?? ''));
        if ($moduleKey === '') {
            return $payload;
        }
        if ($appKey === '') {
            $appKey = self::generatedKey((string)($existingModule['app_key'] ?? $existingView['app_key'] ?? 'generated_app'));
            if ($appKey === '') {
                $appKey = 'generated_app';
            }
        }

        $moduleTypeRaw = strtolower(trim((string)($post['se_module_type'] ?? $existingModule['module_type'] ?? 'crud')));
        $moduleType = in_array($moduleTypeRaw, ['crud', 'dashboard', 'queue_workflow'], true) ? $moduleTypeRaw : 'crud';

        $appSlug = str_replace('_', '-', $appKey);
        $moduleSlug = str_replace('_', '-', $moduleKey);
        $defaultRoute = '/apps/' . $appSlug . '/' . $moduleSlug;
        $routePath = trim((string)($post['se_route_path'] ?? $existingView['route_path'] ?? $existingModule['route_base'] ?? $defaultRoute));
        if (!preg_match('#^/[a-z0-9/_\-]+$#i', $routePath)) {
            $routePath = $defaultRoute;
        }

        $fieldsState = trim((string)($post['se_fields_state'] ?? '[]'));
        $fieldsRaw = json_decode($fieldsState, true);
        $fields = self::normalizeGeneratedFields(is_array($fieldsRaw) ? $fieldsRaw : []);

        $viewKindRaw = strtolower(trim((string)($post['se_view_kind'] ?? $existingView['view_kind'] ?? 'table')));
        $viewKind = in_array($viewKindRaw, ['table', 'form', 'kpi', 'chart', 'list', 'dashboard', 'queue', 'report', 'detail'], true) ? $viewKindRaw : 'table';
        $layoutStateRaw = trim((string)($post['se_layout_state'] ?? ''));
        $layoutState = json_decode($layoutStateRaw, true);
        if (is_array($layoutState) && !array_key_exists('items', $layoutState) && array_key_exists(0, $layoutState)) {
            $layoutState = ['items' => $layoutState];
        }
        $layoutRelationsStateRaw = trim((string)($post['se_layout_relations_state'] ?? ''));
        $layoutRelationsState = json_decode($layoutRelationsStateRaw, true);
        if (is_array($layoutState) && is_array($layoutRelationsState)) {
            $layoutState['relations'] = $layoutRelationsState;
        }
        $existingLayout = is_array($viewDefinition['layout'] ?? null) ? $viewDefinition['layout'] : [];
        $normalizedLayout = self::normalizeVisualLayout(is_array($layoutState) ? $layoutState : [], $viewKind);
        if ($normalizedLayout['items'] === []) {
            $normalizedLayout = self::normalizeVisualLayout($existingLayout, $viewKind);
        }
        $columnsState = trim((string)($post['se_view_columns_state'] ?? '[]'));
        $columnsRaw = json_decode($columnsState, true);
        $allowedFieldKeys = array_map(static fn(array $field): string => (string)($field['key'] ?? ''), $fields);
        $selectedColumns = [];
        if (is_array($columnsRaw)) {
            foreach ($columnsRaw as $col) {
                $colKey = self::generatedKey((string)$col);
                if ($colKey !== '' && in_array($colKey, $allowedFieldKeys, true)) {
                    $selectedColumns[] = $colKey;
                }
            }
        }
        $selectedColumns = array_values(array_unique($selectedColumns));
        if ($selectedColumns === [] && $allowedFieldKeys !== []) {
            $selectedColumns = $allowedFieldKeys;
        }
        $layoutCompact = !empty($post['se_layout_compact']);

        $navSection = trim((string)($post['se_nav_section'] ?? $existingNav['section'] ?? self::displayName($appKey)));
        $navGroup = trim((string)($post['se_nav_group'] ?? $existingNav['group'] ?? 'Apps'));
        $navLabel = trim((string)($post['se_nav_label'] ?? $existingNav['label'] ?? self::displayName($moduleKey)));
        if ($navLabel === '') {
            $navLabel = self::displayName($moduleKey);
        }
        $navKey = self::generatedKey($appKey . '_' . $moduleKey);
        if ($navKey === '') {
            $navKey = $moduleKey;
        }

        $moduleManifest['schema_version'] = 'studio.module-manifest.v1';
        $moduleManifest['status'] = 'draft';
        $moduleManifest['module'] = [
            'app_key' => $appKey,
            'module_key' => $moduleKey,
            'display_name' => trim((string)($post['se_module_display_name'] ?? $existingModule['display_name'] ?? self::displayName($moduleKey))),
            'title_key' => (string)($existingModule['title_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.title')),
            'display_name_key' => (string)($existingModule['display_name_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.display_name')),
            'description' => trim((string)($post['se_module_description'] ?? $existingModule['description'] ?? ('studio.' . $moduleKey . '.description'))),
            'module_type' => $moduleType,
            'target_maturity_level' => (string)($existingModule['target_maturity_level'] ?? 'L1'),
            'declared_capabilities' => is_array($existingModule['declared_capabilities'] ?? null) ? $existingModule['declared_capabilities'] : [],
            'route_base' => $routePath,
        ];
        $moduleManifest['fields'] = $fields;

        $viewKey = (string)($existingView['view_key'] ?? 'index');
        $viewDefinition['schema_version'] = 'studio.view-manifest.v1';
        $viewDefinition['status'] = 'draft';
        $viewDefinition['view'] = [
            'app_key' => $appKey,
            'module_key' => $moduleKey,
            'view_key' => $viewKey,
            'view_kind' => $viewKind,
            'route_path' => $routePath,
            'surface' => (string)($existingView['surface'] ?? 'admin'),
            'wrapper' => (string)($existingView['wrapper'] ?? 'admin'),
            'required_role' => (string)($existingView['required_role'] ?? 'platform_admin'),
            'title_key' => (string)($existingView['title_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.' . $viewKey . '.' . $viewKind . '.title')),
            'display_name_key' => (string)($existingView['display_name_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.' . $viewKey . '.' . $viewKind . '.display_name')),
            'description_key' => (string)($existingView['description_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.' . $viewKey . '.' . $viewKind . '.description')),
            'fields' => $selectedColumns,
        ];
        $viewDefinition['layout'] = [
            'kind' => $viewKind,
            'type' => 'grid',
            'columns' => 12,
            'rows' => 'auto',
            'items' => $normalizedLayout['items'],
            'relations' => $normalizedLayout['relations'],
            'preview_mode' => !empty($post['se_preview_mode']),
            'uses_shared_tokens' => true,
            'local_style_system' => false,
            'compact' => $layoutCompact,
        ];
        $componentSchema = self::visualComponentSchema();
        $viewDefinition['component_registry'] = [
            'version' => 'visual-builder.v1',
            'components' => array_map(
                static fn(string $key, array $schema): array => [
                    'key' => $key,
                    'required_props' => array_values(array_map('strval', (array)($schema['required_props'] ?? []))),
                    'default_config' => is_array($schema['default_config'] ?? null) ? $schema['default_config'] : [],
                ],
                array_keys($componentSchema),
                array_values($componentSchema)
            ),
        ];
        $viewDefinition['component_bindings'] = array_map(
            static fn(array $item): array => [
                'item_id' => (string)($item['id'] ?? ''),
                'component' => (string)($item['component'] ?? ''),
                'data_binding' => (string)($item['data_binding'] ?? ''),
            ],
            $normalizedLayout['items']
        );
        $viewDefinition['data_contract'] = is_array($viewDefinition['data_contract'] ?? null) ? $viewDefinition['data_contract'] : [];
        $viewDefinition['data_contract']['required_fields'] = $selectedColumns;
        $viewDefinition['security'] = is_array($viewDefinition['security'] ?? null) ? $viewDefinition['security'] : [];
        if (!array_key_exists('csrf_for_mutations', $viewDefinition['security'])) {
            $viewDefinition['security']['csrf_for_mutations'] = true;
        }
        $viewDefinition['fields'] = $fields;

        $navigationDefinition['schema_version'] = 'studio.navigation-manifest.v1';
        $navigationDefinition['status'] = 'draft';
        $navigationDefinition['navigation'] = [
            'scope' => (string)($existingNav['scope'] ?? 'admin'),
            'owner_app' => $appKey,
            'key' => $navKey,
            'label_key' => (string)($existingNav['label_key'] ?? ('app.' . $appKey . '.' . $moduleKey . '.nav')),
            'label' => $navLabel,
            'url' => $routePath,
            'section' => $navSection,
            'group' => $navGroup,
            'order' => (int)($existingNav['order'] ?? 10),
            'priority' => (int)($existingNav['priority'] ?? 100),
            'visible_if' => (string)($existingNav['visible_if'] ?? 'role_platform_admin_or_sysadmin'),
        ];
        $navigationDefinition['active_patterns'] = [
            'exact' => [$routePath],
            'prefix' => ['/apps/' . $appSlug],
        ];
        $navigationDefinition['governance'] = [
            'wrapper_confinement_valid' => true,
            'no_cross_layer_escape' => true,
            'publish_locked' => true,
        ];

        $payload['module_manifest'] = (string)json_encode($moduleManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $payload['view_definition'] = (string)json_encode($viewDefinition, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $payload['navigation_definition'] = (string)json_encode($navigationDefinition, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $payload;
    }

    /** @param array<string,string> $payload @return array<string,array<string,mixed>> */
    public static function decodeStructuredBundlePayload(array $payload): array
    {
        $bundle = [];
        foreach (['app_manifest', 'module_manifest', 'view_definition', 'navigation_definition'] as $key) {
            $decoded = json_decode((string)($payload[$key] ?? ''), true);
            $bundle[$key] = is_array($decoded) ? $decoded : [];
        }
        return $bundle;
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,array<string,mixed>> $fallbackCurrentBundle
     * @return array<string,array<string,mixed>>
     */
    public static function resolveStructuredPreviousBundle(array $post, array $fallbackCurrentBundle): array
    {
        $studioMode = (string)($post['studio_mode'] ?? '') === 'edit_existing' ? 'edit_existing' : 'create_new';
        if ($studioMode !== 'edit_existing') {
            return [
                'app_manifest' => [],
                'module_manifest' => [],
                'view_definition' => [],
                'navigation_definition' => [],
            ];
        }

        $raw = trim((string)($post['se_previous_bundle'] ?? ''));
        if ($raw === '') {
            return $fallbackCurrentBundle;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $fallbackCurrentBundle;
        }

        $bundle = [];
        foreach (['app_manifest', 'module_manifest', 'view_definition', 'navigation_definition'] as $key) {
            $value = $decoded[$key] ?? null;
            $bundle[$key] = is_array($value) ? $value : [];
        }

        return $bundle;
    }

    /**
     * @param array<string,mixed> $post
     * @return array{valid:bool,mode:string,errors:array<int,string>}
     */
    public static function validateStudioFlowMode(array $post): array
    {
        $mode = (string)($post['studio_mode'] ?? '') === 'edit_existing' ? 'edit_existing' : 'create_new';
        $errors = [];
        if ($mode === 'edit_existing') {
            $raw = trim((string)($post['se_previous_bundle'] ?? ''));
            $decoded = $raw !== '' ? json_decode($raw, true) : null;
            $hasBaseline = is_array($decoded) && $decoded !== [];
            if ($hasBaseline) {
                $hasBaseline = false;
                foreach (['app_manifest', 'module_manifest', 'view_definition', 'navigation_definition'] as $key) {
                    if (is_array($decoded[$key] ?? null) && $decoded[$key] !== []) {
                        $hasBaseline = true;
                        break;
                    }
                }
            }
            if (!$hasBaseline) {
                $errors[] = 'ops.gui_studio.error.upgrade_baseline_required';
            }
        }

        return [
            'valid' => $errors === [],
            'mode' => $mode,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string,array<string,mixed>> $previousBundle
     * @param array<string,array<string,mixed>> $currentBundle
     * @return array{changes:array<int,array{type:string,path:string,before:mixed,after:mixed,impact:string}>,summary:array{total:int,high:int,medium:int,low:int}}
     */
    public static function computeStructuredDiff(array $previousBundle, array $currentBundle): array
    {
        $changes = [];

        $previousFields = self::structuredFieldMap($previousBundle);
        $currentFields = self::structuredFieldMap($currentBundle);
        $fieldKeys = array_values(array_unique(array_merge(array_keys($previousFields), array_keys($currentFields))));
        sort($fieldKeys);

        foreach ($fieldKeys as $fieldKey) {
            $beforeField = $previousFields[$fieldKey] ?? null;
            $afterField = $currentFields[$fieldKey] ?? null;
            $path = 'module.fields.' . $fieldKey;

            if ($beforeField === null && $afterField !== null) {
                $changes[] = [
                    'type' => 'field_added',
                    'path' => $path,
                    'before' => null,
                    'after' => $afterField,
                    'impact' => 'low',
                ];
                continue;
            }

            if ($beforeField !== null && $afterField === null) {
                $changes[] = [
                    'type' => 'field_removed',
                    'path' => $path,
                    'before' => $beforeField,
                    'after' => null,
                    'impact' => 'high',
                ];
                continue;
            }

            if ($beforeField === null || $afterField === null) {
                continue;
            }

            $beforeType = strtolower((string)($beforeField['type'] ?? 'string'));
            $afterType = strtolower((string)($afterField['type'] ?? 'string'));
            $beforeRequired = !empty($beforeField['required']);
            $afterRequired = !empty($afterField['required']);
            $impact = null;
            if ($beforeType !== $afterType) {
                $impact = 'high';
            } elseif ($beforeRequired !== $afterRequired) {
                $impact = 'medium';
            } elseif (self::stableJson($beforeField) !== self::stableJson($afterField)) {
                $impact = 'low';
            }

            if ($impact !== null) {
                $changes[] = [
                    'type' => 'field_modified',
                    'path' => $path,
                    'before' => $beforeField,
                    'after' => $afterField,
                    'impact' => $impact,
                ];
            }
        }

        $beforeView = self::structuredViewMap($previousBundle);
        $afterView = self::structuredViewMap($currentBundle);
        if ((string)($beforeView['view_kind'] ?? '') !== (string)($afterView['view_kind'] ?? '')) {
            $changes[] = [
                'type' => 'view_changed',
                'path' => 'view.view_kind',
                'before' => (string)($beforeView['view_kind'] ?? ''),
                'after' => (string)($afterView['view_kind'] ?? ''),
                'impact' => 'medium',
            ];
        }
        if ((string)($beforeView['route_path'] ?? '') !== (string)($afterView['route_path'] ?? '')) {
            $changes[] = [
                'type' => 'view_changed',
                'path' => 'view.route_path',
                'before' => (string)($beforeView['route_path'] ?? ''),
                'after' => (string)($afterView['route_path'] ?? ''),
                'impact' => 'high',
            ];
        }

        $beforeNav = self::structuredNavigationMap($previousBundle);
        $afterNav = self::structuredNavigationMap($currentBundle);
        if ((string)($beforeNav['url'] ?? '') !== (string)($afterNav['url'] ?? '')) {
            $changes[] = [
                'type' => 'nav_changed',
                'path' => 'navigation.url',
                'before' => (string)($beforeNav['url'] ?? ''),
                'after' => (string)($afterNav['url'] ?? ''),
                'impact' => 'high',
            ];
        }
        if ((string)($beforeNav['label'] ?? '') !== (string)($afterNav['label'] ?? '')) {
            $changes[] = [
                'type' => 'nav_changed',
                'path' => 'navigation.label',
                'before' => (string)($beforeNav['label'] ?? ''),
                'after' => (string)($afterNav['label'] ?? ''),
                'impact' => 'low',
            ];
        }

        $summary = ['total' => count($changes), 'high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($changes as $change) {
            $impact = strtolower((string)($change['impact'] ?? 'low'));
            if (!array_key_exists($impact, $summary)) {
                $impact = 'low';
            }
            $summary[$impact]++;
        }

        return [
            'changes' => $changes,
            'summary' => $summary,
        ];
    }

    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,impact?:string}>} $changeIntelligence
     * @param array<string,mixed> $input
     * @return array{requires_escalation:bool,triggers:array<int,string>,reason:string,risk_acknowledged:bool,valid:bool,errors:array<int,string>}
     */
    public static function buildStructuredRiskEscalation(array $changeIntelligence, array $input = []): array
    {
        $changes = is_array($changeIntelligence['changes'] ?? null) ? $changeIntelligence['changes'] : [];
        $triggers = [];
        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }
            $type = (string)($change['type'] ?? '');
            $path = (string)($change['path'] ?? '');
            if ($type === 'field_removed') {
                $triggers[] = 'field_removed:' . $path;
            }
            if ($type === 'view_changed' && $path === 'view.route_path') {
                $triggers[] = 'route_changed:' . $path;
            }
        }

        $requiresEscalation = $triggers !== [];
        $reason = trim((string)($input['reason'] ?? ''));
        $riskAcknowledged = !empty($input['risk_acknowledged']);
        $errors = [];
        if ($requiresEscalation && !$riskAcknowledged) {
            $errors[] = 'ops.gui_studio.approval.error.risk_ack_required';
        }
        if ($requiresEscalation && $reason === '') {
            $errors[] = 'ops.gui_studio.approval.error.reason_required';
        }

        return [
            'requires_escalation' => $requiresEscalation,
            'triggers' => array_values(array_unique($triggers)),
            'reason' => $reason,
            'risk_acknowledged' => $riskAcknowledged,
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @return array<int,array{action:string,field:string,strategy:string,risk:string}>
     */
    public static function buildMigrationPlan(array $diff): array
    {
        $plan = [];
        $changes = is_array($diff['changes'] ?? null) ? $diff['changes'] : [];

        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }
            $type = (string)($change['type'] ?? '');
            $path = (string)($change['path'] ?? '');

            if (strpos($path, 'module.fields.') !== 0) {
                continue;
            }

            $field = trim(substr($path, strlen('module.fields.')));
            if ($field === '') {
                continue;
            }

            if ($type === 'field_added') {
                $plan[] = [
                    'action' => 'add_column',
                    'field' => $field,
                    'strategy' => 'safe',
                    'risk' => 'low',
                ];
                continue;
            }

            if ($type === 'field_removed') {
                $plan[] = [
                    'action' => 'remove_column',
                    'field' => $field,
                    'strategy' => 'destructive',
                    'risk' => 'high',
                ];
                continue;
            }

            if ($type !== 'field_modified') {
                continue;
            }

            $before = is_array($change['before'] ?? null) ? $change['before'] : [];
            $after = is_array($change['after'] ?? null) ? $change['after'] : [];
            $beforeType = strtolower((string)($before['type'] ?? 'string'));
            $afterType = strtolower((string)($after['type'] ?? 'string'));
            $beforeRequired = !empty($before['required']);
            $afterRequired = !empty($after['required']);

            if ($beforeType !== $afterType) {
                $plan[] = [
                    'action' => 'modify_column',
                    'field' => $field,
                    'strategy' => 'requires_migration',
                    'risk' => 'high',
                ];
                continue;
            }

            if ($beforeRequired !== $afterRequired) {
                $plan[] = [
                    'action' => 'modify_column',
                    'field' => $field,
                    'strategy' => 'safe',
                    'risk' => 'medium',
                ];
            }
        }

        return array_values($plan);
    }

    /**
     * @param array<string,array<string,mixed>> $bundle
     * @return array<string,mixed>
     */
    public static function buildDependencyGraph(array $bundle): array
    {
        $fieldMap = self::structuredFieldMap($bundle);
        $viewDefinition = is_array($bundle['view_definition'] ?? null) ? $bundle['view_definition'] : [];
        $moduleManifest = is_array($bundle['module_manifest'] ?? null) ? $bundle['module_manifest'] : [];
        $navigationDefinition = is_array($bundle['navigation_definition'] ?? null) ? $bundle['navigation_definition'] : [];

        $view = is_array($viewDefinition['view'] ?? null) ? $viewDefinition['view'] : [];
        $module = is_array($moduleManifest['module'] ?? null) ? $moduleManifest['module'] : [];
        $navigation = is_array($navigationDefinition['navigation'] ?? null) ? $navigationDefinition['navigation'] : [];
        $dataContract = is_array($viewDefinition['data_contract'] ?? null) ? $viewDefinition['data_contract'] : [];

        $moduleKey = self::generatedKey((string)($module['module_key'] ?? ''));
        if ($moduleKey === '') {
            $moduleKey = 'generated_module';
        }
        $viewKey = self::generatedKey((string)($view['view_key'] ?? 'index'));
        if ($viewKey === '') {
            $viewKey = 'index';
        }
        $viewRef = 'view:' . $viewKey;

        $routePath = trim((string)($view['route_path'] ?? $module['route_base'] ?? ''));
        $routeRef = 'route:' . ($routePath !== '' ? $routePath : '/apps/' . str_replace('_', '-', $moduleKey));

        $navigationKey = self::generatedKey((string)($navigation['key'] ?? ($moduleKey . '_nav')));
        if ($navigationKey === '') {
            $navigationKey = 'navigation';
        }
        $navigationRef = 'navigation:' . $navigationKey;

        $adapterRef = 'adapter:' . self::structuredAdapterName($bundle);

        $viewFieldsRaw = is_array($view['fields'] ?? null) ? $view['fields'] : [];
        $viewFields = [];
        foreach ($viewFieldsRaw as $fieldKey) {
            $normalized = self::generatedKey((string)$fieldKey);
            if ($normalized !== '') {
                $viewFields[$normalized] = true;
            }
        }
        if ($viewFields === []) {
            foreach (array_keys($fieldMap) as $fieldKey) {
                $viewFields[$fieldKey] = true;
            }
        }

        $filterFields = [];
        $allowedFilters = is_array($dataContract['allowed_filters'] ?? null) ? $dataContract['allowed_filters'] : [];
        foreach ($allowedFilters as $filterKey) {
            $normalized = self::generatedKey((string)$filterKey);
            if ($normalized !== '') {
                $filterFields[$normalized] = true;
            }
        }
        if ($filterFields === [] && $fieldMap !== []) {
            foreach (array_keys($fieldMap) as $fieldKey) {
                $filterFields[$fieldKey] = true;
            }
        }

        $navLabel = strtolower(trim((string)($navigation['label'] ?? '')));
        $navUrl = strtolower(trim((string)($navigation['url'] ?? '')));
        $fields = [];
        $edges = [];

        foreach (array_keys($fieldMap) as $fieldKey) {
            $viewRefs = [];
            if (!empty($viewFields[$fieldKey])) {
                $viewRefs[] = $viewRef;
            }

            $filterRefs = [];
            if (!empty($filterFields[$fieldKey])) {
                $filterRefs[] = 'filter:search';
            }

            $navigationRefs = [];
            if (($navLabel !== '' && str_contains($navLabel, $fieldKey)) || ($navUrl !== '' && str_contains($navUrl, $fieldKey))) {
                $navigationRefs[] = $navigationRef;
            }

            $adapterRefs = [$adapterRef];

            $fields[$fieldKey] = [
                'views' => array_values(array_unique($viewRefs)),
                'filters' => array_values(array_unique($filterRefs)),
                'navigation' => array_values(array_unique($navigationRefs)),
                'adapters' => array_values(array_unique($adapterRefs)),
            ];

            foreach ($fields[$fieldKey]['views'] as $target) {
                $edges[] = ['from' => 'field:' . $fieldKey, 'to' => $target, 'relation' => 'used_in_view'];
            }
            foreach ($fields[$fieldKey]['filters'] as $target) {
                $edges[] = ['from' => 'field:' . $fieldKey, 'to' => $target, 'relation' => 'used_in_filter'];
            }
            foreach ($fields[$fieldKey]['navigation'] as $target) {
                $edges[] = ['from' => 'field:' . $fieldKey, 'to' => $target, 'relation' => 'used_in_navigation'];
            }
            foreach ($fields[$fieldKey]['adapters'] as $target) {
                $edges[] = ['from' => 'field:' . $fieldKey, 'to' => $target, 'relation' => 'used_in_adapter'];
            }
        }

        $moduleRef = 'module:' . $moduleKey;
        $edges[] = ['from' => $moduleRef, 'to' => $routeRef, 'relation' => 'module_route'];
        $edges[] = ['from' => $routeRef, 'to' => $navigationRef, 'relation' => 'route_navigation'];

        $studioDataContract = StudioDataContractService::extract($bundle, []);
        $studioDependencyGraph = StudioDependencyGraphService::build($bundle, $studioDataContract);
        $fieldDownstream = self::buildFieldDownstreamMap($studioDependencyGraph);

        return [
            'fields' => $fields,
            'module_route_navigation' => [
                'module' => $moduleRef,
                'route' => $routeRef,
                'navigation_refs' => [$navigationRef],
            ],
            'edges' => $edges,
            'field_downstream' => $fieldDownstream,
            'studio_graph_summary' => is_array($studioDependencyGraph['summary'] ?? null)
                ? $studioDependencyGraph['summary']
                : [],
        ];
    }

    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @param array<string,mixed> $graph
     * @return array<int,array<string,mixed>>
     */
    public static function computeImpact(array $diff, array $graph): array
    {
        $impacts = [];
        $changes = is_array($diff['changes'] ?? null) ? $diff['changes'] : [];
        $fieldGraph = is_array($graph['fields'] ?? null) ? $graph['fields'] : [];
        $fieldDownstream = is_array($graph['field_downstream'] ?? null) ? $graph['field_downstream'] : [];
        $moduleRouteNav = is_array($graph['module_route_navigation'] ?? null) ? $graph['module_route_navigation'] : [];
        $routeRef = (string)($moduleRouteNav['route'] ?? 'route:unknown');
        $navigationRefs = is_array($moduleRouteNav['navigation_refs'] ?? null) ? $moduleRouteNav['navigation_refs'] : [];
        $defaultViews = [];
        $defaultFilters = [];
        $defaultAdapters = [];
        foreach ($fieldGraph as $usage) {
            if (!is_array($usage)) {
                continue;
            }
            foreach ((array)($usage['views'] ?? []) as $ref) {
                $refStr = trim((string)$ref);
                if ($refStr !== '') {
                    $defaultViews[] = $refStr;
                }
            }
            foreach ((array)($usage['filters'] ?? []) as $ref) {
                $refStr = trim((string)$ref);
                if ($refStr !== '') {
                    $defaultFilters[] = $refStr;
                }
            }
            foreach ((array)($usage['adapters'] ?? []) as $ref) {
                $refStr = trim((string)$ref);
                if ($refStr !== '') {
                    $defaultAdapters[] = $refStr;
                }
            }
        }
        $defaultViews = array_values(array_unique($defaultViews));
        $defaultFilters = array_values(array_unique($defaultFilters));
        $defaultAdapters = array_values(array_unique($defaultAdapters));

        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }

            $type = (string)($change['type'] ?? '');
            $path = (string)($change['path'] ?? '');
            $severity = strtolower((string)($change['impact'] ?? 'low'));
            if (!in_array($severity, ['high', 'medium', 'low'], true)) {
                $severity = 'low';
            }

            $entry = [
                'change' => $type,
                'path' => $path,
                'affects' => [],
                'severity' => $severity,
                'warning' => '',
            ];

            if (strpos($path, 'module.fields.') === 0) {
                $field = trim(substr($path, strlen('module.fields.')));
                $entry['field'] = $field;
                $usage = is_array($fieldGraph[$field] ?? null) ? $fieldGraph[$field] : [];
                $downstreamRefs = is_array($fieldDownstream[$field] ?? null) ? $fieldDownstream[$field] : [];
                $affects = [];
                foreach (['views', 'filters', 'navigation', 'adapters'] as $key) {
                    $refs = is_array($usage[$key] ?? null) ? $usage[$key] : [];
                    foreach ($refs as $ref) {
                        $refStr = trim((string)$ref);
                        if ($refStr !== '') {
                            $affects[] = $refStr;
                        }
                    }
                }
                foreach ($downstreamRefs as $downstreamRef) {
                    $downstreamRef = trim((string)$downstreamRef);
                    if ($downstreamRef !== '') {
                        $affects[] = $downstreamRef;
                    }
                }
                $entry['affects'] = array_values(array_unique($affects));
                if ($type === 'field_removed') {
                    if ($entry['affects'] === []) {
                        $entry['affects'] = array_values(array_unique(array_merge(
                            $defaultViews !== [] ? $defaultViews : ['view:index'],
                            $defaultFilters !== [] ? $defaultFilters : ['filter:search'],
                            $defaultAdapters !== [] ? $defaultAdapters : ['adapter:ModuleAdapter']
                        )));
                    }
                    $entry['severity'] = 'high';
                    $entry['warning'] = 'field_dependency_break_risk';
                } elseif ($type === 'field_modified' && $severity === 'high') {
                    $entry['warning'] = 'field_contract_change_risk';
                }
                $impacts[] = $entry;
                continue;
            }

            if ($type === 'view_changed' && $path === 'view.route_path') {
                $entry['affects'] = array_values(array_unique(array_merge([$routeRef], array_map('strval', $navigationRefs))));
                $entry['severity'] = 'high';
                $entry['warning'] = 'route_navigation_impact';
                $impacts[] = $entry;
                continue;
            }

            if ($type === 'nav_changed') {
                $entry['affects'] = array_values(array_map('strval', $navigationRefs));
                $entry['severity'] = $path === 'navigation.url' ? 'high' : 'medium';
                $entry['warning'] = $path === 'navigation.url' ? 'navigation_link_impact' : 'navigation_display_impact';
                $impacts[] = $entry;
                continue;
            }
        }

        return $impacts;
    }

    /**
     * @param array<int,array<string,mixed>> $impactAnalysis
     * @param array<string,mixed> $input
     * @return array{requires_acknowledgment:bool,has_high_impact:bool,confirmed:bool,acknowledged:bool,valid:bool,errors:array<int,string>}
     */
    public static function validateImpactAcknowledgment(array $impactAnalysis, array $input = []): array
    {
        $hasHighImpact = false;
        foreach ($impactAnalysis as $impact) {
            if (!is_array($impact)) {
                continue;
            }
            if (strtolower((string)($impact['severity'] ?? 'low')) === 'high') {
                $hasHighImpact = true;
                break;
            }
        }

        $confirmed = !empty($input['impact_confirmation']);
        $acknowledged = !empty($input['impact_acknowledged']);
        $errors = [];
        if ($hasHighImpact && !$confirmed) {
            $errors[] = 'ops.gui_studio.impact.error.confirmation_required';
        }
        if ($hasHighImpact && !$acknowledged) {
            $errors[] = 'ops.gui_studio.impact.error.ack_required';
        }

        return [
            'requires_acknowledgment' => $hasHighImpact,
            'has_high_impact' => $hasHighImpact,
            'confirmed' => $confirmed,
            'acknowledged' => $acknowledged,
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param array<string,array<string,mixed>> $previousBundle
     * @param array<string,array<string,mixed>> $currentBundle
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @return array<string,mixed>
     */
    public static function simulateFutureState(array $previousBundle, array $currentBundle, array $diff): array
    {
        $previousFields = self::structuredFieldMap($previousBundle);
        $currentFields = self::structuredFieldMap($currentBundle);
        $previousView = self::structuredViewMap($previousBundle);
        $currentView = self::structuredViewMap($currentBundle);

        $previousViewDefinition = is_array($previousBundle['view_definition'] ?? null) ? $previousBundle['view_definition'] : [];
        $currentViewDefinition = is_array($currentBundle['view_definition'] ?? null) ? $currentBundle['view_definition'] : [];
        $previousNavigationDefinition = is_array($previousBundle['navigation_definition'] ?? null) ? $previousBundle['navigation_definition'] : [];
        $currentNavigationDefinition = is_array($currentBundle['navigation_definition'] ?? null) ? $currentBundle['navigation_definition'] : [];

        $previousViewConfig = is_array($previousViewDefinition['view'] ?? null) ? $previousViewDefinition['view'] : [];
        $currentViewConfig = is_array($currentViewDefinition['view'] ?? null) ? $currentViewDefinition['view'] : [];
        $currentDataContract = is_array($currentViewDefinition['data_contract'] ?? null) ? $currentViewDefinition['data_contract'] : [];
        $previousNavigation = is_array($previousNavigationDefinition['navigation'] ?? null) ? $previousNavigationDefinition['navigation'] : [];
        $currentNavigation = is_array($currentNavigationDefinition['navigation'] ?? null) ? $currentNavigationDefinition['navigation'] : [];

        $newFields = array_values(array_diff(array_keys($currentFields), array_keys($previousFields)));
        sort($newFields);
        $removedFields = array_values(array_diff(array_keys($previousFields), array_keys($currentFields)));
        sort($removedFields);
        $remainingFields = array_values(array_intersect(array_keys($previousFields), array_keys($currentFields)));
        sort($remainingFields);

        $viewKey = self::generatedKey((string)($currentViewConfig['view_key'] ?? $previousViewConfig['view_key'] ?? 'index'));
        if ($viewKey === '') {
            $viewKey = 'index';
        }
        $routePath = trim((string)($currentView['route_path'] ?? ''));
        $viewFields = [];
        foreach ((array)($currentViewConfig['fields'] ?? []) as $fieldKey) {
            $normalized = self::generatedKey((string)$fieldKey);
            if ($normalized !== '') {
                $viewFields[$normalized] = true;
            }
        }
        if ($viewFields === []) {
            foreach (array_keys($currentFields) as $fieldKey) {
                $viewFields[$fieldKey] = true;
            }
        }

        $viewsAfter = [[
            'view' => 'view:' . $viewKey,
            'route' => $routePath,
            'fields' => array_values(array_keys($viewFields)),
        ]];

        $brokenViews = [];
        $warnings = [];

        foreach ((array)($currentViewConfig['fields'] ?? []) as $fieldKey) {
            $normalized = self::generatedKey((string)$fieldKey);
            if ($normalized === '') {
                continue;
            }
            if (!isset($currentFields[$normalized])) {
                $brokenViews[] = [
                    'view' => 'view:' . $viewKey,
                    'reason' => 'missing_required_field',
                    'field' => $normalized,
                ];
                $warnings[] = 'view_missing_field:' . $normalized;
            }
        }

        $allowedFilters = is_array($currentDataContract['allowed_filters'] ?? null) ? $currentDataContract['allowed_filters'] : [];
        foreach ($allowedFilters as $filterField) {
            $normalized = self::generatedKey((string)$filterField);
            if ($normalized === '') {
                continue;
            }
            if (!isset($currentFields[$normalized])) {
                $brokenViews[] = [
                    'view' => 'view:' . $viewKey,
                    'reason' => 'filter_references_removed_field',
                    'field' => $normalized,
                ];
                $warnings[] = 'filter_removed_field:' . $normalized;
            }
        }

        $navigationUrl = trim((string)($currentNavigation['url'] ?? ''));
        if ($navigationUrl !== '' && $routePath !== '' && $navigationUrl !== $routePath) {
            $brokenViews[] = [
                'view' => 'navigation:' . self::generatedKey((string)($currentNavigation['key'] ?? 'navigation')),
                'reason' => 'navigation_invalid_route',
                'expected_route' => $routePath,
                'actual_route' => $navigationUrl,
            ];
            $warnings[] = 'navigation_invalid_route';
        }

        $changes = is_array($diff['changes'] ?? null) ? $diff['changes'] : [];
        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }
            $type = (string)($change['type'] ?? '');
            $path = (string)($change['path'] ?? '');
            if ($type === 'field_removed' && strpos($path, 'module.fields.') === 0) {
                $warnings[] = 'field_removed:' . substr($path, strlen('module.fields.'));
            }
            if ($type === 'view_changed' && $path === 'view.route_path') {
                $warnings[] = 'route_changed';
            }
        }

        if ($removedFields !== [] && !empty($previousNavigation['url']) && !empty($currentNavigation['url']) && $previousNavigation['url'] !== $currentNavigation['url']) {
            $warnings[] = 'route_changed_with_removed_fields';
        }

        return [
            'views_after' => $viewsAfter,
            'broken_views' => array_values(array_unique($brokenViews, SORT_REGULAR)),
            'removed_fields' => $removedFields,
            'new_fields' => $newFields,
            'remaining_fields' => $remainingFields,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * @param array<string,mixed> $simulationPreview
     * @param array<string,mixed> $input
     * @return array{requires_override:bool,has_broken_views:bool,override:bool,reason:string,valid:bool,errors:array<int,string>}
     */
    public static function validateSimulationOverride(array $simulationPreview, array $input = []): array
    {
        $brokenViews = is_array($simulationPreview['broken_views'] ?? null) ? $simulationPreview['broken_views'] : [];
        $hasBrokenViews = $brokenViews !== [];
        $override = !empty($input['simulation_override']);
        $reason = trim((string)($input['simulation_override_reason'] ?? ''));

        $errors = [];
        if ($hasBrokenViews && !$override) {
            $errors[] = 'ops.gui_studio.simulation.error.override_required';
        }
        if ($hasBrokenViews && $reason === '') {
            $errors[] = 'ops.gui_studio.simulation.error.reason_required';
        }

        return [
            'requires_override' => $hasBrokenViews,
            'has_broken_views' => $hasBrokenViews,
            'override' => $override,
            'reason' => $reason,
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param array<int,array{strategy?:string}> $migrationPlan
     * @param array<string,mixed> $input
     * @return array{requires_override:bool,has_destructive:bool,override:bool,reason:string,valid:bool,errors:array<int,string>}
     */
    public static function validateMigrationPlanOverride(array $migrationPlan, array $input = []): array
    {
        $hasDestructive = false;
        foreach ($migrationPlan as $step) {
            if (!is_array($step)) {
                continue;
            }
            if (strtolower((string)($step['strategy'] ?? '')) === 'destructive') {
                $hasDestructive = true;
                break;
            }
        }

        $override = !empty($input['migration_override']);
        $reason = trim((string)($input['migration_override_reason'] ?? ''));
        $errors = [];
        if ($hasDestructive && !$override) {
            $errors[] = 'ops.gui_studio.migration.error.override_required';
        }
        if ($hasDestructive && $reason === '') {
            $errors[] = 'ops.gui_studio.migration.error.override_reason_required';
        }

        return [
            'requires_override' => $hasDestructive,
            'has_destructive' => $hasDestructive,
            'override' => $override,
            'reason' => $reason,
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param array<string,mixed> $studioDependencyGraph
     * @return array<string,array<int,string>>
     */
    private static function buildFieldDownstreamMap(array $studioDependencyGraph): array
    {
        $edges = is_array($studioDependencyGraph['edges'] ?? null)
            ? array_values(array_filter($studioDependencyGraph['edges'], 'is_array'))
            : [];
        if ($edges === []) {
            return [];
        }

        $affectsAdjacency = [];
        $fieldToView = [];

        foreach ($edges as $edge) {
            $from = trim((string)($edge['from'] ?? ''));
            $to = trim((string)($edge['to'] ?? ''));
            $relation = trim((string)($edge['relation'] ?? ''));
            if ($from === '' || $to === '' || $relation === '') {
                continue;
            }

            if ($relation === 'depends_on' && str_starts_with($from, 'field:')) {
                $fieldKey = self::generatedKey(substr($from, strlen('field:')));
                if ($fieldKey !== '') {
                    $fieldToView[$fieldKey][] = $to;
                }
            }

            if ($relation === 'affects') {
                $affectsAdjacency[$from][] = $to;
            }
        }

        $result = [];
        foreach ($fieldToView as $fieldKey => $starts) {
            $queue = array_values(array_unique(array_map('strval', $starts)));
            $visited = [];
            $downstream = [];

            while ($queue !== []) {
                $node = array_shift($queue);
                if (!is_string($node) || $node === '' || isset($visited[$node])) {
                    continue;
                }
                $visited[$node] = true;
                foreach ((array)($affectsAdjacency[$node] ?? []) as $nextNode) {
                    $next = trim((string)$nextNode);
                    if ($next === '' || isset($visited[$next])) {
                        continue;
                    }
                    $downstream[$next] = true;
                    $queue[] = $next;
                }
            }

            $result[$fieldKey] = array_values(array_keys($downstream));
        }

        return $result;
    }

    /** @param array<string,array<string,mixed>> $bundle */
    private static function structuredAdapterName(array $bundle): string
    {
        $viewDefinition = is_array($bundle['view_definition'] ?? null) ? $bundle['view_definition'] : [];
        $moduleManifest = is_array($bundle['module_manifest'] ?? null) ? $bundle['module_manifest'] : [];
        $dataContract = is_array($viewDefinition['data_contract'] ?? null) ? $viewDefinition['data_contract'] : [];
        $adapterClass = trim((string)($dataContract['adapter_class'] ?? ''));
        if ($adapterClass !== '') {
            $parts = explode('\\', $adapterClass);
            $last = trim((string)end($parts));
            if ($last !== '') {
                return $last;
            }
        }

        $module = is_array($moduleManifest['module'] ?? null) ? $moduleManifest['module'] : [];
        $moduleKey = self::generatedKey((string)($module['module_key'] ?? 'module'));
        if ($moduleKey === '') {
            $moduleKey = 'module';
        }
        $segments = explode('_', $moduleKey);
        $studly = '';
        foreach ($segments as $segment) {
            $segment = trim((string)$segment);
            if ($segment === '') {
                continue;
            }
            $studly .= ucfirst($segment);
        }
        if ($studly === '') {
            $studly = 'Module';
        }
        return $studly . 'Adapter';
    }

    /** @param array<string,array<string,mixed>> $bundle @return array<string,array<string,mixed>> */
    private static function structuredFieldMap(array $bundle): array
    {
        $moduleManifest = is_array($bundle['module_manifest'] ?? null) ? $bundle['module_manifest'] : [];
        $viewDefinition = is_array($bundle['view_definition'] ?? null) ? $bundle['view_definition'] : [];
        $source = [];
        if (is_array($moduleManifest['fields'] ?? null)) {
            $source = $moduleManifest['fields'];
        } elseif (is_array($viewDefinition['fields'] ?? null)) {
            $source = $viewDefinition['fields'];
        }

        $map = [];
        foreach ($source as $field) {
            if (!is_array($field)) {
                continue;
            }
            $key = self::generatedKey((string)($field['key'] ?? $field['name'] ?? ''));
            if ($key === '') {
                continue;
            }
            $map[$key] = [
                'key' => $key,
                'type' => strtolower((string)($field['type'] ?? 'string')),
                'required' => !empty($field['required']),
                'default' => (string)($field['default'] ?? ''),
            ];
        }
        ksort($map);
        return $map;
    }

    /** @param array<string,array<string,mixed>> $bundle @return array{view_kind:string,route_path:string} */
    private static function structuredViewMap(array $bundle): array
    {
        $viewDefinition = is_array($bundle['view_definition'] ?? null) ? $bundle['view_definition'] : [];
        $view = is_array($viewDefinition['view'] ?? null) ? $viewDefinition['view'] : [];
        return [
            'view_kind' => strtolower(trim((string)($view['view_kind'] ?? ''))),
            'route_path' => trim((string)($view['route_path'] ?? '')),
        ];
    }

    /** @param array<string,array<string,mixed>> $bundle @return array{url:string,label:string} */
    private static function structuredNavigationMap(array $bundle): array
    {
        $navigationDefinition = is_array($bundle['navigation_definition'] ?? null) ? $bundle['navigation_definition'] : [];
        $navigation = is_array($navigationDefinition['navigation'] ?? null) ? $navigationDefinition['navigation'] : [];
        return [
            'url' => trim((string)($navigation['url'] ?? '')),
            'label' => trim((string)($navigation['label'] ?? '')),
        ];
    }

    /** @param mixed $value */
    private static function stableJson($value): string
    {
        return (string)json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function displayName(string $key): string
    {
        $normalized = preg_replace('/[^a-z0-9]+/i', ' ', $key) ?? '';
        $parts = preg_split('/\s+/', trim($normalized)) ?: [];
        $name = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $name .= ucfirst(strtolower($part));
        }

        return $name !== '' ? $name : 'Draft';
    }

    /** @param array<int|string,mixed> $fields @return array<int,array<string,mixed>> */
    private static function normalizeGeneratedFields(array $fields): array
    {
        $normalized = [];
        foreach ($fields as $key => $field) {
            if (is_string($field)) {
                $field = ['key' => $field];
            }
            if (!is_array($field)) {
                continue;
            }

            $fieldKey = self::generatedKey((string)($field['key'] ?? $field['name'] ?? (is_string($key) ? $key : '')));
            if ($fieldKey === '' || isset($normalized[$fieldKey])) {
                continue;
            }
            $type = strtolower(trim((string)($field['type'] ?? 'string')));
            if ($type === 'int') {
                $type = 'integer';
            }
            if (!in_array($type, ['string', 'integer', 'select'], true)) {
                $type = 'string';
            }
            $options = [];
            foreach ((array)($field['options'] ?? []) as $option) {
                $safeOption = self::generatedKey((string)$option);
                if ($safeOption !== '') {
                    $options[] = $safeOption;
                }
            }
            if ($type === 'select' && $options === []) {
                $options = ['active', 'inactive'];
            }
            $label = self::safeDisplayText((string)($field['label'] ?? self::displayName($fieldKey)));
            $normalized[$fieldKey] = [
                'key' => $fieldKey,
                'label' => $label !== '' ? $label : self::displayName($fieldKey),
                'type' => $type,
                'required' => !empty($field['required']),
                'default' => self::safeGeneratedCellValue((string)($field['default'] ?? ($type === 'select' ? ($options[0] ?? '') : ''))),
                'options' => array_values(array_unique($options)),
            ];
        }
        return array_values($normalized);
    }

    private static function generatedKey(string $value): string
    {
        $key = strtolower(trim($value));
        $key = str_replace('-', '_', $key);
        $key = preg_replace('/[^a-z0-9_]+/', '_', $key) ?? '';
        $key = trim($key, '_');
        return $key;
    }

    /** @param array<string,mixed> $layout @return array<string,mixed> */
    private static function normalizeVisualLayout(array $layout, string $viewKind): array
    {
        $itemsRaw = is_array($layout['items'] ?? null) ? $layout['items'] : [];
        $relationsRaw = is_array($layout['relations'] ?? null) ? $layout['relations'] : [];
        $items = [];
        foreach ($itemsRaw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = self::generatedKey((string)($item['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $component = self::generatedKey((string)($item['component'] ?? 'table'));
            if (!in_array($component, ['table', 'form', 'kpi_card', 'text_block'], true)) {
                $component = 'text_block';
            }
            $x = max(0, min(11, (int)($item['x'] ?? 0)));
            $y = max(0, (int)($item['y'] ?? 0));
            $w = max(1, min(12, (int)($item['w'] ?? 12)));
            if ($x + $w > 12) {
                $w = 12 - $x;
            }
            $h = max(1, min(24, (int)($item['h'] ?? 4)));
            $group = self::generatedKey((string)($item['group'] ?? ''));
            if ($group === '') {
                $group = 'default';
            }

            $items[] = [
                'id' => $id,
                'x' => $x,
                'y' => $y,
                'w' => $w,
                'h' => $h,
                'group' => $group,
                'component' => $component,
                'props' => self::normalizeVisualComponentProps($component, is_array($item['props'] ?? null) ? $item['props'] : []),
                'data_binding' => self::normalizeVisualDataBinding($component, (string)($item['data_binding'] ?? '')),
            ];
        }

        if ($items === []) {
            $defaultComponent = $viewKind === 'form' ? 'form' : 'table';
            $items[] = [
                'id' => $defaultComponent . '_main',
                'x' => 0,
                'y' => 0,
                'w' => 12,
                'h' => 6,
                'group' => 'default',
                'component' => $defaultComponent,
                'props' => self::normalizeVisualComponentProps($defaultComponent, []),
                'data_binding' => self::normalizeVisualDataBinding($defaultComponent, ''),
            ];
            if ($viewKind === 'dashboard') {
                $items[] = [
                    'id' => 'kpi_card_1',
                    'x' => 0,
                    'y' => 6,
                    'w' => 3,
                    'h' => 3,
                    'group' => 'summary',
                    'component' => 'kpi_card',
                    'props' => self::normalizeVisualComponentProps('kpi_card', []),
                    'data_binding' => self::normalizeVisualDataBinding('kpi_card', ''),
                ];
            }
        }

        $itemIds = array_values(array_map(static fn(array $item): string => (string)($item['id'] ?? ''), $items));
        $relations = [];
        foreach ($relationsRaw as $relation) {
            if (!is_array($relation)) {
                continue;
            }
            $sourceId = self::generatedKey((string)($relation['source_id'] ?? ''));
            $targetId = self::generatedKey((string)($relation['target_id'] ?? ''));
            $type = self::generatedKey((string)($relation['type'] ?? 'affects_table'));
            if ($sourceId === '' || $targetId === '' || !in_array($sourceId, $itemIds, true) || !in_array($targetId, $itemIds, true)) {
                continue;
            }
            if (!in_array($type, ['affects_table', 'filter_to_table', 'filter_to_kpi', 'form_refresh_table', 'table_to_kpi_derived'], true)) {
                $type = 'affects_table';
            }
            $relations[] = [
                'source_id' => $sourceId,
                'target_id' => $targetId,
                'type' => $type,
            ];
        }

        return [
            'type' => 'grid',
            'columns' => 12,
            'rows' => 'auto',
            'items' => $items,
            'relations' => array_values($relations),
        ];
    }

    /** @return array<string,array{required_props:array<int,string>,default_config:array<string,mixed>}> */
    private static function visualComponentSchema(): array
    {
        return [
            'filter' => [
                'required_props' => ['label', 'field', 'placeholder'],
                'default_config' => ['label' => 'Filter', 'field' => '', 'placeholder' => 'Type to filter'],
            ],
            'table' => [
                'required_props' => ['title', 'sample_rows', 'density'],
                'default_config' => ['title' => 'Table', 'sample_rows' => 3, 'density' => 'comfortable'],
            ],
            'form' => [
                'required_props' => ['title', 'submit_label', 'show_required'],
                'default_config' => ['title' => 'Form', 'submit_label' => 'Submit', 'show_required' => true],
            ],
            'kpi_card' => [
                'required_props' => ['label', 'value', 'delta'],
                'default_config' => ['label' => 'KPI Card', 'value' => '42', 'delta' => '+4.8%'],
            ],
            'text_block' => [
                'required_props' => ['title', 'body', 'align'],
                'default_config' => ['title' => 'Text Block', 'body' => 'Text Block', 'align' => 'left'],
            ],
        ];
    }

    /** @param array<string,mixed> $rawProps @return array<string,mixed> */
    private static function normalizeVisualComponentProps(string $component, array $rawProps): array
    {
        $schema = self::visualComponentSchema();
        $componentSchema = $schema[$component] ?? $schema['text_block'];
        $defaults = is_array($componentSchema['default_config'] ?? null) ? $componentSchema['default_config'] : [];

        $props = [];
        foreach ($defaults as $key => $defaultValue) {
            $value = array_key_exists($key, $rawProps) ? $rawProps[$key] : $defaultValue;
            if (is_bool($defaultValue)) {
                $props[$key] = (bool)$value;
                continue;
            }
            if (is_int($defaultValue)) {
                $props[$key] = (int)$value;
                continue;
            }
            $props[$key] = trim((string)$value);
            if ($props[$key] === '') {
                $props[$key] = (string)$defaultValue;
            }
        }

        return $props;
    }

    private static function normalizeVisualDataBinding(string $component, string $binding): string
    {
        $binding = trim($binding);
        if ($binding !== '') {
            return $binding;
        }

        return match ($component) {
            'filter' => 'module.rows',
            'table' => 'module.rows',
            'form' => 'module.fields',
            'kpi_card' => 'module.metrics.total',
            default => 'module.description',
        };
    }

    private static function safeDisplayText(string $value): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\\s+/', ' ', $value) ?? '';
        return substr($value, 0, 120);
    }

    private static function safeGeneratedCellValue(string $value): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\\s+/', ' ', $value) ?? '';
        return substr($value, 0, 240);
    }
}
