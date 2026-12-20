<?php
declare(strict_types=1);

namespace Plugins\Base\Services;

use App\Core\RouteRuntimeAuthority;

/**
 * Responsibility: Builds the Platform admin parent-surface navigation links from the app manifest, route authority and admin-surface URL rules.
 * Layer: Plugins\Base\Services
 * Dependencies: App\Core\RouteRuntimeAuthority, APP_ROOT manifest.
 * Key Side Effects: Read-only manifest file access.
 */
final class AdminSurfaceNavigationService
{
    /**
     * @return array<int,array{label:string,url:string,description?:string}>
     */
    public static function platformAdminParentSurfaces(?string $manifestPath = null): array
    {
        $manifestPath = $manifestPath ?? APP_ROOT . '/apps/Platform/manifest.json';
        if (!is_file($manifestPath)) {
            return [];
        }

        $raw = @file_get_contents($manifestPath);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $manifest = json_decode($raw, true);
        if (!is_array($manifest)) {
            return [];
        }

        $entries = is_array($manifest['admin_parent_surfaces'] ?? null)
            ? (array)$manifest['admin_parent_surfaces']
            : [];

        if ($entries === []) {
            return [];
        }

        $seen = [];
        $links = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $url = self::normalizePath((string)($entry['url'] ?? ''));
            if ($url === '' || !self::isParentAdminSurfaceRoute($url)) {
                continue;
            }

            // Parent hub should not expose aliases as first-level links.
            $canonical = self::canonicalRouteFor($url);
            if ($canonical !== '' && $canonical !== $url) {
                continue;
            }

            if (!RouteRuntimeAuthority::hasLoadedRoute($url, 'GET')) {
                continue;
            }

            $dedupeKey = strtolower($url);
            if (isset($seen[$dedupeKey])) {
                continue;
            }

            $label = trim((string)($entry['label'] ?? ''));
            if ($label === '') {
                $label = self::labelFromPath($url);
            }

            $links[] = [
                'label' => $label,
                'url' => $url,
                'description' => trim((string)($entry['description'] ?? '')),
                '_priority' => (int)($entry['priority'] ?? 999),
            ];
            $seen[$dedupeKey] = true;
        }

        usort($links, static function (array $a, array $b): int {
            $priority = ((int)($a['_priority'] ?? 999)) <=> ((int)($b['_priority'] ?? 999));
            if ($priority !== 0) {
                return $priority;
            }

            return strcasecmp((string)($a['label'] ?? ''), (string)($b['label'] ?? ''));
        });

        foreach ($links as &$link) {
            unset($link['_priority']);
        }
        unset($link);

        return $links;
    }

    private static function isParentAdminSurfaceRoute(string $url): bool
    {
        if (!str_starts_with($url, '/')) {
            return false;
        }

        // Parent admin surfaces only; avoid app-user and operational workboard links.
        if (str_starts_with($url, '/ops/access-control') || str_starts_with($url, '/ops/user-control') || str_starts_with($url, '/ops/navigation-tree')) {
            return true;
        }

        if (str_starts_with($url, '/admin/apps') || str_starts_with($url, '/admin/setup') || str_starts_with($url, '/admin/routes') || str_starts_with($url, '/admin/base') || str_starts_with($url, '/admin/system-tools')) {
            return true;
        }

        return false;
    }

    private static function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return rtrim($path, '/') ?: '/';
    }

    private static function canonicalRouteFor(string $url): string
    {
        try {
            $diagnostics = (array)RouteRuntimeAuthority::diagnostics();
            $contracts = is_array($diagnostics['route_contracts'] ?? null) ? (array)$diagnostics['route_contracts'] : [];
            foreach ($contracts as $contract) {
                if (!is_array($contract)) {
                    continue;
                }
                $path = self::normalizePath((string)($contract['path'] ?? ''));
                if ($path !== $url) {
                    continue;
                }

                $kind = strtolower(trim((string)($contract['kind'] ?? 'canonical')));
                $canonicalTarget = self::normalizePath((string)($contract['canonical_target'] ?? ''));
                if ($kind === 'alias' && $canonicalTarget !== '') {
                    return $canonicalTarget;
                }

                return $url;
            }
        } catch (\Throwable) {
            return $url;
        }

        return $url;
    }

    private static function labelFromPath(string $url): string
    {
        $parts = array_values(array_filter(explode('/', trim($url, '/')), static fn(string $part): bool => $part !== ''));
        if ($parts === []) {
            return 'Admin Surface';
        }

        $last = str_replace(['-', '_'], ' ', (string)end($parts));
        return ucwords($last);
    }
}
