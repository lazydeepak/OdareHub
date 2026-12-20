<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Validates Studio draft bundles and visual layout schemas into the governed check report.
 * Layer: Apps\Studio\Services
 * Dependencies: StudioMetadataService for shared generated identity.
 * Key Side Effects: None; pure validation.
 */
final class StudioValidationService
{
    /**
     * @param array<string,string> $payload
     * @return array{ok:bool,errors:array<int,string>,checks:array<int,array<string,mixed>>,decoded:array<string,array<string,mixed>>}
     */
    public static function validateBundle(array $payload): array
    {
        $errors = [];
        $checks = [];
        $decoded = [];

        $required = [
            'app_manifest' => 'studio.app-manifest.v1',
            'module_manifest' => 'studio.module-manifest.v1',
            'view_definition' => 'studio.view-manifest.v1',
            'navigation_definition' => 'studio.navigation-manifest.v1',
        ];

        foreach ($required as $key => $schema) {
            $jsonText = trim((string)($payload[$key] ?? ''));
            if ($jsonText === '') {
                $errors[] = 'ops.gui_studio.error.missing_json_' . $key;
                continue;
            }
            $obj = json_decode($jsonText, true);
            if (!is_array($obj)) {
                $errors[] = 'ops.gui_studio.error.invalid_json_' . $key;
                continue;
            }
            $decoded[$key] = $obj;

            $actualSchema = trim((string)($obj['schema_version'] ?? ''));
            $pass = $actualSchema === $schema;
            $checks[] = [
                'name' => 'schema:' . $key,
                'pass' => $pass,
                'message_key' => $pass ? 'ops.gui_studio.check.schema_ok' : 'ops.gui_studio.check.schema_mismatch',
                'context' => $key,
            ];
            if (!$pass) {
                $errors[] = 'ops.gui_studio.error.schema_mismatch';
            }
        }

        $rawBundle = implode("\n", array_map(static fn($value): string => (string)$value, $payload));
        $containsPhp = stripos($rawBundle, '<?php') !== false || stripos($rawBundle, '<?=') !== false;
        $checks[] = [
            'name' => 'no_arbitrary_php',
            'pass' => !$containsPhp,
            'message_key' => !$containsPhp ? 'ops.gui_studio.check.no_php_ok' : 'ops.gui_studio.check.no_php_invalid',
            'context' => 'draft_bundle',
        ];
        if ($containsPhp) {
            $errors[] = 'ops.gui_studio.error.no_php';
        }

        if (isset($decoded['view_definition']['view']) && is_array($decoded['view_definition']['view'])) {
            $view = $decoded['view_definition']['view'];
            $routePath = trim((string)($view['route_path'] ?? ''));
            $surface = trim((string)($view['surface'] ?? ''));

            $routeValid = (bool)preg_match('#^/(ops|admin|u|displays|apps)/#', $routePath);
            $checks[] = [
                'name' => 'route_prefix',
                'pass' => $routeValid,
                'message_key' => $routeValid ? 'ops.gui_studio.check.route_prefix_ok' : 'ops.gui_studio.check.route_prefix_invalid',
                'context' => $routePath,
            ];
            if (!$routeValid) {
                $errors[] = 'ops.gui_studio.error.route_prefix';
            }

            $surfaceRouteValid = true;
            if ($surface === 'operator' && strpos($routePath, '/u/') !== 0) {
                $surfaceRouteValid = false;
            }
            if ($surface === 'admin' && strpos($routePath, '/u/') === 0) {
                $surfaceRouteValid = false;
            }
            $checks[] = [
                'name' => 'surface_route_confinement',
                'pass' => $surfaceRouteValid,
                'message_key' => $surfaceRouteValid ? 'ops.gui_studio.check.surface_route_ok' : 'ops.gui_studio.check.surface_route_invalid',
                'context' => $surface,
            ];
            if (!$surfaceRouteValid) {
                $errors[] = 'ops.gui_studio.error.surface_route';
            }

            $titleKey = trim((string)($view['title_key'] ?? ''));
            $descKey = trim((string)($view['description_key'] ?? ''));
            $i18nValid = $titleKey !== '' && $descKey !== '';
            $checks[] = [
                'name' => 'view_i18n',
                'pass' => $i18nValid,
                'message_key' => $i18nValid ? 'ops.gui_studio.check.i18n_ok' : 'ops.gui_studio.check.i18n_missing',
                'context' => 'view',
            ];
            if (!$i18nValid) {
                $errors[] = 'ops.gui_studio.error.i18n_missing';
            }

            $csrfFlag = (bool)($decoded['view_definition']['security']['csrf_for_mutations'] ?? false);
            $checks[] = [
                'name' => 'csrf_for_mutations',
                'pass' => $csrfFlag,
                'message_key' => $csrfFlag ? 'ops.gui_studio.check.csrf_ok' : 'ops.gui_studio.check.csrf_missing',
                'context' => 'view.security',
            ];
            if (!$csrfFlag) {
                $errors[] = 'ops.gui_studio.error.csrf_missing';
            }

            $layout = is_array($decoded['view_definition']['layout'] ?? null) ? $decoded['view_definition']['layout'] : [];
            $layoutErrors = self::validateVisualLayoutSchema($layout);
            $checks[] = [
                'name' => 'layout_schema',
                'pass' => $layoutErrors === [],
                'message_key' => $layoutErrors === [] ? 'ops.gui_studio.check.schema_ok' : 'ops.gui_studio.check.schema_mismatch',
                'context' => 'view.layout',
            ];
            if ($layoutErrors !== []) {
                foreach ($layoutErrors as $layoutError) {
                    $errors[] = $layoutError;
                }
            }
        }

        if (isset($decoded['navigation_definition']['navigation']) && is_array($decoded['navigation_definition']['navigation'])) {
            $nav = $decoded['navigation_definition']['navigation'];
            $scope = trim((string)($nav['scope'] ?? ''));
            $url = trim((string)($nav['url'] ?? ''));

            $navScopeValid = !($scope === 'admin' && strpos($url, '/u/') === 0);
            $checks[] = [
                'name' => 'nav_scope_confinement',
                'pass' => $navScopeValid,
                'message_key' => $navScopeValid ? 'ops.gui_studio.check.nav_scope_ok' : 'ops.gui_studio.check.nav_scope_invalid',
                'context' => $scope,
            ];
            if (!$navScopeValid) {
                $errors[] = 'ops.gui_studio.error.nav_scope';
            }
        }

        return [
            'ok' => $errors === [],
            'errors' => array_values(array_unique($errors)),
            'checks' => $checks,
            'decoded' => $decoded,
        ];
    }

