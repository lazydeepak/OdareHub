<?php

declare(strict_types=1);

namespace Apps\Shell\Services;

/**
 * Responsibility: Unified report hub aggregation for the Shell admin
 * surface — merges the per-app ModuleReportRegistryService::activeReports()
 * lists (Manufacturing, Procurement, HR, Platform, SBAIO) into one grouped,
 * permission-filtered listing with per-report View / CSV / Print / PDF actions.
 * Layer: Apps\Shell\Services (static, read-only).
 * Dependencies: the five app registries (loaded on demand); AclPolicy
 * for declared-permission filtering.
 * Authorization: listing only — a group is shown when the actor is
 * assigned to that app (or is platform_admin). Declared per-report
 * permission keys are NOT used as the listing gate: many are metadata
 * keys with no ACL-matrix grant, so filtering on them hid nearly every
 * report. Each destination route still enforces its own route +
 * declared-permission gates; the hub grants nothing by itself.
 * Key Side Effects: none (registry reads only). A failing registry
 * degrades its own group to empty instead of breaking the hub.
 * Route/capability map: ROUTES below is the discovered route per
 * report_key (screen/export conventions plus native print/PDF endpoints
 * where they exist). Reports without a mapped route render title-only;
 * per-entry PDFs (single plan/dispatch entry) are deliberately not
 * linked at report level.
 */
final class ReportHubService
{
    /**
     * Discovered routes per report_key. Missing keys render without links.
     *
     * @var array<string,array{view?:string,export?:string,print?:string,pdf?:string}>
     */
    private const ROUTES = [
        'manufacturing.assembly_entries.execution' => ['view' => '/apps/manufacturing/assembly-queue/report', 'fragment' => '/apps/manufacturing/assembly-queue/report/fragment', 'export' => '/apps/manufacturing/assembly-queue/export'],
        'manufacturing.assembly_plans.readiness' => ['view' => '/apps/manufacturing/assembly-plans/report', 'fragment' => '/apps/manufacturing/assembly-plans/report/fragment', 'export' => '/apps/manufacturing/assembly-plans/export'],
        'manufacturing.coverage.overview' => ['view' => '/apps/manufacturing/coverage/report', 'fragment' => '/apps/manufacturing/coverage/report/fragment', 'export' => '/apps/manufacturing/coverage/export'],
        'manufacturing.daily_orders.overview' => ['view' => '/apps/manufacturing/daily-orders/report', 'fragment' => '/apps/manufacturing/daily-orders/report/fragment', 'export' => '/apps/manufacturing/daily-orders/export'],
        'manufacturing.dispatch_entries.execution' => ['view' => '/apps/manufacturing/dispatch-entries/report', 'fragment' => '/apps/manufacturing/dispatch-entries/report/fragment', 'export' => '/apps/manufacturing/dispatch-entries/export'],
        'manufacturing.ledger.overview' => ['view' => '/apps/manufacturing/ledger/report', 'fragment' => '/apps/manufacturing/ledger/report/fragment', 'export' => '/apps/manufacturing/ledger/export'],
        'manufacturing.machines.overview' => ['view' => '/apps/manufacturing/machines/report', 'fragment' => '/apps/manufacturing/machines/report/fragment', 'export' => '/apps/manufacturing/machines/export'],
        'manufacturing.material_management.overview' => ['view' => '/apps/manufacturing/materials/report', 'fragment' => '/apps/manufacturing/materials/report/fragment', 'export' => '/apps/manufacturing/materials/export'],
        'manufacturing.part_machine_map.overview' => ['view' => '/part-machine-map/report', 'export' => '/part-machine-map/export'],
        'manufacturing.pre_orders.overview' => ['view' => '/pre-orders/report', 'fragment' => '/pre-orders/report/fragment', 'export' => '/pre-orders/export'],
        'manufacturing.production_entries.overview' => ['view' => '/apps/manufacturing/production-entries/report', 'fragment' => '/apps/manufacturing/production-entries/report/fragment', 'export' => '/apps/manufacturing/production-entries/export', 'print' => '/apps/manufacturing/production-entries/shift-print'],
        'manufacturing.production_plans.next_two_weeks' => ['view' => '/apps/manufacturing/production-plans/report', 'fragment' => '/apps/manufacturing/production-plans/report/fragment', 'export' => '/apps/manufacturing/production-plans/export', 'print' => '/apps/manufacturing/production-plans/print-next-two-weeks', 'pdf' => '/apps/manufacturing/production-plans/print-next-two-weeks-pdf'],
        'manufacturing.production_queue.overview' => ['view' => '/apps/manufacturing/production-queue/report', 'fragment' => '/apps/manufacturing/production-queue/report/fragment', 'export' => '/apps/manufacturing/production-queue/export'],
        'manufacturing.products.overview' => ['view' => '/apps/manufacturing/products/report', 'export' => '/apps/manufacturing/products/export'],
        'manufacturing.qcentries.overview' => ['view' => '/apps/manufacturing/qc-entries/report', 'export' => '/apps/manufacturing/qc-entries/export', 'print' => '/apps/manufacturing/qc-entries/print', 'pdf' => '/apps/manufacturing/qc-entries/print-pdf'],
        'manufacturing.qc_plans.range' => ['view' => '/apps/manufacturing/qc-plans/report', 'fragment' => '/apps/manufacturing/qc-plans/report/fragment', 'export' => '/apps/manufacturing/qc-plans/export', 'pdf' => '/apps/manufacturing/qc-plans/print-pdf'],
        'platform.organization.overview' => ['view' => '/ops/organization/report', 'export' => '/ops/organization/export'],
        'platform.qrcode.overview' => ['view' => '/qr/report', 'export' => '/qr/export'],
        'sbaio.customers.overview' => ['view' => '/apps/sbaio/customers/report', 'export' => '/apps/sbaio/customers/export'],
        'sbaio.expenses.overview' => ['view' => '/apps/sbaio/expenses/report', 'export' => '/apps/sbaio/expenses/export'],
        'sbaio.notices.overview' => ['view' => '/apps/sbaio/notices/report', 'export' => '/apps/sbaio/notices/export'],
        'sbaio.payroll.overview' => ['view' => '/apps/sbaio/payroll/report', 'export' => '/apps/sbaio/payroll/export'],
        'sbaio.sales.overview' => ['view' => '/apps/sbaio/sales/report', 'export' => '/apps/sbaio/sales/export'],
        'sbaio.tasks.overview' => ['view' => '/apps/sbaio/tasks/report', 'export' => '/apps/sbaio/tasks/export'],
        'sbaio.timecards.overview' => ['view' => '/apps/sbaio/timecards/report', 'export' => '/apps/sbaio/timecards/export'],
        // Slice C: Procurement export requires a category parameter, so it
        // is intentionally not a bare hub action (destination offers its
        // own per-category CSV downloads behind its admission gates).
        'procurement.report.overview' => ['view' => '/apps/procurement/report'],
        'hr.attendance.overview' => ['view' => '/apps/hr/attendance/report', 'export' => '/apps/hr/attendance/export'],
        'hr.leave.overview' => ['view' => '/apps/hr/leave/report', 'export' => '/apps/hr/leave/export'],
        'hr.schedules.overview' => ['view' => '/apps/hr/schedules/report', 'export' => '/apps/hr/schedules/export'],
        'hr.staff.overview' => ['view' => '/apps/hr/staff/report', 'export' => '/apps/hr/staff/export'],
    ];

