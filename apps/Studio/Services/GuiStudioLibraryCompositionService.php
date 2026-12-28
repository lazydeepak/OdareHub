<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio library/manager composition helpers
 * (extracted Pass 276 from GuiStudioService; behavior verbatim).
 * Read-only: artifact-type/kind resolution for library nodes,
 * loadable-kind gating, manager app merging (core apps with
 * studio registry apps, core entries win dedupe) and admin
 * sidebar studio entries (generated modules + enabled studio
 * apps). GuiStudioService keeps delegating facades. Kind/type
 * constants are mirrored here and must stay in sync with facade
 * copies.
 */
final class GuiStudioLibraryCompositionService
{
    private const ARTIFACT_TYPES = StudioMetadataService::ARTIFACT_TYPES;

    public const LOADABLE_KINDS = ['app', 'module', 'view', 'dashboard'];

    public static function artifactTypes(): array
    {
        return self::ARTIFACT_TYPES;
    }

    public static function resolveArtifactKindFromNode(array $node): string
    {
        $typeRaw = strtolower(trim((string)($node['type'] ?? '')));
        $idRaw   = strtolower(trim((string)($node['id'] ?? '')));

        if ($typeRaw === 'dashboard' || str_starts_with($idRaw, 'dashboard:')) {
            return 'dashboard';
        }
        if (str_starts_with($idRaw, 'nav:') || str_contains($typeRaw, 'nav')) {
            return 'nav';
        }
        if (str_starts_with($idRaw, 'route:') || str_starts_with($idRaw, 'route_file:') || str_contains($typeRaw, 'route')) {
            return 'route';
        }
        if (str_starts_with($idRaw, 'module:') || str_contains($typeRaw, 'module')) {
            return 'module';
        }
        if (str_starts_with($idRaw, 'app:') || $typeRaw === 'app') {
            return 'app';
        }
        return 'view';
    }

    public static function resolveLibraryKind(string $artifactKind, string $nodeId = ''): string
    {
        if ($artifactKind === 'route' || $artifactKind === 'nav' || str_contains($nodeId, '/apps/')) {
            return 'routes';
        }
        if ($artifactKind === 'module') {
            return 'modules';
        }
        return 'views';
    }

    public static function isArtifactKindLoadable(string $artifactKind): bool
    {
        return in_array($artifactKind, self::LOADABLE_KINDS, true);
    }

    public static function mergeAppsForManager(array $coreApps): array
    {
        $merged = [];
        $seen = [];

        foreach ($coreApps as $row) {
            if (!is_array($row)) {
                continue;
            }
            $appKey = trim((string)($row['app_key'] ?? ''));
            if ($appKey === '') {
                continue;
            }
            $seen[$appKey] = true;
            $row['source'] = (string)($row['source'] ?? 'core');
            $merged[] = $row;
        }

        foreach (GuiStudioGeneratedRuntimeReadService::studioRegistryApps() as $studioApp) {
            $appKey = (string)($studioApp['app_key'] ?? '');
            if ($appKey === '' || isset($seen[$appKey])) {
                continue;
            }
            $merged[] = $studioApp;
            $seen[$appKey] = true;
        }

        return $merged;
    }

    public static function adminSidebarStudioEntries(): array
    {
        $entries = [];
        foreach (GuiStudioGeneratedRuntimeReadService::generatedModuleDefinitions() as $module) {
            if (!is_array($module)) {
                continue;
            }
            $entries[] = [
                'key' => (string)($module['app_key'] ?? '') . '.' . (string)($module['module_key'] ?? ''),
                'label' => (string)($module['label'] ?? $module['display_name'] ?? ''),
                'url' => (string)($module['route_path'] ?? ''),
            ];
        }

        foreach (GuiStudioGeneratedRuntimeReadService::studioRegistryApps() as $app) {
            if ((string)($app['status'] ?? 'disabled') !== 'enabled') {
                continue;
            }
            $entries[] = [
                'key' => (string)($app['app_key'] ?? ''),
                'label' => (string)($app['display_name'] ?? ''),
                'url' => (string)($app['route_path'] ?? ''),
            ];
        }
        return $entries;
    }
}