    /** @param array<string,mixed> $layout @return array<int,string> */
    private static function validateVisualLayoutSchema(array $layout): array
    {
        $errors = [];
        $componentSchema = self::visualComponentSchema();
        $type = strtolower(trim((string)($layout['type'] ?? 'grid')));
        $columns = (int)($layout['columns'] ?? 12);
        $rows = trim((string)($layout['rows'] ?? 'auto'));
        $items = is_array($layout['items'] ?? null) ? $layout['items'] : [];
        $relations = is_array($layout['relations'] ?? null) ? $layout['relations'] : [];

        if ($type !== 'grid') {
            $errors[] = 'ops.gui_studio.error.layout_invalid_type';
        }
        if ($columns !== 12) {
            $errors[] = 'ops.gui_studio.error.layout_invalid_columns';
        }
        if ($rows === '') {
            $errors[] = 'ops.gui_studio.error.layout_invalid_rows';
        }
        if ($items === []) {
            $errors[] = 'ops.gui_studio.error.layout_missing_items';
            return array_values(array_unique($errors));
        }

        $seenIds = [];
        $gridOccupancy = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_item';
                continue;
            }

            $id = StudioMetadataService::generatedKey((string)($item['id'] ?? ''));
            $component = StudioMetadataService::generatedKey((string)($item['component'] ?? ''));
            $x = (int)($item['x'] ?? 0);
            $y = (int)($item['y'] ?? 0);
            $w = (int)($item['w'] ?? 0);
            $h = (int)($item['h'] ?? 0);
            $group = StudioMetadataService::generatedKey((string)($item['group'] ?? ''));
            $props = is_array($item['props'] ?? null) ? $item['props'] : [];
            $dataBinding = trim((string)($item['data_binding'] ?? ''));

