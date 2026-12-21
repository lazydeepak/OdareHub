<?php

declare(strict_types=1);

namespace Apps\Studio\Tools\ReportDesigner\Services;

/**
 * Responsibility: Build the Report Designer catalog from approved module report declarations and their module-owned provider field catalogs.
 * Layer: Apps\Studio\Tools\ReportDesigner\Services
 * Dependencies: None (reads module manifests and provider field metadata).
 * Key Side Effects: None; performs no database access and reads no report rows.
 */
final class ReportDesignerApprovedReportCatalogService
{
    /**
     * @return array{mode:string,warning:string,suites:array<string,array<string,mixed>>,diagnostics:array<int,string>}
     */
    public static function catalog(): array
    {
        $diagnostics = [];
        $suites = [];

        foreach (glob(APP_ROOT . '/apps/*/modules/*/plugin.json') ?: [] as $manifestPath) {
            $manifest = json_decode((string)@file_get_contents($manifestPath), true);
            if (!is_array($manifest)) {
                continue;
            }
            $moduleName = trim((string)($manifest['name'] ?? basename(dirname($manifestPath))));
            if ($moduleName === '') {
                continue;
            }
            $ownerApp = strtolower(trim((string)($manifest['owner_app'] ?? '')));
            if ($ownerApp === '') {
                $ownerApp = strtolower(basename(dirname($manifestPath, 2)));
            }
            if ($ownerApp === '') {
                $diagnostics[] = 'Report owner could not be resolved for ' . $manifestPath;
                continue;
            }

            foreach ((array)($manifest['reports'] ?? []) as $report) {
                if (!is_array($report)) {
                    continue;
                }
                $lifecycle = strtolower(trim((string)($report['lifecycle'] ?? 'active_only')));
                if ($lifecycle !== '' && $lifecycle !== 'active_only' && $lifecycle !== 'always') {
                    continue;
                }
                $reportKey = trim((string)($report['report_key'] ?? ''));
                $provider = trim((string)($report['report_designer_provider'] ?? ''));
                if ($reportKey === '' || $provider === '') {
                    continue;
                }
                $providerClass = str_contains($provider, '::') ? explode('::', $provider)[0] : $provider;
                $providerFile = trim((string)($report['report_designer_provider_file'] ?? ''));
                if ($providerFile !== '') {
                    $providerPath = dirname($manifestPath) . '/' . ltrim($providerFile, '/');
                    if (is_file($providerPath)) {
                        require_once $providerPath;
                    }
                }
                if (!class_exists($providerClass) || !method_exists($providerClass, 'fields')) {
                    $diagnostics[] = 'Report provider is unavailable for ' . $reportKey;
                    continue;
                }
                try {
                    $fields = $providerClass::fields();
                } catch (\Throwable $e) {
                    $diagnostics[] = 'Report fields failed for ' . $reportKey . ': ' . $e->getMessage();
                    continue;
                }
                if (!is_array($fields) || $fields === []) {
                    continue;
                }
                $columns = [];
                foreach ($fields as $fieldKey => $field) {
                    $columns[] = [
                        'key' => (string)$fieldKey,
                        'label' => (string)($field['label'] ?? $fieldKey),
                        'type' => (string)($field['type'] ?? 'text'),
                    ];
                }
                $title = trim((string)($report['title'] ?? $reportKey));
                $suites[$ownerApp] ??= [
                    'key' => $ownerApp,
                    'label' => ucfirst($ownerApp),
                    'sources' => [],
                ];
                $suites[$ownerApp]['sources'][$reportKey] = [
                    'key' => $reportKey,
                    'label' => $title,
                    'origin' => 'module_report',
                    'permission' => trim((string)($report['permission'] ?? '')),
                    'provider' => $provider,
                    'module' => $moduleName,
                    'tables' => [
                        $reportKey => [
                            'key' => $reportKey,
                            'label' => $title,
                            'columns' => $columns,
                        ],
                    ],
                ];
            }
        }

        ksort($suites);

        return [
            'mode' => 'approved_module_reports',
            'warning' => 'Sources are approved module reports. Fields come from each module-owned provider; module activation and user scope are enforced at execution time.',
            'suites' => $suites,
            'diagnostics' => array_values(array_unique($diagnostics)),
        ];
    }

}
