<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio generated-module compilation planning
 * (extracted Pass 265 from GuiStudioService; behavior verbatim).
 * Effect: planning-only — derives the generated apply context
 * (keys, templates, route safety, field normalization), builds the
 * deterministic artifact set and compile identity, and checks live
 * parent manifests. No file writes; governed application, snapshot
 * persistence and rollback stay in their owning services.
 * GuiStudioService keeps delegating facades. Compile constants are
 * mirrored here (same pattern as ARTIFACT_TYPES in the approval
 * planning service) and must stay in sync with the facade copies.
 */
final class GuiStudioGeneratedApplyPlanService
{
    private const FIRST_APPLY_GENERATOR_ID = 'erp_app_studio.first_apply.v1';

    private const TEMPLATE_VERSION = StudioMetadataService::TEMPLATE_VERSION;

    private const GENERATED_ROOT = 'apps/Generated';

    private const FIRST_APPLY_TEMPLATES = [
        'business_app',
        'system_app',
        'crud_module',
        'dashboard_module',
        'queue_workflow_module',
        'table_view',
        'form_view',
        'detail_view',
        'navigation_entry',
    ];

    public static function riskScore(string $riskLevel): int
    {
        return StudioMetadataService::riskScore($riskLevel);
    }

    public static function artifactId(string $type, string $appKey, string $moduleKey, string $targetPath): string
    {
        return StudioMetadataService::artifactId($type, $appKey, $moduleKey, $targetPath);
    }

    public static function inferAppTemplate(array $decoded): string
    {
        return StudioMetadataService::inferAppTemplate($decoded);
    }

    public static function inferModuleTemplate(array $decoded): string
    {
        return StudioMetadataService::inferModuleTemplate($decoded);
    }

    public static function inferViewTemplate(array $decoded): string
    {
        return StudioMetadataService::inferViewTemplate($decoded);
    }