            if ($id === '') {
                $errors[] = 'ops.gui_studio.error.layout_item_id_required';
                continue;
            }
            if (isset($seenIds[$id])) {
                $errors[] = 'ops.gui_studio.error.layout_item_duplicate_id';
                continue;
            }
            $seenIds[$id] = true;

            if ($group === '') {
                $errors[] = 'ops.gui_studio.error.layout_invalid_group';
            }

            if (!in_array($component, ['filter', 'table', 'form', 'kpi_card', 'text_block'], true)) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_component';
                continue;
            }

            $requiredProps = is_array($componentSchema[$component]['required_props'] ?? null)
                ? $componentSchema[$component]['required_props']
                : [];
            foreach ($requiredProps as $requiredProp) {
                if (!array_key_exists($requiredProp, $props)) {
                    $errors[] = 'ops.gui_studio.error.layout_missing_component_props';
                    break;
                }
            }
            if ($dataBinding === '') {
                $errors[] = 'ops.gui_studio.error.layout_missing_data_binding';
            } elseif (!preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)*$/i', $dataBinding)) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_data_binding';
            } else {
                $bindingType = '';
                if ($dataBinding === 'module.rows') {
                    $bindingType = 'array_rows';
                } elseif ($dataBinding === 'module.fields') {
                    $bindingType = 'array_fields';
                } elseif ($dataBinding === 'module.description') {
                    $bindingType = 'string';
                } elseif (str_starts_with($dataBinding, 'module.metrics.')) {
                    $bindingType = 'number';
                }

                if ($bindingType === '') {
                    $errors[] = 'ops.gui_studio.error.layout_invalid_data_binding';
                } elseif ($component === 'filter' && $bindingType !== 'array_rows') {
                    $errors[] = 'ops.gui_studio.error.layout_binding_type_filter';
                } elseif ($component === 'table' && $bindingType !== 'array_rows') {
                    $errors[] = 'ops.gui_studio.error.layout_binding_type_table';
                } elseif ($component === 'form' && $bindingType !== 'array_fields') {
                    $errors[] = 'ops.gui_studio.error.layout_binding_type_form';
                } elseif ($component === 'kpi_card' && !in_array($bindingType, ['number', 'string'], true)) {
                    $errors[] = 'ops.gui_studio.error.layout_binding_type_kpi';
                } elseif ($component === 'text_block' && $bindingType !== 'string') {
                    $errors[] = 'ops.gui_studio.error.layout_binding_type_text';
                }
            }

            if ($x < 0 || $y < 0 || $w < 1 || $h < 1 || ($x + $w) > 12) {
                $errors[] = 'ops.gui_studio.error.layout_out_of_bounds';
                continue;
            }

            for ($row = $y; $row < $y + $h; $row++) {
                for ($col = $x; $col < $x + $w; $col++) {
                    $cell = $row . ':' . $col;
                    if (isset($gridOccupancy[$cell])) {
                        $errors[] = 'ops.gui_studio.error.layout_overlap';
                        break 2;
                    }
                    $gridOccupancy[$cell] = $id;
                }
            }
        }

        foreach ($relations as $relation) {
            if (!is_array($relation)) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_relation';
                continue;
            }
            $sourceId = StudioMetadataService::generatedKey((string)($relation['source_id'] ?? ''));
            $targetId = StudioMetadataService::generatedKey((string)($relation['target_id'] ?? ''));
            $type = StudioMetadataService::generatedKey((string)($relation['type'] ?? 'affects_table'));
            if ($sourceId === '' || $targetId === '' || !isset($seenIds[$sourceId]) || !isset($seenIds[$targetId])) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_relation';
                continue;
            }
            if (!in_array($type, ['affects_table', 'filter_to_table', 'filter_to_kpi', 'form_refresh_table', 'table_to_kpi_derived'], true)) {
                $errors[] = 'ops.gui_studio.error.layout_invalid_relation';
            }
        }

        return array_values(array_unique($errors));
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
}
