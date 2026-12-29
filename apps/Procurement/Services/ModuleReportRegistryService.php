<?php

declare(strict_types=1);

namespace Apps\Procurement\Services;

use App\Core\DB;

/**
 * Responsibility: Procurement report registry for Shell hub discovery
 * (Slice C). Procurement is an app-level capability (no plugin modules),
 * so activation is read from core_apps (app_key=procurement, enabled)
 * rather than installed_plugins. Declares the single app-owned report;
 * all data, filtering, organization scope and export authorization stay
 * in ProcurementReportService / ProcurementDashboardController — this
 * registry carries discovery metadata only and degrades to empty when
 * the app is missing/disabled or evidence is unavailable.
 * Layer: Apps\Procurement\Services
 * Dependencies: App\Core\DB (core_apps status read).
 * Key Side Effects: none (reads only).
 */
final class ModuleReportRegistryService
{
    private const REPORT_KEY = 'procurement.report.overview';

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function activeReports(): array
    {
        if (!self::appEnabled()) {
            return [];
        }

        return [[
            'module' => 'Procurement',
            'report_key' => self::REPORT_KEY,
            'title' => self::label('proc.report.title', 'Procurement Report'),
            'owner' => 'app',
            'scope' => 'organization',
            'permission' => '',
            'view' => 'Views/report.php',
            'export_view' => '',
            'lifecycle' => 'active_only',
            'module_dir' => APP_ROOT . '/apps/Procurement',
        ]];
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findActiveReport(string $reportKey): ?array
    {
        if (trim($reportKey) !== self::REPORT_KEY) {
            return null;
        }
        foreach (self::activeReports() as $report) {
            return $report;
        }

        return null;
    }

    private static function appEnabled(): bool
    {
        try {
            $row = DB::fetchOne("SELECT status FROM core_apps WHERE app_key = 'procurement'");
        } catch (\Throwable) {
            return false;
        }

        return is_array($row) && strtolower(trim((string)($row['status'] ?? ''))) === 'enabled';
    }

    private static function label(string $key, string $fallback): string
    {
        if (function_exists('t')) {
            try {
                $translated = trim((string)t($key));
            } catch (\Throwable) {
                $translated = '';
            }
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }

        return $fallback;
    }
}