    public static function buildGeneratedApplyPlan(array $decoded): array
    {
        $context = self::generatedApplyContext($decoded);
        $parentCompileId = self::findGeneratedParentCompileId($context);
        if ($context['errors'] !== []) {
            return [
                'schema_version' => 'studio.generated-apply-plan.v1',
                'generated_by' => self::FIRST_APPLY_GENERATOR_ID,
                'compile_meta' => [
                    'compile_id' => 'compile:generated:first-apply:invalid',
                    'parent_compile_id' => $parentCompileId,
                    'bundle_hash' => 'generated:first-apply:invalid',
                    'schema_version' => 'v1',
                ],
                'compile_snapshot' => [
                    'compile_id' => 'compile:generated:first-apply:invalid',
                    'bundle_hash' => 'generated:first-apply:invalid',
                ],
                'artifacts' => [],
                'generated_context' => $context,
            ];
        }

        $appKey = (string)$context['app_key'];
        $moduleKey = (string)$context['module_key'];
        $basePath = (string)$context['relative_path'];
        $routePath = (string)$context['route_path'];
        $templates = (array)$context['templates'];
        $artifacts = [
            self::generatedApplyArtifact('app', $appKey, $moduleKey, $basePath . '/manifest.json', (string)$templates['app'], 'medium', 'Generated app/module manifest for controlled Studio output.'),
            self::generatedApplyArtifact('module', $appKey, $moduleKey, $basePath . '/module.json', (string)$templates['module'], 'medium', 'Generated module contract for controlled Studio output.'),
            self::generatedApplyArtifact('route', $appKey, $moduleKey, $basePath . '/routes.php', (string)$templates['app'], 'high', 'Generated route registration contract for ' . $routePath . '.'),
            self::generatedApplyArtifact('controller', $appKey, $moduleKey, $basePath . '/Controllers/' . (string)$context['controller_class'] . '.php', (string)$templates['module'], 'high', 'Generated safe controller placeholder for the module route.'),
            self::generatedApplyArtifact('service', $appKey, $moduleKey, $basePath . '/Providers/' . (string)$context['provider_class'] . '.php', (string)$templates['module'], 'high', 'Generated provider for validation and JSON-backed data access.'),
            self::generatedApplyArtifact('view', $appKey, $moduleKey, $basePath . '/Views/' . (string)$context['view_file'], (string)$templates['view'], 'medium', 'Generated read-only placeholder view for first apply.'),
            self::generatedApplyArtifact('navigation', $appKey, $moduleKey, $basePath . '/navigation.php', 'navigation_entry', 'low', 'Generated navigation contract for the admin sidebar.'),
        ];

        $hashArtifacts = array_map(static fn (array $artifact): array => [
            'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
            'artifact_type' => (string)($artifact['artifact_type'] ?? ''),
            'owning_app' => (string)($artifact['owning_app'] ?? ''),
            'owning_module' => (string)($artifact['owning_module'] ?? ''),
            'target_path' => (string)($artifact['target_path'] ?? ''),
            'source_template' => (string)($artifact['source_template'] ?? ''),
            'template_version' => (string)($artifact['template_version'] ?? ''),
            'change_type' => (string)($artifact['change_type'] ?? ''),
            'risk_level' => (string)($artifact['risk_level'] ?? ''),
        ], $artifacts);
        $hashSeed = json_encode([$context, $hashArtifacts], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        $bundleHash = 'generated:first-apply:' . hash('sha256', $hashSeed);
        $compileId = 'compile:generated:' . substr(hash('sha256', $bundleHash), 0, 16);

        return [
            'schema_version' => 'studio.generated-apply-plan.v1',
            'generated_by' => self::FIRST_APPLY_GENERATOR_ID,
            'studio_project_id' => 'studio_project:generated:' . $appKey,
            'studio_draft_id' => 'studio_draft:generated:' . $appKey . ':' . $moduleKey,
            'compile_meta' => [
                'compile_id' => $compileId,
                'parent_compile_id' => $parentCompileId,
                'bundle_hash' => $bundleHash,
                'schema_version' => 'v1',
            ],
            'compile_snapshot' => [
                'compile_id' => $compileId,
                'bundle_hash' => $bundleHash,
                'artifact_count' => count($artifacts),
                'schema_version' => 'studio.generated-apply-plan.v1',
            ],
            'artifacts' => $artifacts,
            'generated_context' => $context,
        ];
    }

    public static function generatedApplyContext(array $decoded): array
    {
        $appRaw = (string)($decoded['app_manifest']['app']['app_key'] ?? '');
        $moduleRaw = (string)($decoded['module_manifest']['module']['module_key'] ?? '');
        $appKey = StudioMetadataService::generatedKey($appRaw);
        $moduleKey = StudioMetadataService::generatedKey($moduleRaw);
        $viewKey = StudioMetadataService::generatedKey((string)($decoded['view_definition']['view']['view_key'] ?? 'index'));
        $appTemplate = self::inferAppTemplate($decoded);
        $moduleTemplate = self::inferModuleTemplate($decoded);
        $viewTemplate = self::inferViewTemplate($decoded);
        $routePath = trim((string)($decoded['view_definition']['view']['route_path'] ?? ''));
        if ($routePath === '') {
            $routePath = '/apps/generated/' . $appKey . '/' . $moduleKey;
        }
        $displayName = trim((string)($decoded['module_manifest']['module']['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = StudioMetadataService::displayName($moduleKey);
        }
        $appDisplayName = trim((string)($decoded['app_manifest']['app']['display_name'] ?? ''));
        if ($appDisplayName === '') {
            $appDisplayName = StudioMetadataService::displayName($appKey);
        }
        $navigation = is_array($decoded['navigation_definition']['navigation'] ?? null) ? $decoded['navigation_definition']['navigation'] : [];
        $navLabel = trim((string)($navigation['label'] ?? ''));
        if ($navLabel === '') {
            $navLabel = $displayName;
        }
        $navSection = trim((string)($navigation['section'] ?? ''));
        if ($navSection === '') {
            $navSection = $appDisplayName;
        }
        $fields = self::extractGeneratedFields($decoded);

        $errors = [];
        if ($appKey === '' || $appKey !== strtolower(str_replace('-', '_', trim($appRaw)))) {
            $errors[] = 'invalid_generated_app_key';
        }
        if ($appKey === 'tmp') {
            $errors[] = 'reserved_generated_app_key';
        }
        if ($moduleKey === '' || $moduleKey !== strtolower(str_replace('-', '_', trim($moduleRaw)))) {
            $errors[] = 'invalid_generated_module_key';
        }
        foreach ([$appTemplate, $moduleTemplate, $viewTemplate, 'navigation_entry'] as $template) {
            if (!in_array($template, self::FIRST_APPLY_TEMPLATES, true)) {
                $errors[] = 'unsupported_template';
            }
        }
        if (!self::isSafeGeneratedRoutePath($routePath)) {
            $errors[] = 'unsafe_generated_route_path';
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'app_key' => $appKey,
            'module_key' => $moduleKey,
            'view_key' => $viewKey !== '' ? $viewKey : 'index',
            'view_file' => ($viewKey !== '' ? $viewKey : 'index') . '.php',
            'route_path' => $routePath,
            'relative_path' => self::GENERATED_ROOT . '/' . $appKey . '/' . $moduleKey,
            'controller_class' => 'Generated' . StudioMetadataService::studlyPathSegment($appKey) . StudioMetadataService::studlyPathSegment($moduleKey) . 'Controller',
            'provider_namespace' => 'Generated\\' . StudioMetadataService::studlyPathSegment($appKey) . '\\Providers',
            'provider_class' => StudioMetadataService::studlyPathSegment($moduleKey) . 'Provider',
            'display_name' => self::safeDisplayText($displayName),
            'app_display_name' => self::safeDisplayText($appDisplayName),
            'description' => self::safeDisplayText((string)($decoded['view_definition']['view']['description_key'] ?? $decoded['module_manifest']['module']['description'] ?? '')),
            'fields' => $fields,
            'navigation' => [
                'label' => self::safeDisplayText($navLabel),
                'section' => self::safeDisplayText($navSection),
                'key' => StudioMetadataService::generatedKey((string)($navigation['key'] ?? $appKey . '_' . $moduleKey)),
                'order' => (int)($navigation['order'] ?? 50),
                'priority' => (int)($navigation['priority'] ?? 80),
            ],
            'templates' => [
                'app' => $appTemplate,
                'module' => $moduleTemplate,
                'view' => $viewTemplate,
            ],
        ];
    }

    public static function extractGeneratedFields(array $decoded): array
    {
        $sources = [
            $decoded['module_manifest']['fields'] ?? null,
            $decoded['view_definition']['fields'] ?? null,
            $decoded['view_definition']['view']['fields'] ?? null,
        ];
        foreach ($sources as $source) {
            if (is_array($source) && $source !== []) {
                return self::normalizeGeneratedFields($source);
            }
        }
        return [];
    }

    public static function normalizeGeneratedFields(array $fields): array
    {
        $normalized = [];
        foreach ($fields as $key => $field) {
            if (is_string($field)) {
                $field = ['key' => $field];
            }
            if (!is_array($field)) {
                continue;
            }

            $fieldKey = StudioMetadataService::generatedKey((string)($field['key'] ?? $field['name'] ?? (is_string($key) ? $key : '')));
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
                $safeOption = StudioMetadataService::generatedKey((string)$option);
                if ($safeOption !== '') {
                    $options[] = $safeOption;
                }
            }
            if ($type === 'select' && $options === []) {
                $options = ['active', 'inactive'];
            }
            $label = self::safeDisplayText((string)($field['label'] ?? StudioMetadataService::displayName($fieldKey)));
            $normalized[$fieldKey] = [
                'key' => $fieldKey,
                'label' => $label !== '' ? $label : StudioMetadataService::displayName($fieldKey),
                'type' => $type,
                'required' => !empty($field['required']),
                'default' => self::safeGeneratedCellValue((string)($field['default'] ?? ($type === 'select' ? ($options[0] ?? '') : ''))),
                'options' => array_values(array_unique($options)),
            ];
        }
        return array_values($normalized);
    }

    public static function generatedApplyArtifact(string $type, string $appKey, string $moduleKey, string $targetPath, string $template, string $riskLevel, string $summary): array
    {
        $artifactId = self::artifactId($type, $appKey, $moduleKey, $targetPath);
        $hash = 'generated:first-apply:' . substr(sha1($artifactId . ':' . $targetPath . ':' . $template), 0, 16);

        return [
            'artifact_id' => $artifactId,
            'artifact_type' => $type,
            'owning_app' => $appKey,
            'owning_module' => $moduleKey,
            'target_path' => $targetPath,
            'source_template' => $template,
            'template_version' => self::TEMPLATE_VERSION,
            'change_type' => 'create',
            'risk_level' => strtoupper($riskLevel),
            'risk_meta' => [
                'risk_level' => strtoupper($riskLevel),
                'risk_score' => self::riskScore($riskLevel),
                'dominant_reason' => 'first_apply_generated_artifact',
                'reasons' => [[
                    'risk_level' => strtoupper($riskLevel),
                    'risk_score' => self::riskScore($riskLevel),
                    'reason' => 'first_apply_generated_artifact',
                ]],
            ],
            'dependencies' => [],
            'generated_by' => self::FIRST_APPLY_GENERATOR_ID,
            'studio_project_id' => 'studio_project:generated:' . $appKey,
            'studio_draft_id' => 'studio_draft:generated:' . $appKey . ':' . $moduleKey,
            'ownership_scope' => 'managed',
            'upgrade_safe' => true,
            'customization_zone' => $type === 'view' ? 'user_editable' : 'generated',
            'content_hash' => $hash,
            'before_hash' => 'placeholder:before:empty',
            'after_hash' => $hash,
            'target_exists' => is_file(rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . $targetPath),
            'drift_status' => 'clean',
            'diff_status' => 'pending',
            'diff_summary' => $summary,
            'human_diff_summary' => $summary,
            'machine_diff_summary' => ['artifact_id' => $artifactId, 'change_type' => 'create', 'risk_level' => strtoupper($riskLevel)],
            'human_summary' => $summary,
            'machine_summary' => ['safe_target_path' => true, 'first_apply' => true],
        ];
    }

    public static function isSafeGeneratedLivePath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }
        return (bool)preg_match('#^apps/Generated/[a-z0-9_]+/[a-z0-9_]+$#', $path);
    }