    /**
     * Discovered action routes for one report_key, or null when unmapped.
     *
     * @return array{view?:string,export?:string,print?:string,pdf?:string}|null
     */
    public static function routesFor(string $reportKey): ?array
    {
        return self::ROUTES[trim($reportKey)] ?? null;
    }

    /**
     * Flat source list for the report builder (Pass 383): every hub row
     * across app groups, in group order. Same app-assignment filtering
     * as reports(); destination routes still gate themselves.
     *
     * @param array<string,mixed>|null $user
     * @return array<int,array<string,mixed>>
     */
    public static function builderSources(?array $user = null): array
    {
        $flat = [];
        foreach (self::reports($user) as $rows) {
            foreach ($rows as $row) {
                $flat[] = $row;
            }
        }
        return $flat;
    }

    /**
     * Normalize builder GET state against the available sources (pure).
     *
     * Distinguishes first visit (no state_submitted flag: defaults to
     * production plans + materials, else first two linkable sources)
     * from an explicit submitted selection (possibly empty). Per-source
     * filters live under f[<report_key>][field]; date fields are strictly
     * validated (invalid dates drop to '').
     *
     * @param array<string,mixed> $get Raw query params.
     * @param array<int,array<string,mixed>> $sources builderSources() output.
     * @return array{sources:array<int,array<string,mixed>>,selectedKeys:array<int,string>,mode:string,layout:string,globalFilters:array<string,string>,perSourceFilters:array<string,array<string,string>>}
     */
    public static function builderState(array $get, array $sources): array
    {
        $availableKeys = [];
        foreach ($sources as $sourceRow) {
            if (is_array($sourceRow) && !empty($sourceRow['view_url'])) {
                $availableKeys[] = (string)($sourceRow['report_key'] ?? '');
            }
        }

        $validDate = static function (mixed $value): string {
            $value = trim((string)$value);
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return ($dt !== false && $dt->format('Y-m-d') === $value) ? $value : '';
        };
        $filterSet = static function (mixed $raw) use ($validDate): array {
            $raw = is_array($raw) ? $raw : [];
            return [
                'date_from' => $validDate($raw['date_from'] ?? ''),
                'date_to' => $validDate($raw['date_to'] ?? ''),
                'q' => trim((string)($raw['q'] ?? '')),
                'status' => trim((string)($raw['status'] ?? '')),
            ];
        };

        if (!array_key_exists('state_submitted', $get)) {
            $defaults = ['manufacturing.production_plans.next_two_weeks', 'manufacturing.material_management.overview'];
            $selectedKeys = array_values(array_intersect($defaults, $availableKeys));
            if ($selectedKeys === []) {
                $selectedKeys = array_slice($availableKeys, 0, 2);
            }
        } else {
            $requested = $get['sources'] ?? null;
            $selectedKeys = is_array($requested)
                ? array_values(array_intersect(array_map('strval', $requested), $availableKeys))
                : [];
        }

        $perSourceFilters = [];
        $rawPerSource = is_array($get['f'] ?? null) ? $get['f'] : [];
        foreach ($selectedKeys as $selectedKey) {
            $perSourceFilters[$selectedKey] = $filterSet($rawPerSource[$selectedKey] ?? []);
        }

        $mode = (($get['mode'] ?? '') === 'merged') ? 'merged' : 'sections';
        $sortRaw = trim((string)($get['sort'] ?? ''));
        $sort = preg_match('/^[a-z][a-z_]*$/', $sortRaw) === 1 ? $sortRaw : '';
        $sortDir = (($get['sort_dir'] ?? '') === 'desc') ? 'desc' : 'asc';
        return [
            'sources' => $sources,
            'selectedKeys' => $selectedKeys,
            'mode' => $mode,
            'sort' => $sort,
            'sort_dir' => $sortDir,
            'layout' => ($mode === 'merged' && in_array((string)($get['layout'] ?? ''), ['chart', 'cards'], true))
                ? (string)$get['layout']
                : ((($get['layout'] ?? '') === 'grid') ? 'grid' : 'stacked'),
            'globalFilters' => $filterSet($get),
            'perSourceFilters' => $perSourceFilters,
        ];
    }

