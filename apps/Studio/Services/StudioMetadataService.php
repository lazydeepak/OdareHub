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

    private static function loadStudioTemplateFile(string $filename): string
    {
        return self::readTemplateFile((string)APP_ROOT, self::TEMPLATE_DIR, $filename);
    }
}
