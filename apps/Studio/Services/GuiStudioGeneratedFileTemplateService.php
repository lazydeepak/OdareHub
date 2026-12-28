<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio generated file templates (extracted
 * Pass 268 from GuiStudioService; behavior verbatim).
 * Effect: pure string generation (plus read-only live-styles
 * extraction for user-block preservation) — builds the generated
 * module file set (manifest/module contracts, routes, navigation,
 * styles, controller, provider, view, locales) and app-level
 * manifest/styles templates. No file writes; governed application
 * and rollback stay in their owning services. GuiStudioService
 * keeps delegating facades. Compile constants are mirrored here
 * and must stay in sync with facade copies.
 */
final class GuiStudioGeneratedFileTemplateService
{
    private const FIRST_APPLY_GENERATOR_ID = 'erp_app_studio.first_apply.v1';

    private const GENERATED_ROOT = 'apps/Generated';

    private const GENERATED_TMP_ROOT = 'apps/Generated/tmp';

    public static function generatedModuleFiles(array $context, array $snapshot, ?string $baseOverride = null): array
    {
        $base = $baseOverride !== null ? $baseOverride : (string)$context['relative_path'];
        $compileId = (string)($snapshot['compile_id'] ?? '');
        $manifest = [
            'schema_version' => 'studio.generated-module.v1',
            'generated_by' => 'studio',
            'generator_id' => self::FIRST_APPLY_GENERATOR_ID,
            'compile_id' => $compileId,
            'app_key' => (string)$context['app_key'],
            'module_key' => (string)$context['module_key'],
            'display_name' => (string)$context['display_name'],
            'app_display_name' => (string)$context['app_display_name'],
            'route_path' => (string)$context['route_path'],
            'view_file' => (string)$context['view_file'],
            'provider' => [
                'namespace' => (string)$context['provider_namespace'],
                'class' => (string)$context['provider_class'],
                'file' => 'Providers/' . (string)$context['provider_class'] . '.php',
            ],
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
            'created_at' => gmdate('c'),
            'live_path' => (string)$context['relative_path'],
            'navigation' => $context['navigation'],
            'fields' => is_array($context['fields'] ?? null) ? array_values($context['fields']) : [],
            'templates' => $context['templates'],
            'safety' => [
                'output_root' => self::GENERATED_ROOT,
                'temp_root' => self::GENERATED_TMP_ROOT,
                'raw_php_injection_allowed' => false,
                'db_schema_execution_allowed' => false,
            ],
            'styles' => [[
                'key' => 'generated.' . (string)$context['app_key'] . '.' . (string)$context['module_key'],
                'path' => 'styles.css',
                'scope' => 'module',
                'module' => (string)$context['module_key'],
                'surfaces' => ['admin', 'operator'],
                'order' => 300,
            ]],
        ];
        $module = [
            'schema_version' => 'studio.generated-module-contract.v1',
            'app_key' => (string)$context['app_key'],
            'module_key' => (string)$context['module_key'],
            'display_name' => (string)$context['display_name'],
            'route_path' => (string)$context['route_path'],
            'template' => (string)$context['templates']['module'],
            'compile_id' => $compileId,
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'fields' => is_array($context['fields'] ?? null) ? array_values($context['fields']) : [],
        ];

        return [
            $base . '/manifest.json' => (string)json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
            $base . '/module.json' => (string)json_encode($module, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
            $base . '/routes.php' => self::generatedRoutesFile($context),
            $base . '/navigation.php' => self::generatedNavigationFile($context),
            $base . '/styles.css' => self::generatedModuleStylesFile($context),
            $base . '/Controllers/' . (string)$context['controller_class'] . '.php' => self::generatedControllerFile($context),
            $base . '/Providers/' . (string)$context['provider_class'] . '.php' => self::generatedProviderFile($context),
            $base . '/Views/' . (string)$context['view_file'] => self::generatedViewFile($context),
            $base . '/lang/en.php' => self::generatedLocaleFile($context, 'en'),
            $base . '/lang/ja.php' => self::generatedLocaleFile($context, 'ja'),
            $base . '/lang/ne.php' => self::generatedLocaleFile($context, 'ne'),
        ];
    }

    public static function generatedRoutesFile(array $context): string
    {
        return "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "return [\n"
            . "    'contract' => 'studio.generated-route.v1',\n"
            . "    'route_path' => " . var_export((string)$context['route_path'], true) . ",\n"
            . "    'controller' => " . var_export((string)$context['controller_class'], true) . ",\n"
            . "    'view' => " . var_export((string)$context['view_file'], true) . ",\n"
            . "];\n";
    }

    public static function generatedModuleStylesFile(array $context): string
    {
        $appKey = (string)$context['app_key'];
        $moduleKey = (string)$context['module_key'];
        $viewKey = (string)($context['view_key'] ?? 'index');
        $generated = "/* studio:generated-start  app={$appKey} module={$moduleKey}  do-not-edit */\n"
            . "[data-studio-app=\"{$appKey}\"][data-studio-module=\"{$moduleKey}\"] {\n"
            . "    /* module root scope */\n"
            . "}\n"
            . "[data-studio-app=\"{$appKey}\"][data-studio-module=\"{$moduleKey}\"] [data-view-id=\"{$viewKey}\"] {\n"
            . "    /* view: {$viewKey} */\n"
            . "}\n"
            . "/* studio:generated-end */\n";

        $userBlock = self::extractUserStylesBlock(GuiStudioGeneratedApplyPlanService::absolutePath((string)$context['relative_path'] . '/styles.css'));
        return $generated . "\n" . $userBlock;
    }

    public static function extractUserStylesBlock(string $liveAbsolutePath): string
    {
        $default = "/* studio:user-start */\n/* Hand-edited styles below this line are preserved across Studio re-applies. */\n/* studio:user-end */\n";
        if (!is_file($liveAbsolutePath)) {
            return $default;
        }
        $existing = @file_get_contents($liveAbsolutePath);
        if (!is_string($existing) || $existing === '') {
            return $default;
        }
        if (preg_match('#/\\*\\s*studio:user-start\\s*\\*/.*?/\\*\\s*studio:user-end\\s*\\*/#s', $existing, $matches)) {
            return $matches[0] . "\n";
        }
        return $default;
    }

    public static function generatedAppStylesFile(string $appKey): string
    {
        return "/* studio:generated-start  app={$appKey}  do-not-edit */\n"
            . "[data-studio-app=\"{$appKey}\"] {\n"
            . "    /* app-scope root */\n"
            . "}\n"
            . "/* studio:generated-end */\n\n"
            . "/* studio:user-start */\n"
            . "/* Hand-edited app-level styles below this line are preserved. */\n"
            . "/* studio:user-end */\n";
    }

    public static function generatedAppManifestFile(string $appKey, string $appDisplayName): string
    {
        $manifest = [
            'schema_version' => 'studio.generated-app.v1',
            'generated_by' => 'studio',
            'app_key' => $appKey,
            'display_name' => $appDisplayName,
            'created_at' => gmdate('c'),
            'styles' => [[
                'key' => 'generated.' . $appKey . '.app',
                'path' => 'styles.css',
                'scope' => 'app',
                'surfaces' => ['admin', 'operator'],
                'order' => 200,
            ]],
        ];
        return (string)json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }

    public static function generatedNavigationFile(array $context): string
    {
        $navigation = is_array($context['navigation'] ?? null) ? $context['navigation'] : [];
        return "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "return [\n"
            . "    'contract' => 'navigation.v1',\n"
            . "    'owner' => " . var_export((string)$context['app_key'], true) . ",\n"
            . "    'items' => [[\n"
            . "        'source_key' => 'studio.generated." . (string)$context['app_key'] . "." . (string)$context['module_key'] . "',\n"
            . "        'group' => 'Apps',\n"
            . "        'section' => " . var_export((string)($navigation['section'] ?? ''), true) . ",\n"
            . "        'module' => " . var_export((string)$context['module_key'], true) . ",\n"
            . "        'owner' => " . var_export((string)$context['app_key'], true) . ",\n"
            . "        'key' => " . var_export((string)($navigation['key'] ?? ''), true) . ",\n"
            . "        'label' => " . var_export((string)($navigation['label'] ?? ''), true) . ",\n"
            . "        'url' => " . var_export((string)$context['route_path'], true) . ",\n"
            . "        'visible_if' => 'role_platform_admin_or_sysadmin',\n"
            . "        'nav_visible' => true,\n"
            . "        'order' => " . (int)($navigation['order'] ?? 50) . ",\n"
            . "        'priority' => " . (int)($navigation['priority'] ?? 80) . ",\n"
            . "    ]],\n"
            . "];\n";
    }

    public static function generatedControllerFile(array $context): string
    {
        return "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "final class " . (string)$context['controller_class'] . "\n"
            . "{\n"
            . "    public static function viewData(): array\n"
            . "    {\n"
            . "        return [\n"
            . "            'pageTitle' => " . var_export((string)$context['display_name'], true) . ",\n"
            . "            'generatedModule' => [\n"
            . "                'app_key' => " . var_export((string)$context['app_key'], true) . ",\n"
            . "                'module_key' => " . var_export((string)$context['module_key'], true) . ",\n"
            . "                'route_path' => " . var_export((string)$context['route_path'], true) . ",\n"
            . "            ],\n"
            . "        ];\n"
            . "    }\n"
            . "}\n";
    }

    public static function generatedProviderFile(array $context): string
    {
        $fields = is_array($context['fields'] ?? null) ? array_values($context['fields']) : [];
        return "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "namespace " . (string)$context['provider_namespace'] . ";\n\n"
            . "final class " . (string)$context['provider_class'] . "\n"
            . "{\n"
            . "    /** @return array<int,array<string,mixed>> */\n"
            . "    public static function fields(): array\n"
            . "    {\n"
            . "        return " . var_export($fields, true) . ";\n"
            . "    }\n\n"
            . "    /** @param array<string,mixed> \$query @return array<string,mixed> */\n"
            . "    public static function records(array \$query = []): array\n"
            . "    {\n"
            . "        \$rows = self::readRows();\n"
            . "        \$search = strtolower(trim((string)(\$query['q'] ?? '')));\n"
            . "        if (\$search !== '') {\n"
            . "            \$rows = array_values(array_filter(\$rows, static function (array \$row) use (\$search): bool {\n"
            . "                foreach (\$row as \$value) {\n"
            . "                    if (str_contains(strtolower((string)\$value), \$search)) {\n"
            . "                        return true;\n"
            . "                    }\n"
            . "                }\n"
            . "                return false;\n"
            . "            }));\n"
            . "        }\n"
            . "        \$filters = [];\n"
            . "        foreach (self::fields() as \$field) {\n"
            . "            \$key = (string)(\$field['key'] ?? '');\n"
            . "            if (\$key === '' || (string)(\$field['type'] ?? '') !== 'select') {\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$filterKey = 'filter_' . \$key;\n"
            . "            \$filterValue = trim((string)(\$query[\$filterKey] ?? ''));\n"
            . "            if (\$filterValue === '') {\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$filters[\$key] = \$filterValue;\n"
            . "            \$rows = array_values(array_filter(\$rows, static fn(array \$row): bool => (string)(\$row[\$key] ?? '') === \$filterValue));\n"
            . "        }\n"
            . "        \$sort = self::fieldKey((string)(\$query['sort'] ?? ''));\n"
            . "        \$dir = strtolower((string)(\$query['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';\n"
            . "        if (\$sort !== '' && self::fieldByKey(\$sort) !== null) {\n"
            . "            usort(\$rows, static function (array \$a, array \$b) use (\$sort, \$dir): int {\n"
            . "                \$cmp = strnatcasecmp((string)(\$a[\$sort] ?? ''), (string)(\$b[\$sort] ?? ''));\n"
            . "                return \$dir === 'desc' ? -\$cmp : \$cmp;\n"
            . "            });\n"
            . "        }\n"
            . "        return ['rows' => array_map([self::class, 'formatRow'], \$rows), 'filters' => \$filters, 'sort' => ['field' => \$sort, 'dir' => \$dir]];\n"
            . "    }\n\n"
            . "    /** @param array<string,mixed> \$input @return array<string,mixed> */\n"
            . "    public static function save(array \$input): array\n"
            . "    {\n"
            . "        \$validation = self::validate(\$input);\n"
            . "        if (empty(\$validation['valid'])) {\n"
            . "            return ['ok' => false, 'message' => 'validation_failed', 'errors' => \$validation['errors'] ?? []];\n"
            . "        }\n"
            . "        \$rows = self::readRows();\n"
            . "        \$rowId = self::recordId((string)(\$input['row_id'] ?? ''));\n"
            . "        \$row = \$rowId !== '' ? self::findRow(\$rows, \$rowId) : [];\n"
            . "        \$row['id'] = \$rowId !== '' ? \$rowId : self::newId();\n"
            . "        \$row['updated_at'] = gmdate('c');\n"
            . "        if (!isset(\$row['created_at'])) {\n"
            . "            \$row['created_at'] = gmdate('c');\n"
            . "        }\n"
            . "        foreach (self::fields() as \$field) {\n"
            . "            \$key = (string)(\$field['key'] ?? '');\n"
            . "            if (\$key === '') {\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$row[\$key] = \$validation['values'][\$key] ?? '';\n"
            . "        }\n"
            . "        \$updated = false;\n"
            . "        foreach (\$rows as \$index => \$existing) {\n"
            . "            if ((string)(\$existing['id'] ?? '') === (string)\$row['id']) {\n"
            . "                \$rows[\$index] = \$row;\n"
            . "                \$updated = true;\n"
            . "                break;\n"
            . "            }\n"
            . "        }\n"
            . "        if (!\$updated) {\n"
            . "            \$rows[] = \$row;\n"
            . "        }\n"
            . "        return self::writeRows(\$rows) ? ['ok' => true, 'message' => 'generated_row_saved', 'row_id' => (string)\$row['id']] : ['ok' => false, 'message' => 'generated_row_save_failed'];\n"
            . "    }\n\n"
            . "    /** @param array<string,mixed> \$input @return array<string,mixed> */\n"
            . "    public static function validate(array \$input): array\n"
            . "    {\n"
            . "        \$errors = [];\n"
            . "        \$values = [];\n"
            . "        foreach (self::fields() as \$field) {\n"
            . "            \$key = (string)(\$field['key'] ?? '');\n"
            . "            if (\$key === '') {\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$value = trim((string)(\$input[\$key] ?? (\$field['default'] ?? '')));\n"
            . "            if (!empty(\$field['required']) && \$value === '') {\n"
            . "                \$errors[] = 'required:' . \$key;\n"
            . "            }\n"
            . "            \$type = (string)(\$field['type'] ?? 'string');\n"
            . "            if (\$type === 'integer') {\n"
            . "                if (\$value !== '' && filter_var(\$value, FILTER_VALIDATE_INT) === false) {\n"
            . "                    \$errors[] = 'type_integer:' . \$key;\n"
            . "                }\n"
            . "                \$values[\$key] = \$value === '' ? '' : (string)(int)\$value;\n"
            . "                continue;\n"
            . "            }\n"
            . "            if (\$type === 'select') {\n"
            . "                \$options = array_map('strval', (array)(\$field['options'] ?? []));\n"
            . "                if (\$value === '' && \$options !== []) {\n"
            . "                    \$value = (string)(\$field['default'] ?? \$options[0]);\n"
            . "                }\n"
            . "                if (\$value !== '' && !in_array(\$value, \$options, true)) {\n"
            . "                    \$errors[] = 'option:' . \$key;\n"
            . "                    \$value = (string)(\$field['default'] ?? (\$options[0] ?? ''));\n"
            . "                }\n"
            . "                \$values[\$key] = \$value;\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$values[\$key] = substr(preg_replace('/\\\\s+/', ' ', strip_tags(\$value)) ?? '', 0, 240);\n"
            . "        }\n"
            . "        return ['valid' => \$errors === [], 'errors' => array_values(array_unique(\$errors)), 'values' => \$values];\n"
            . "    }\n\n"
            . "    /** @param array<string,mixed> \$row @return array<string,mixed> */\n"
            . "    public static function formatRow(array \$row): array\n"
            . "    {\n"
            . "        foreach (self::fields() as \$field) {\n"
            . "            \$key = (string)(\$field['key'] ?? '');\n"
            . "            if (\$key !== '' && !array_key_exists(\$key, \$row)) {\n"
            . "                \$row[\$key] = (string)(\$field['default'] ?? '');\n"
            . "            }\n"
            . "        }\n"
            . "        return \$row;\n"
            . "    }\n\n"
            . "    private static function dataPath(): string\n"
            . "    {\n"
            . "        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 5)), '/') . '/storage/appstudio/generated_data/" . (string)$context['app_key'] . "/" . (string)$context['module_key'] . ".json';\n"
            . "    }\n\n"
            . "    /** @return array<int,array<string,mixed>> */\n"
            . "    private static function readRows(): array\n"
            . "    {\n"
            . "        \$path = self::dataPath();\n"
            . "        if (!is_file(\$path)) {\n"
            . "            return [];\n"
            . "        }\n"
            . "        \$raw = @file_get_contents(\$path);\n"
            . "        \$decoded = \$raw !== false ? json_decode((string)\$raw, true) : null;\n"
            . "        \$rows = is_array(\$decoded['rows'] ?? null) ? \$decoded['rows'] : [];\n"
            . "        return array_values(array_filter(\$rows, 'is_array'));\n"
            . "    }\n\n"
            . "    /** @param array<int,array<string,mixed>> \$rows */\n"
            . "    private static function writeRows(array \$rows): bool\n"
            . "    {\n"
            . "        \$path = self::dataPath();\n"
            . "        \$dir = dirname(\$path);\n"
            . "        if (!is_dir(\$dir) && !mkdir(\$dir, 0775, true)) {\n"
            . "            return false;\n"
            . "        }\n"
            . "        \$payload = ['schema_version' => 'studio.generated-data.v1', 'app_key' => '" . (string)$context['app_key'] . "', 'module_key' => '" . (string)$context['module_key'] . "', 'updated_at' => gmdate('c'), 'rows' => array_values(\$rows)];\n"
            . "        \$json = json_encode(\$payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);\n"
            . "        if (\$json === false || json_decode(\$json, true) === null) {\n"
            . "            return false;\n"
            . "        }\n"
            . "        \$tmp = \$dir . '/." . (string)$context['module_key'] . ".' . bin2hex(random_bytes(4)) . '.tmp';\n"
            . "        return file_put_contents(\$tmp, \$json, LOCK_EX) !== false && rename(\$tmp, \$path);\n"
            . "    }\n\n"
            . "    /** @param array<int,array<string,mixed>> \$rows @return array<string,mixed> */\n"
            . "    private static function findRow(array \$rows, string \$rowId): array\n"
            . "    {\n"
            . "        foreach (\$rows as \$row) {\n"
            . "            if ((string)(\$row['id'] ?? '') === \$rowId) {\n"
            . "                return \$row;\n"
            . "            }\n"
            . "        }\n"
            . "        return [];\n"
            . "    }\n\n"
            . "    private static function recordId(string \$value): string\n"
            . "    {\n"
            . "        return preg_match('/^[a-f0-9\\\\-]{16,64}$/i', \$value) ? \$value : '';\n"
            . "    }\n\n"
            . "    private static function newId(): string\n"
            . "    {\n"
            . "        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));\n"
            . "    }\n\n"
            . "    private static function fieldKey(string \$value): string\n"
            . "    {\n"
            . "        \$value = strtolower(trim(str_replace('-', '_', \$value)));\n"
            . "        \$value = preg_replace('/[^a-z0-9_]+/', '_', \$value) ?? '';\n"
            . "        return trim(\$value, '_');\n"
            . "    }\n\n"
            . "    private static function fieldByKey(string \$key): ?array\n"
            . "    {\n"
            . "        foreach (self::fields() as \$field) {\n"
            . "            if ((string)(\$field['key'] ?? '') === \$key) {\n"
            . "                return \$field;\n"
            . "            }\n"
            . "        }\n"
            . "        return null;\n"
            . "    }\n"
            . "}\n";
    }

    public static function generatedViewFile(array $context): string
    {
        return "<?php\n"
            . "declare(strict_types=1);\n"
            . "\$module = is_array(\$generatedModule ?? null) ? \$generatedModule : [];\n"
            . "\$fields = is_array(\$generatedFields ?? null) ? \$generatedFields : [];\n"
            . "\$rows = is_array(\$generatedRows ?? null) ? \$generatedRows : [];\n"
            . "\$editRow = is_array(\$generatedEditRow ?? null) ? \$generatedEditRow : [];\n"
            . "\$search = (string)(\$generatedSearch ?? '');\n"
            . "\$filters = is_array(\$generatedFilters ?? null) ? \$generatedFilters : [];\n"
            . "\$sort = is_array(\$generatedSort ?? null) ? \$generatedSort : [];\n"
            . "\$flash = is_array(\$generatedFlash ?? null) ? \$generatedFlash : [];\n"
            . "\$routePath = (string)(\$module['route_path'] ?? " . var_export((string)$context['route_path'], true) . ");\n"
            . "\$locale = strtolower((string)(\$_SESSION['locale'] ?? 'en'));\n"
            . "\$labels = [\n"
            . "    'en' => ['search' => 'Search', 'search_placeholder' => 'Search parts', 'all' => 'All', 'new_record' => 'New record', 'edit_record' => 'Edit record', 'save' => 'Save', 'reset' => 'Reset', 'actions' => 'Actions', 'edit' => 'Edit', 'no_rows' => 'No records yet.', 'saved' => 'Saved.', 'failed' => 'Save failed.', 'metadata' => 'Module metadata', 'app' => 'App', 'module' => 'Module', 'route' => 'Route'],\n"
            . "    'ja' => ['search' => '検索', 'search_placeholder' => '部品を検索', 'all' => 'すべて', 'new_record' => '新規レコード', 'edit_record' => 'レコード編集', 'save' => '保存', 'reset' => 'リセット', 'actions' => '操作', 'edit' => '編集', 'no_rows' => 'レコードはまだありません。', 'saved' => '保存しました。', 'failed' => '保存に失敗しました。', 'metadata' => 'モジュール情報', 'app' => 'アプリ', 'module' => 'モジュール', 'route' => 'ルート'],\n"
            . "    'ne' => ['search' => 'खोज', 'search_placeholder' => 'Parts खोज्नुहोस्', 'all' => 'सबै', 'new_record' => 'नयाँ रेकर्ड', 'edit_record' => 'रेकर्ड सम्पादन', 'save' => 'सेभ', 'reset' => 'रिसेट', 'actions' => 'कार्यहरू', 'edit' => 'सम्पादन', 'no_rows' => 'अहिलेसम्म रेकर्ड छैन।', 'saved' => 'सेभ भयो।', 'failed' => 'सेभ असफल भयो।', 'metadata' => 'Module metadata', 'app' => 'App', 'module' => 'Module', 'route' => 'Route'],\n"
            . "];\n"
            . "\$tr = \$labels[\$locale] ?? \$labels['en'];\n"
            . "?>\n"
            . "<section class=\"card\">\n"
            . "  <h1><?= e((string)(\$pageTitle ?? " . var_export((string)$context['display_name'], true) . ")) ?></h1>\n"
            . "  <p class=\"muted\"><?= e(" . var_export((string)$context['app_display_name'], true) . ") ?> / <?= e((string)(\$module['display_name'] ?? " . var_export((string)$context['display_name'], true) . ")) ?></p>\n"
            . "  <?php if (\$flash !== []): ?><div class=\"notice <?= e((string)(\$flash['status'] ?? '')) ?>\"><?= e((string)(\$tr[(string)(\$flash['status'] ?? '')] ?? \$flash['message'] ?? '')) ?></div><?php endif; ?>\n"
            . "  <?php if (\$fields !== []): ?>\n"
            . "    <form method=\"get\" action=\"<?= e(\$routePath) ?>\" class=\"toolbar\">\n"
            . "      <label><?= e((string)\$tr['search']) ?><input class=\"input\" type=\"search\" name=\"q\" value=\"<?= e(\$search) ?>\" placeholder=\"<?= e((string)\$tr['search_placeholder']) ?>\"></label>\n"
            . "      <?php foreach (\$fields as \$field): if ((string)(\$field['type'] ?? '') !== 'select') { continue; } \$key = (string)(\$field['key'] ?? ''); \$filterKey = 'filter_' . \$key; ?><label><?= e((string)(\$field['label'] ?? \$key)) ?><select name=\"<?= e(\$filterKey) ?>\"><option value=\"\"><?= e((string)\$tr['all']) ?></option><?php foreach ((array)(\$field['options'] ?? []) as \$option): ?><option value=\"<?= e((string)\$option) ?>\" <?= (string)(\$filters[\$key] ?? '') === (string)\$option ? 'selected' : '' ?>><?= e((string)\$option) ?></option><?php endforeach; ?></select></label><?php endforeach; ?>\n"
            . "      <button class=\"btn\" type=\"submit\"><?= e((string)\$tr['search']) ?></button>\n"
            . "      <a class=\"button secondary\" href=\"<?= e(\$routePath) ?>\"><?= e((string)\$tr['reset']) ?></a>\n"
            . "    </form>\n"
            . "    <div class=\"table-wrap\">\n"
            . "      <table class=\"table\">\n"
            . "        <thead><tr><?php foreach (\$fields as \$field): \$key = (string)(\$field['key'] ?? ''); \$nextDir = ((string)(\$sort['field'] ?? '') === \$key && (string)(\$sort['dir'] ?? 'asc') === 'asc') ? 'desc' : 'asc'; \$sortUrl = \$routePath . '?' . http_build_query(array_merge(\$_GET, ['sort' => \$key, 'dir' => \$nextDir])); ?><th><a href=\"<?= e(\$sortUrl) ?>\"><?= e((string)(\$field['label'] ?? \$key)) ?></a></th><?php endforeach; ?><th><?= e((string)\$tr['actions']) ?></th></tr></thead>\n"
            . "        <tbody>\n"
            . "          <?php if (\$rows === []): ?><tr><td colspan=\"<?= count(\$fields) + 1 ?>\"><?= e((string)\$tr['no_rows']) ?></td></tr><?php endif; ?>\n"
            . "          <?php foreach (\$rows as \$row): ?><tr><?php foreach (\$fields as \$field): \$key = (string)(\$field['key'] ?? ''); ?><td><?= e((string)(\$row[\$key] ?? '')) ?></td><?php endforeach; ?><td><a href=\"<?= e(\$routePath . '?edit=' . rawurlencode((string)(\$row['id'] ?? ''))) ?>\"><?= e((string)\$tr['edit']) ?></a></td></tr><?php endforeach; ?>\n"
            . "        </tbody>\n"
            . "      </table>\n"
            . "    </div>\n"
            . "    <form method=\"post\" action=\"<?= e(\$routePath) ?>\" class=\"form-panel\">\n"
            . "      <h2><?= e(\$editRow !== [] ? (string)\$tr['edit_record'] : (string)\$tr['new_record']) ?></h2>\n"
            . "      <input class=\"input\" type=\"hidden\" name=\"csrf\" value=\"<?= e((string)(\$csrf ?? '')) ?>\">\n"
            . "      <input class=\"input\" type=\"hidden\" name=\"row_id\" value=\"<?= e((string)(\$editRow['id'] ?? '')) ?>\">\n"
            . "      <?php foreach (\$fields as \$field): \$key = (string)(\$field['key'] ?? ''); \$type = (string)(\$field['type'] ?? 'string'); ?>\n"
            . "        <label><?= e((string)(\$field['label'] ?? \$key)) ?>\n"
            . "          <?php if (\$type === 'select'): ?><select name=\"<?= e(\$key) ?>\"><?php foreach ((array)(\$field['options'] ?? []) as \$option): ?><option value=\"<?= e((string)\$option) ?>\" <?= (string)(\$editRow[\$key] ?? '') === (string)\$option ? 'selected' : '' ?>><?= e((string)\$option) ?></option><?php endforeach; ?></select>\n"
            . "          <?php else: ?><input class=\"input\" type=\"<?= \$type === 'integer' ? 'number' : 'text' ?>\" name=\"<?= e(\$key) ?>\" value=\"<?= e((string)(\$editRow[\$key] ?? '')) ?>\"><?php endif; ?>\n"
            . "        </label>\n"
            . "      <?php endforeach; ?>\n"
            . "      <button class=\"btn\" type=\"submit\"><?= e((string)\$tr['save']) ?></button>\n"
            . "    </form>\n"
            . "  <?php else: ?>\n"
            . "    <h2><?= e((string)\$tr['metadata']) ?></h2>\n"
            . "    <div class=\"table-wrap\"><table class=\"table\"><tbody><tr><td><?= e((string)\$tr['app']) ?></td><td><?= e((string)(\$module['app_key'] ?? " . var_export((string)$context['app_key'], true) . ")) ?></td></tr><tr><td><?= e((string)\$tr['module']) ?></td><td><?= e((string)(\$module['module_key'] ?? " . var_export((string)$context['module_key'], true) . ")) ?></td></tr><tr><td><?= e((string)\$tr['route']) ?></td><td><code><?= e(\$routePath) ?></code></td></tr></tbody></table></div>\n"
            . "  <?php endif; ?>\n"
            . "</section>\n";
    }

    public static function generatedLocaleFile(array $context, string $locale): string
    {
        $appKey = (string)$context['app_key'];
        $moduleKey = (string)$context['module_key'];
        $displayName = (string)($context['display_name'] ?? StudioMetadataService::displayName($moduleKey));
        $appDisplayName = (string)($context['app_display_name'] ?? StudioMetadataService::displayName($appKey));

        // Default English placeholders
        $titleMap = [
            'en' => $displayName,
            'ja' => $displayName,
            'ne' => $displayName,
        ];
        $displayNameMap = [
            'en' => $appDisplayName . ' ' . $displayName,
            'ja' => $appDisplayName . ' ' . $displayName,
            'ne' => $appDisplayName . ' ' . $displayName,
        ];

        $localizedTitle = $titleMap[$locale] ?? $titleMap['en'];
        $localizedDisplayName = $displayNameMap[$locale] ?? $displayNameMap['en'];

        // Generate locale entries following the new convention: app.{app}.{module}.{view}.{type}.title/display_name
        $entries = [
            'app.' . $appKey . '.' . $moduleKey . '.index.table.title' => $localizedTitle,
            'app.' . $appKey . '.' . $moduleKey . '.index.table.display_name' => $localizedDisplayName,
            'app.' . $appKey . '.' . $moduleKey . '.title' => $localizedTitle,
            'app.' . $appKey . '.' . $moduleKey . '.display_name' => $localizedDisplayName,
        ];

        $php = "<?php\nreturn [\n";
        foreach ($entries as $key => $value) {
            $php .= "    " . var_export($key, true) . " => " . var_export($value, true) . ",\n";
        }
        $php .= "];\n";

        return $php;
    }
}