    public static function isSafeGeneratedRoutePath(string $routePath): bool
    {
        if ($routePath === '' || str_contains($routePath, '..') || str_contains($routePath, '\\')) {
            return false;
        }
        return (bool)preg_match('#^/apps/[a-z0-9][a-z0-9_\\-]*(/[a-z0-9][a-z0-9_\\-]*){1,3}$#', $routePath);
    }

    public static function safeDisplayText(string $value): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\\s+/', ' ', $value) ?? '';
        return substr($value, 0, 120);
    }

    public static function safeGeneratedCellValue(string $value): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\\s+/', ' ', $value) ?? '';
        return substr($value, 0, 240);
    }

    public static function absolutePath(string $relativePath): string
    {
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . ltrim($relativePath, '/');
    }

    public static function findGeneratedParentCompileId(array $context): ?string
    {
        $relativePath = (string)($context['relative_path'] ?? '');
        if (!self::isSafeGeneratedLivePath($relativePath)) {
            return null;
        }
        $manifestFile = self::absolutePath($relativePath . '/manifest.json');
        if (!is_file($manifestFile)) {
            return null;
        }
        $raw = @file_get_contents($manifestFile);
        $manifest = $raw !== false ? json_decode((string)$raw, true) : null;
        if (!is_array($manifest)) {
            return null;
        }
        $compileId = trim((string)($manifest['compile_id'] ?? ''));
        return $compileId !== '' ? $compileId : null;
    }
}
