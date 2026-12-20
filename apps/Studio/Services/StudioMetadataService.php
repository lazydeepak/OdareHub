<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio project/template/draft metadata: template file loading, project model, template library and draft lifecycle.
 * Layer: Apps\Studio\Services
 * Dependencies: APP_ROOT (Core helpers), filesystem template directory.
 * Key Side Effects: Reads template JSON files; returns empty fallbacks for missing or malformed content.
 */
final class StudioMetadataService
{
    public const TEMPLATE_DIR = '/apps/Studio/Templates/';

    /** @return array<string,string> */
    public static function loadTemplates(): array
    {
        return [
            'app_manifest' => self::loadStudioTemplateFile('app_manifest.placeholder.json'),
            'module_manifest' => self::loadStudioTemplateFile('module_manifest.placeholder.json'),
            'view_definition' => self::loadStudioTemplateFile('view_manifest.placeholder.json'),
            'navigation_definition' => self::loadStudioTemplateFile('navigation_manifest.placeholder.json'),
            'studio_project' => self::loadStudioTemplateFile('studio_project.placeholder.json'),
            'artifact_manifest' => self::loadStudioTemplateFile('artifact_manifest.placeholder.json'),
        ];
    }

    /** @return array<string,mixed> */
    public static function studioProjectModel(): array
    {
        $project = self::decodeTemplateObject(self::loadStudioTemplateFile('studio_project.placeholder.json'));

        return [
            'project' => $project,
            'status' => 'draft',
            'storage' => 'session_only',
            'writes_enabled' => false,
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function templateLibrary(): array
    {
        $registry = self::decodeTemplateObject(self::loadStudioTemplateFile('template_registry.json'));
        $templates = is_array($registry['templates'] ?? null) ? $registry['templates'] : [];

        return array_values(array_filter($templates, 'is_array'));
    }

    /** @return array<int,array{key:string,label:string,status:string,implemented:bool}> */
    public static function draftLifecycle(): array
    {
        return [
            ['key' => 'draft',        'label' => 'Draft',        'status' => 'active',       'implemented' => true],
            ['key' => 'validate',     'label' => 'Validate',     'status' => 'active',        'implemented' => true],
            ['key' => 'preflight',    'label' => 'Preflight',    'status' => 'active',        'implemented' => true],
            ['key' => 'compile_plan', 'label' => 'Compile Plan', 'status' => 'active',        'implemented' => true],
            ['key' => 'diff_preview', 'label' => 'Diff Preview', 'status' => 'active',        'implemented' => true],
            ['key' => 'approval',     'label' => 'Approval',     'status' => 'active',        'implemented' => true],
            ['key' => 'snapshot',     'label' => 'Snapshot',     'status' => 'active',        'implemented' => true],
            ['key' => 'publish',      'label' => 'Publish',      'status' => 'locked_future', 'implemented' => false],
            ['key' => 'verify',       'label' => 'Verify',       'status' => 'future',        'implemented' => false],
        ];
    }

    /**
     * Read one template file from an explicit root. Characterization seam:
     * production always uses APP_ROOT and TEMPLATE_DIR.
     */
    public static function readTemplateFile(string $root, string $templateDir, string $filename): string
    {
        $path = rtrim($root, '/') . $templateDir . $filename;
        if (!is_file($path)) {
            return '';
        }
        return (string)file_get_contents($path);
    }

    /**
     * Decode a template JSON object with the existing empty-array fallback.
     *
     * @return array<string,mixed>
     */
    public static function decodeTemplateObject(string $raw): array
    {
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function studioProjectId(array $decoded, string $appKey, string $moduleKey): string
    {
        $draftId = trim((string)($decoded['app_manifest']['audit']['draft_id'] ?? ''));
        if ($draftId !== '') {
            return $draftId;
        }

        return 'studio_project:' . substr(sha1(($appKey !== '' ? $appKey : 'draft_app') . ':' . ($moduleKey !== '' ? $moduleKey : 'draft_module')), 0, 12);
    }

    /** @param array<string,array<string,mixed>> $decoded */
    public static function studioDraftId(array $decoded, string $studioProjectId): string
    {
        $draftId = trim((string)($decoded['app_manifest']['audit']['draft_id'] ?? ''));
        if ($draftId !== '') {
            return $draftId;
        }

        return 'studio_draft:' . substr(sha1($studioProjectId . ':draft'), 0, 12);
    }

    /** @param array<string,array<string,mixed>> $decoded */
    public static function inferAppTemplate(array $decoded): string
    {
        $taxonomy = strtolower(trim((string)($decoded['app_manifest']['app']['app_taxonomy'] ?? '')));
        return $taxonomy === 'system_app' ? 'system_app' : 'business_app';
    }

    /** @param array<string,array<string,mixed>> $decoded */
    public static function inferModuleTemplate(array $decoded): string
    {
        $type = strtolower(trim((string)($decoded['module_manifest']['module']['module_type'] ?? '')));
        return match ($type) {
            'dashboard' => 'dashboard_module',
            'queue', 'workflow', 'queue_workflow' => 'queue_workflow_module',
            default => 'crud_module',
        };
    }

    /** @param array<string,array<string,mixed>> $decoded */
    public static function inferViewTemplate(array $decoded): string
    {
        $kind = strtolower(trim((string)($decoded['view_definition']['view']['view_kind'] ?? $decoded['view_definition']['layout']['kind'] ?? '')));
        return match ($kind) {
            'form' => 'form_view',
            'detail' => 'detail_view',
            default => 'table_view',
        };
    }

    public const GENERATOR_ID = 'erp_app_studio.compile_plan.v1';
    public const TEMPLATE_VERSION = 'studio.template.v1';

    public const ARTIFACT_TYPES = [
        'app',
        'module',
        'route',
        'controller',
        'service',
        'view',
        'navigation',
        'permission',
        'translation',
        'dashboard_surface',
        'workflow_surface',
        'migration_file',
        'package_manifest',
    ];

    public static function studlyPathSegment(string $value): string
    {
        $normalized = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';
        $parts = preg_split('/\s+/', trim($normalized)) ?: [];
        $studly = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $studly .= ucfirst(strtolower($part));
        }

        return $studly !== '' ? $studly : 'DraftApp';
    }

    public static function artifactId(string $type, string $appKey, string $moduleKey, string $targetPath): string
    {
        $base = implode(':', array_filter([
            'artifact',
            $type,
            $appKey !== '' ? $appKey : 'draft_app',
            $moduleKey !== '' ? $moduleKey : null,
        ], static fn($value): bool => $value !== null && $value !== ''));

        if ($targetPath === '') {
            return $base;
        }

        return $base . ':' . substr(sha1($targetPath), 0, 10);
    }

    public static function customizationZone(string $type, bool $safeTarget, bool $supported): string
    {
        if (!$safeTarget || !$supported) {
            return 'none';
        }

        return match ($type) {
            'migration_file', 'package_manifest', 'permission' => 'protected',
            'view', 'translation' => 'user_editable',
            default => 'generated',
        };
    }

    /** @return array{origin:string,control:string,state:string} */
    public static function interpretDrift(string $driftStatus): array
    {
        return match ($driftStatus) {
            'clean' => ['origin' => 'studio', 'control' => 'managed', 'state' => 'clean'],
            'modified' => ['origin' => 'runtime', 'control' => 'managed', 'state' => 'diverged'],
            'external' => ['origin' => 'runtime', 'control' => 'unmanaged', 'state' => 'diverged'],
            'unmanaged' => ['origin' => 'unknown', 'control' => 'unmanaged', 'state' => 'unknown'],
            'conflict' => ['origin' => 'mixed', 'control' => 'managed', 'state' => 'conflict'],
            default => ['origin' => 'unknown', 'control' => 'unmanaged', 'state' => 'unknown'],
        };
    }

    public static function targetOwnedByScope(string $targetPath, string $appKey, string $moduleKey): bool
    {
        $appSegment = self::studlyPathSegment($appKey !== '' ? $appKey : 'DraftApp');
        if (str_starts_with($targetPath, 'packages/dry-run/')) {
            return true;
        }
        if (!str_starts_with($targetPath, 'apps/' . $appSegment . '/')) {
            return false;
        }
        if ($moduleKey === '' || !str_contains($targetPath, '/modules/')) {
            return true;
        }

        return str_contains($targetPath, '/modules/' . $moduleKey . '/');
    }

    private static function loadStudioTemplateFile(string $filename): string
    {
        return self::readTemplateFile((string)APP_ROOT, self::TEMPLATE_DIR, $filename);
    }

public static function riskScore(string $riskLevel): int
    {
        return match (strtolower($riskLevel)) {
            'blocked' => 100,
            'high' => 70,
            'medium' => 40,
            default => 10,
        };
    }

public static function displayName(string $key): string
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

public static function generatedKey(string $value): string
    {
        $key = strtolower(trim($value));
        $key = str_replace('-', '_', $key);
        $key = preg_replace('/[^a-z0-9_]+/', '_', $key) ?? '';
        $key = trim($key, '_');
        return $key;
    }
}