    /**
     * Grouped, permission-filtered report listing for the hub page.
     *
     * @param array<string,mixed>|null $user Authenticated actor for
     *        declared-permission filtering; null disables filtering.
     * @return array<string,array<int,array<string,mixed>>>
     */
    public static function reports(?array $user = null): array
    {
        // App-assignment visibility (see class docblock): null user = unfiltered.
        $assignedApps = null;
        $isPlatformAdmin = false;
        if ($user !== null) {
            $isPlatformAdmin = strtolower(trim((string)($user['authority_role'] ?? ''))) === 'platform_admin';
            try {
                $ctx = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext($user);
                $assignedApps = array_values(array_filter(array_map(
                    static fn ($value): string => strtolower(trim((string)$value)),
                    (array)($ctx['active_assigned_apps'] ?? $ctx['assigned_apps'] ?? [])
                )));
            } catch (\Throwable) {
                $assignedApps = [];
            }
        }
        $visibleApp = static function (string $appKey) use ($assignedApps, $isPlatformAdmin): bool {
            return $assignedApps === null || $isPlatformAdmin || in_array(strtolower($appKey), $assignedApps, true);
        };

        $sources = [
            'Manufacturing' => [
                'file' => APP_ROOT . '/apps/Manufacturing/Services/ModuleReportRegistryService.php',
                'class' => \Apps\Manufacturing\Services\ModuleReportRegistryService::class,
            ],
            'Procurement' => [
                'file' => APP_ROOT . '/apps/Procurement/Services/ModuleReportRegistryService.php',
                'class' => \Apps\Procurement\Services\ModuleReportRegistryService::class,
            ],
            'HR' => [
                'file' => APP_ROOT . '/apps/Hr/Services/ModuleReportRegistryService.php',
                'class' => \Apps\Hr\Services\ModuleReportRegistryService::class,
            ],
            'Platform' => [
                'file' => APP_ROOT . '/apps/Platform/Services/ModuleReportRegistryService.php',
                'class' => \Apps\Platform\Services\ModuleReportRegistryService::class,
            ],
            'SBAIO' => [
                'file' => APP_ROOT . '/apps/SBAIO/Services/ModuleReportRegistryService.php',
                'class' => \Apps\SBAIO\Services\ModuleReportRegistryService::class,
            ],
        ];

        $grouped = [];
        foreach ($sources as $appLabel => $source) {
            if (!$visibleApp($appLabel)) {
                continue;
            }
            if (is_file($source['file'])) {
                require_once $source['file'];
            }
            $rows = [];
            try {
                $class = $source['class'];
                foreach ((array)$class::activeReports() as $report) {
                    if (!is_array($report)) {
                        continue;
                    }
                    $permission = trim((string)($report['permission'] ?? ''));
                    $reportKey = trim((string)($report['report_key'] ?? ''));
                    $routes = self::routesFor($reportKey);
                    $rows[] = [
                        'app' => $appLabel,
                        'module' => trim((string)($report['module'] ?? '')),
                        'report_key' => $reportKey,
                        'title' => trim((string)($report['title'] ?? '')) ?: $reportKey,
                        'scope' => trim((string)($report['scope'] ?? '')),
                        'permission' => $permission,
                        'view_url' => $routes['view'] ?? null,
                        'fragment_url' => $routes['fragment'] ?? null,
                        'export_url' => $routes['export'] ?? null,
                        'print_url' => $routes['print'] ?? null,
                        'pdf_url' => $routes['pdf'] ?? null,
                    ];
                }
            } catch (\Throwable) {
                $rows = [];
            }
            if ($rows !== []) {
                $grouped[$appLabel] = $rows;
            }
        }

        return $grouped;
    }
}
