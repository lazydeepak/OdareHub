<?php
declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\Auth;
use App\Core\DB;
use Apps\Platform\Services\UserAssignmentContext;
use Apps\Manufacturing\Services\OperatorLayerAdapters\AssemblyAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\CoverageAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\DailyOrdersAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\DemandAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\DispatchAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter;
use Apps\Manufacturing\Services\OperatorPartsWorkspaceService;
use Apps\Manufacturing\Services\OperatorLayerAdapters\ProcessingAdapter;
use Apps\Manufacturing\Services\ProductionOperationService;
use Apps\Manufacturing\Services\ProductionDisruptionImpactService;
use Apps\Manufacturing\Services\OperatorLayerAdapters\WorkProcessSummaryAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MaterialsAdapter;
use Apps\Shell\Services\OperatorLayerAdapters\PartDetailAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\QcAdapter;
use Apps\Shell\Services\OperatorLayerSidebarService;
use Apps\Shell\Services\OperatorPartDetailActionAuthority;
use Apps\Shell\Services\OperatorSurfaceContributionRegistry;
use Apps\Shell\Services\PlatformWidgetBlueprintRuntimeService;
use Apps\Shell\Services\OperatorPreferencesService;
use Apps\Shell\Services\ThemePreferenceService;
use Apps\Hospitality\Services\FrontDeskService;
use Apps\Hospitality\Services\HousekeepingService;
use Apps\Procurement\Services\ProcurementOverviewService;
use Apps\Procurement\Services\ProcurementReportService;
use Platform\Search\AuthorizedSearchIndexService;
use Plugins\Base\Services\HostSurfaceRegistryService; // compatibility owner-surface bridge for OH-AUTO1-085
use Plugins\Base\Services\NotificationService;

require_once __DIR__ . '/../Services/OperatorSurfaceContributionRegistry.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/ProcessingAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/WorkProcessSummaryAdapter.php';
require_once __DIR__ . '/../Services/PlatformWidgetBlueprintRuntimeService.php';
require_once __DIR__ . '/../Services/OperatorLayerWidgetService.php';
require_once __DIR__ . '/../Services/OperatorPartDetailActionAuthority.php';
require_once APP_ROOT . '/plugins/Base/Services/HostSurfaceRegistryService.php'; // compatibility owner-surface bridge
require_once __DIR__ . '/OperatorAvatarMenuComposer.php';
require_once __DIR__ . '/OperatorAccountPanelComposer.php';
require_once __DIR__ . '/OperatorRecentActivityComposer.php';
require_once __DIR__ . '/OperatorDashboardComposer.php';
require_once __DIR__ . '/OperatorFocusLabelComposer.php';
require_once APP_ROOT . '/apps/Hospitality/Services/FrontDeskService.php';
require_once APP_ROOT . '/apps/Hospitality/Services/HousekeepingService.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOverviewService.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementReportService.php';
require_once __DIR__ . '/OperatorHeaderComposer.php';
require_once __DIR__ . '/OperatorInteractionScriptComposer.php';
require_once __DIR__ . '/OperatorNotificationPresentationComposer.php';
require_once __DIR__ . '/OperatorNavigationComposer.php';
require_once __DIR__ . '/OperatorDashboardInsightsComposer.php';
require_once __DIR__ . '/OperatorWorkerWorkComposer.php';
require_once __DIR__ . '/OperatorRoleHomeComposer.php';
require_once __DIR__ . '/OperatorPartPlanComposer.php';
require_once __DIR__ . '/OperatorProfileQuickActionComposer.php';
require_once __DIR__ . '/OperatorSearchComposer.php';
require_once __DIR__ . '/OperatorSidebarComposer.php';
require_once __DIR__ . '/../Services/ShellOverlayFramework.php';
require_once __DIR__ . '/../Overlay/Compatibility/Adapters/OperatorSurface/OperatorSearchResultsAdapter.php';
require_once __DIR__ . '/../Overlay/Compatibility/Adapters/OperatorSurface/OperatorHamburgerDrawerAdapter.php';
require_once __DIR__ . '/../Overlay/Compatibility/Adapters/OperatorSurface/OperatorAvatarPanelAdapter.php';
require_once __DIR__ . '/../Overlay/Compatibility/Adapters/OperatorSurface/OperatorMobileActionSheetAdapter.php';
require_once __DIR__ . '/../Overlay/Compatibility/Adapters/Shared/CameraScanOverlayAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';

/**
 * Operator Surface Composer
 *
 * Composes operator layer workspace with:
 * - Contextual sidebar: Views for selected app
 * - Assignment-aware: Shows only assigned apps/views
 * - Role-aware: Different sidebar content for different roles
 * - Responsive: Desktop collapsed rail + mobile drawer
 *
 * Design: Mimic Gmail's calm, light, spacious, rounded app-like interface
 */
final class OperatorSurfaceComposer
{
    private string $username;
    private array $context;
    private OperatorLayerSidebarService $sidebarService;
    private array $contextualSidebar;

    private function tr(string $key, string $fallback, array $params = []): string
    {
        if (function_exists('t')) {
            $translated = (string)t($key, $params);
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        if ($params === []) {
            return $fallback;
        }
        $replace = [];
        foreach ($params as $paramKey => $paramValue) {
            $replace['{' . $paramKey . '}'] = (string)$paramValue;
        }
        return strtr($fallback, $replace);
    }

    public function __construct(string $username, array $context)
    {
        $this->username = $username;
        $this->context = $context;

        // Initialize sidebar service for Gmail-style navigation
        $this->sidebarService = new OperatorLayerSidebarService($context);
        $this->contextualSidebar = $this->sidebarService->getContextualSidebar();
    }

    /**
     * Resolved operator view tokens for this surface (consumer-derived set
     * passed by OperatorLayerService). Mirrors the route gate in
     * apps/Shell/routes.php so dashboard chrome never emits links to views
     * the gate would bounce back to the dashboard.
     *
     * @return array<int,string>
     */
    private function resolvedOperatorViewKeys(): array
    {
        $csv = (string)($this->context['resolved_operator_view_keys'] ?? $this->context['operator_views'] ?? '');
        return OperatorLayerSidebarService::normalizeOperatorViews($csv);
    }

    private function operatorViewAllowed(string $token): bool
    {
        return in_array(strtolower(trim($token)), $this->resolvedOperatorViewKeys(), true);
    }

    private function operatorUrl(string $viewPath, array $query = []): string
    {
        $url = '/u/' . rawurlencode($this->username) . '/' . ltrim($viewPath, '/');
        if ($query !== []) {
            $queryString = http_build_query($query);
            if ($queryString !== '') {
                $url .= '?' . $queryString;
            }
        }

        return $url;
    }

    /**
     * Resolve the current operator's date_range preference in days (0 = today only).
     * Cached per request via a static local variable.
     */
    private function resolveDateRangeDays(): int
    {
        static $resolved = null;
        if ($resolved !== null) {
            return $resolved;
        }

        // Assembly and QC may request one of the existing preference ranges
        // directly from their operator surface. Invalid or absent query
        // values continue to use the saved operator preference.
        $query = (array)($this->context['current_query'] ?? []);
        $requestedRange = $query['date_range'] ?? null;
        if (is_string($requestedRange) && in_array($requestedRange, ['today', '7d', '30d'], true)) {
            $resolved = match ($requestedRange) {
                '7d' => 7,
                '30d' => 30,
                default => 0,
            };
            return $resolved;
        }

        try {
            $user = Auth::user();
            $userId = (int)(is_array($user) ? ($user['id'] ?? 0) : 0);
            $resolved = $userId > 0
                ? OperatorPreferencesService::dateRangeDays($userId)
                : 0;
        } catch (\Throwable) {
            $resolved = 0;
        }
        return $resolved;
    }

    private function hasAssignedApp(string $appKey): bool
    {
        $needle = strtolower(trim($appKey));
        if ($needle === '') {
            return false;
        }

        $assignedApps = array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($this->context['active_assigned_apps'] ?? $this->context['assigned_apps'] ?? [])
        );

        return in_array($needle, $assignedApps, true);
    }

    /** @return array<string,mixed> */
    private function emptyDailyOrderChartData(): array
    {
        return [
            'title' => $this->tr('nav.daily_orders', 'Daily Orders'),
            'model_label' => $this->tr('common.model', 'Model'),
            'filter_label' => $this->tr('operator.dashboard.parts', 'Parts'),
            'all_label' => $this->tr('common.all', 'All'),
            'date_from_label' => $this->tr('common.date_range_from', 'From'),
            'date_to_label' => $this->tr('common.date_range_to', 'To'),
            'date_label' => $this->tr('common.date', 'Date'),
            'qty_label' => $this->tr('common.qty', 'Qty'),
            'empty_label' => $this->tr('nav.topbar_search_no_matches', 'No results found'),
            'dates' => [],
            'models' => [],
            'products' => [],
        ];
    }

    /**
     * Compose all navigation elements for operator layer
     */
    public function buildNavigation(): array
    {
        // Navigation used by the current operator surface.
        return [
            'top_header_menu' => $this->composeTopHeaderMenu(),
            'mobile_top_navigation' => $this->composeMobileTopNav(),
            'mobile_quick_navigation' => $this->composeMobileQuickNav(),
        ];
    }

    /**
     * Compose top header menu (workspace controls, notifications, profile)
     */
    private function composeTopHeaderMenu(): array
    {
        return OperatorNavigationComposer::composeTopHeaderMenu(
            fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params),
            fn (string $viewPath, array $query = []): string => $this->operatorUrl($viewPath, $query)
        );
    }

    /**
     * Compose mobile top navigation
     */
    private function composeMobileTopNav(): array
    {
        return OperatorNavigationComposer::composeMobileTopNav(
            fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params),
            fn (string $viewPath, array $query = []): string => $this->operatorUrl($viewPath, $query)
        );
    }

    /**
     * Compose mobile quick actions (bottom bar)
     */
    private function composeMobileQuickNav(): array
    {
        $homeProfile = strtolower(trim((string)($this->context['interaction_profile'] ?? 'worker')));
        if (in_array($homeProfile, ['leader', 'read_only'], true)) {
            return [];
        }

        // If the workspace_profile defines quick_actions, use those for the mobile bottom bar
        // (up to 4 items; fall back to defaults for any missing entries).
        $wpActions = $this->resolveProfileQuickActions();
        if (count($wpActions) >= 2) {
            $out = [];
            foreach (array_slice($wpActions, 0, 4) as $qa) {
                $out[] = [
                    'label' => (string)($qa['label'] ?? ''),
                    'url'   => OperatorProfileQuickActionComposer::sanitizeUrl((string)($qa['url'] ?? ''), $this->username),
                    'icon'  => (string)($qa['icon'] ?? ''),
                ];
            }
            return $out;
        }

        return [
            ['label' => $this->tr('operator.surface.start_task', 'Start Task'), 'url' => $this->operatorUrl('work-entry', ['action' => 'add']), 'icon' => ''],
            ['label' => $this->tr('operator.surface.resume_work', 'Resume Work'), 'url' => $this->operatorUrl('work-entry', ['action' => 'update']), 'icon' => ''],
            ['label' => $this->tr('operator.surface.scan_input', 'Scan / Input'), 'url' => $this->operatorUrl('work-entry', ['action' => 'report']), 'icon' => ''],
            ['label' => $this->tr('operator.surface.escalate', 'Escalate'), 'url' => $this->operatorUrl('work-entry', ['action' => 'report', 'type' => 'machine_issue']), 'icon' => ''],
        ];
    }

    /**
     * Return structured quick_actions from the resolved workspace_profile, or empty array.
     * Each entry: ['label' => string, 'url' => string, 'icon' => string]
     *
     * @return array<int,array{label:string,url:string,icon:string}>
     */
    private function resolveProfileQuickActions(): array
    {
        return OperatorProfileQuickActionComposer::resolve((array)$this->context, $this->username);
    }

    /**
     * Compose major workflow entry links for the shared top action strip.
     * Sidebar remains navigation; this strip is for operational entry points.
     *
     * @return array<int, array{label:string,url:string,is_active:bool}>
     */
    private function composeWorkflowEntryNav(array $query = []): array
    {
        return OperatorNavigationComposer::composeWorkflowEntryNav(
            $query,
            $this->username,
            fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params)
        );
    }

    /**
     * Build top dashboard tiles and prioritize by role/dashboard type.
     * @return array<int, array{key:string,label:string,value:string,primary:bool,subtitle?:string,items?:array<int,string>,trends?:array<int,array{period:string,delta_label:string,tone:string}>,bars?:array<int,array{period:string,value:int,value_label:string,percent:float}>}>
     */
    private function buildRoleAwareDashboardTiles(): array
    {
        $dashboardType = strtolower(trim((string)($this->context['dashboard_type'] ?? 'operator')));
        $tr = fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params);
        $ordersInsights = OperatorDashboardInsightsComposer::buildOrdersInsights($tr);
        $partsInsights = OperatorDashboardInsightsComposer::buildPartsInsights();
        $overstockInsights = OperatorDashboardInsightsComposer::buildOverstockInsights($tr);
        $wasteInsights = OperatorDashboardInsightsComposer::buildWasteInsights();
        $zairyoInsights = OperatorDashboardInsightsComposer::buildZairyoInsights();
        $dispatchInsights = OperatorDashboardInsightsComposer::buildDispatchInsights($tr);

        $metrics = [
            'orders' => (string)($ordersInsights['today'] ?? '--'),
            'parts' => (string)($partsInsights['count'] ?? '--'),
            'overstock' => (string)($overstockInsights['count'] ?? '--'),
            'plans' => (string)($wasteInsights['total'] ?? '--'),
            'processing' => (string)($zairyoInsights['count'] ?? '--'),
            'dispatch' => (string)($dispatchInsights['total'] ?? '--'),
        ];

        $tiles = [
            [
                'key' => 'orders',
                'label' => $this->tr('operator.dashboard.orders', 'Orders'),
                'value' => $metrics['orders'],
                'primary' => false,
                'trends' => (array)($ordersInsights['trends'] ?? []),
                'bars' => (array)($ordersInsights['bars'] ?? []),
            ],
            [
                'key' => 'parts',
                'label' => $this->tr('operator.dashboard.critical_parts', 'Critical Parts'),
                'value' => $metrics['parts'],
                'primary' => false,
                'items' => (array)($partsInsights['items'] ?? []),
            ],
            [
                'key' => 'overstock',
                'label' => $this->tr('operator.dashboard.over_stock', 'Overstock'),
                'value' => $metrics['overstock'],
                'primary' => false,
                'items' => (array)($overstockInsights['items'] ?? []),
            ],
            [
                'key' => 'plans',
                'label' => $this->tr('operator.dashboard.furyo_waste', 'Waste / Defect'),
                'value' => $metrics['plans'],
                'primary' => false,
                'items' => (array)($wasteInsights['items'] ?? []),
            ],
            [
                'key' => 'processing',
                'label' => $this->tr('operator.dashboard.zairyo_material', 'Material'),
                'value' => $metrics['processing'],
                'primary' => false,
                'items' => (array)($zairyoInsights['items'] ?? []),
            ],
            [
                'key' => 'dispatch',
                'label' => $this->tr('operator.dashboard.dispatch', 'Dispatch'),
                'value' => $metrics['dispatch'],
                'primary' => false,
                'items' => (array)($dispatchInsights['items'] ?? []),
            ],
        ];

        $priorityMap = [
            'dispatch_leader' => ['dispatch', 'processing', 'orders', 'parts', 'overstock', 'plans'],
            'qc_leader' => ['processing', 'plans', 'dispatch', 'orders', 'parts', 'overstock'],
            'assembly_leader' => ['processing', 'plans', 'orders', 'parts', 'overstock', 'dispatch'],
            'production_leader' => ['plans', 'processing', 'orders', 'parts', 'overstock', 'dispatch'],
            'operator' => ['processing', 'orders', 'parts', 'overstock', 'plans', 'dispatch'],
            'ops' => ['orders', 'parts', 'overstock', 'plans', 'processing', 'dispatch'],
            'platform_admin' => ['orders', 'parts', 'overstock', 'plans', 'processing', 'dispatch'],
        ];

        $orderedKeys = $priorityMap[$dashboardType] ?? ['orders', 'parts', 'overstock', 'plans', 'processing', 'dispatch'];
        $indexByKey = array_flip($orderedKeys);

        usort($tiles, static function (array $a, array $b) use ($indexByKey): int {
            return ($indexByKey[$a['key']] ?? 999) <=> ($indexByKey[$b['key']] ?? 999);
        });

        if ($tiles !== []) {
            $tiles[0]['primary'] = true;
        }

        return $tiles;
    }

    /**
     * Keep the top dashboard surface minimal while preserving operator essentials.
     *
     * @param array<int, array<string,mixed>> $tiles
     * @return array<int, array<string,mixed>>
     */
    private function selectMustHaveDashboardTiles(array $tiles): array
    {
        $dashboardType = strtolower(trim((string)($this->context['dashboard_type'] ?? 'operator')));

        $mustHaveMap = [
            'dispatch_leader' => ['dispatch', 'processing', 'orders', 'parts'],
            'qc_leader' => ['processing', 'plans', 'orders', 'dispatch'],
            'assembly_leader' => ['processing', 'orders', 'plans', 'parts'],
            'production_leader' => ['plans', 'processing', 'orders', 'dispatch'],
            'operator' => ['processing', 'orders', 'parts', 'dispatch'],
            'ops' => ['orders', 'parts', 'dispatch', 'processing'],
            'platform_admin' => ['orders', 'parts', 'dispatch', 'processing'],
        ];

        $mustHaveKeys = $mustHaveMap[$dashboardType] ?? ['processing', 'orders', 'parts', 'dispatch'];
        $byKey = [];
        foreach ($tiles as $tile) {
            $key = trim((string)($tile['key'] ?? ''));
            if ($key !== '') {
                $byKey[$key] = $tile;
            }
        }

        $selected = [];
        foreach ($mustHaveKeys as $key) {
            if (isset($byKey[$key])) {
                $selected[] = $byKey[$key];
            }
        }

        // Fallback: keep first 4 available tiles if role mapping misses any key.
        if ($selected === []) {
            $selected = array_slice($tiles, 0, 4);
        }

        foreach ($selected as $idx => $tile) {
            $selected[$idx]['primary'] = ($idx === 0);
        }

        return $selected;
    }

    /**
     * @param array<string,mixed> $tasksFocus
     * @param array<string,mixed> $notificationsFocus
     * @param array<string,mixed> $messagesFocus
     * @param array<string,mixed> $recentActivity
     * @return array<int,array<string,mixed>>
     */
    private function buildCommonHomeTiles(
        array $tasksFocus,
        array $notificationsFocus,
        array $messagesFocus,
        array $recentActivity,
        bool $isDashboardSurface = false
    ): array {
        $assignedApps = array_values(array_filter((array)($this->context['active_assigned_apps'] ?? $this->context['assigned_apps'] ?? []), static function ($value): bool {
            return trim((string)$value) !== '';
        }));
        $assignedAppKeys = array_map(static fn ($value): string => strtolower(trim((string)$value)), $assignedApps);

        $appItems = array_map(function ($appKey): string {
            return strtoupper((string)$appKey);
        }, array_slice($assignedApps, 0, 4));

        $tiles = [
            [
                'key' => 'apps',
                'label' => $this->tr('operator.home.apps.label', 'Assigned Apps'),
                'value' => (string)count($assignedApps),
                'subtitle' => $this->tr('operator.home.apps.subtitle', 'Apps available in this workspace'),
                'items' => $appItems !== [] ? $appItems : [$this->tr('operator.home.apps.none', 'No apps assigned')],
                'primary' => true,
            ],
            [
                'key' => 'tasks',
                'label' => $this->tr('operator.home.tasks.label', 'Open Tasks'),
                'value' => (string)((int)($tasksFocus['open_count'] ?? 0)),
                'subtitle' => $this->tr('operator.home.tasks.subtitle', 'Tasks waiting for your action'),
                'items' => [],
            ],
            [
                'key' => 'notifications',
                'label' => $this->tr('operator.home.notifications.label', 'Unread Alerts'),
                'value' => (string)((int)($notificationsFocus['unread'] ?? 0)),
                'subtitle' => $this->tr('operator.home.notifications.subtitle', 'Operational notifications in your queue'),
                'items' => [],
            ],
            [
                'key' => 'messages',
                'label' => $this->tr('operator.home.messages.label', 'Messages'),
                'value' => (string)((int)($messagesFocus['unread'] ?? 0)),
                'subtitle' => $this->tr('operator.home.messages.subtitle', 'Unread admin and guide messages'),
                'items' => [
                    $this->tr('operator.home.recent.subtitle', 'Recent activity entries') . ': ' . (string)((int)($recentActivity['total'] ?? 0)),
                ],
            ],
        ];

        // Operational home tiles (OH-OPS-WORKSPACE-INTEGRATION-01):
        // collected only on the dashboard surface and only behind the
        // same assignment + view authority as their source focuses.
        // Owner-local aggregate reads only — no focus payloads, no
        // record details, and failures omit the tile instead of
        // fabricating zeroes.
        if ($isDashboardSurface) {
            $profile = strtolower(trim((string)($this->context['interaction_profile'] ?? 'worker')));
            // Identity parity: the context operator identity and the
            // authenticated identity must be the same person before any
            // operational evidence is collected (membership enumeration
            // independently uses Auth::user()).
            $contextUser = is_array($this->context['operator_user'] ?? null) ? $this->context['operator_user'] : null;
            $authUser = Auth::user();
            $authUser = is_array($authUser) ? $authUser : null;
            $identityBound = $contextUser !== null && $authUser !== null
                && (int)($contextUser['id'] ?? 0) > 0
                && (int)($contextUser['id'] ?? 0) === (int)($authUser['id'] ?? 0);
            $operatorUser = $identityBound ? $authUser : null;
            if ($operatorUser !== null && in_array($profile, ['worker', 'leader', 'read_only'], true)) {
                if (in_array('hospitality', $assignedAppKeys, true)
                    && \App\Core\AclPolicy::can('hospitality.view', $operatorUser)) {
                    try {
                        $hospitalityCounts = FrontDeskService::operationalCounts();
                        $attentionCount = $hospitalityCounts !== null ? HousekeepingService::attentionCount() : null;
                        if (is_array($hospitalityCounts)
                            && isset($hospitalityCounts['arrivals_today'], $hospitalityCounts['inhouse'])
                            && $attentionCount !== null) {
                            $tiles[] = [
                                'key' => 'hospitality_ops',
                                'label' => $this->tr('operator.home.hospitality.label', 'Hospitality today'),
                                'value' => (string)$hospitalityCounts['arrivals_today'],
                                'subtitle' => $this->tr('operator.home.hospitality.arrivals_subtitle', 'Arrivals today'),
                                'items' => [
                                    $this->tr('operator.home.hospitality.inhouse', 'In-house stays: {count}', ['count' => (string)$hospitalityCounts['inhouse']]),
                                    $this->tr('operator.home.hospitality.attention', 'Rooms needing attention: {count}', ['count' => (string)$attentionCount]),
                                ],
                                'url' => $this->operatorViewAllowed('hospitality') ? $this->operatorUrl('hospitality') : '',
                            ];
                        }
                    } catch (\Throwable) {
                        // Unavailable evidence omits the tile; unrelated
                        // home functionality is unaffected.
                    }
                }

                if (in_array('procurement', $assignedAppKeys, true)
                    && \App\Core\AclPolicy::can('procurement.view', $operatorUser)) {
                    try {
                        $actorEmail = trim((string)($operatorUser['email'] ?? ''));
                        $enumeration = ProcurementReportService::eligibleMembershipsForCurrentUser();
                        $eligibleIds = ($enumeration['state'] ?? '') === 'ok' ? array_values(array_map('intval', (array)($enumeration['ids'] ?? []))) : [];
                        if ($actorEmail !== '' && $eligibleIds !== []) {
                            $countsByOrganization = [];
                            $countsFailed = false;
                            foreach ($eligibleIds as $eligibleId) {
                                $count = ProcurementOverviewService::ownedOperatorRequestCount($actorEmail, $eligibleId);
                                if ($count === null) {
                                    $countsFailed = true;
                                    break;
                                }
                                $countsByOrganization[$eligibleId] = $count;
                            }
                            if (!$countsFailed) {
                                $organizationLabels = ProcurementOverviewService::organizationLabels($eligibleIds);
                                if (count($eligibleIds) === 1) {
                                    $onlyOrganizationId = $eligibleIds[0];
                                    $tiles[] = [
                                        'key' => 'procurement_requests',
                                        'label' => $this->tr('operator.home.procurement.label', 'My open requests'),
                                        'value' => (string)$countsByOrganization[$onlyOrganizationId],
                                        'subtitle' => $this->tr('operator.home.procurement.subtitle', 'Draft and approved requests created by you'),
                                        'items' => [],
                                        'url' => $this->operatorUrl('procurement', ['organization_id' => $onlyOrganizationId]),
                                    ];
                                } elseif (count($eligibleIds) <= 4) {
                                    foreach ($eligibleIds as $eligibleId) {
                                        $orgLabel = trim((string)($organizationLabels[$eligibleId] ?? ''));
                                        $tiles[] = [
                                            'key' => 'procurement_requests_' . $eligibleId,
                                            'label' => $orgLabel !== '' ? $orgLabel : ('#' . $eligibleId),
                                            'value' => (string)$countsByOrganization[$eligibleId],
                                            'subtitle' => $this->tr('operator.home.procurement.subtitle', 'Draft and approved requests created by you'),
                                            'items' => [],
                                            'url' => $this->operatorUrl('procurement', ['organization_id' => $eligibleId]),
                                        ];
                                    }
                                } else {
                                    $tiles[] = [
                                        'key' => 'procurement_requests',
                                        'label' => $this->tr('operator.home.procurement.label', 'My open requests'),
                                        'value' => (string)array_sum($countsByOrganization),
                                        'subtitle' => $this->tr('operator.home.procurement.subtitle_multi', 'Draft and approved requests across your organizations'),
                                        'items' => [],
                                        'url' => $this->operatorUrl('procurement'),
                                    ];
                                }
                            }
                        }
                    } catch (\Throwable) {
                        // Unavailable evidence omits the tile.
                    }
                }
            }
        }

        return $tiles;
    }

    /**
     * Compose work surface content area.
     */
    public function buildContent(): array
    {
        $hasManufacturing = $this->hasAssignedApp('manufacturing');
        $currentQuery = (array)($this->context['current_query'] ?? []);
        $requestedFocus = strtolower(trim((string)($currentQuery['focus'] ?? '')));
        $isDashboardSurface = $requestedFocus === '' || in_array($requestedFocus, ['dashboard', 'overview'], true);
        $notificationsFocus = $this->buildNotificationsFocusData();
        $messagesFocus = $this->buildMessagesFocusData();
        $tasksFocus = $this->buildTasksFocusData();
        $workerWork = OperatorWorkerWorkComposer::compose($tasksFocus, $this->context, $this->username);
        $roleHome = $this->buildRoleHomeComposition();
        $recentActivity = (new OperatorRecentActivityComposer())->build($this->context);
        $commonHomeTiles = $this->buildCommonHomeTiles($tasksFocus, $notificationsFocus, $messagesFocus, $recentActivity, $isDashboardSurface);
        $generatedWidgetTiles = PlatformWidgetBlueprintRuntimeService::resolveDashboardTiles($this->context);
        $generatedSummaryTiles = [];
        $generatedSecondaryTiles = [];
        foreach ($generatedWidgetTiles as $generatedTile) {
            if (!is_array($generatedTile)) {
                continue;
            }
            $zone = strtolower(trim((string)($generatedTile['placement_zone'] ?? 'dashboard_summary')));
            if (in_array($zone, ['monitoring', 'operator_actions'], true)) {
                $generatedSecondaryTiles[] = $generatedTile;
                continue;
            }
            $generatedSummaryTiles[] = $generatedTile;
        }
        if ($generatedSummaryTiles !== []) {
            $commonHomeTiles = array_merge($commonHomeTiles, $generatedSummaryTiles);
        }
        $allTiles = $hasManufacturing ? $this->buildRoleAwareDashboardTiles() : [];
        $tiles = $hasManufacturing ? $this->selectMustHaveDashboardTiles($allTiles) : [];
        if ($generatedSecondaryTiles !== []) {
            $tiles = array_merge($generatedSecondaryTiles, $tiles);
        }

        // Single confinement authority pass for every tile destination
        // (built-in and contributed alike): links survive only when the
        // existing confined-navigation validator and route-access
        // resolver both admit them for this authenticated user.
        $validateTileUrls = function (array $tileList): array {
            foreach ($tileList as &$tile) {
                if (!is_array($tile) || !array_key_exists('url', $tile)) {
                    continue;
                }
                $candidateUrl = (string)$tile['url'];
                if (!OperatorWorkerWorkComposer::confinedDestinationIsAuthorized(
                    $candidateUrl,
                    $this->username,
                    $this->context,
                    ['focus', 'tab', 'organization_id']
                )) {
                    unset($tile['url']);
                }
            }
            unset($tile);

            return $tileList;
        };
        $commonHomeTiles = $validateTileUrls($commonHomeTiles);
        $tiles = $validateTileUrls($tiles);

        $workProcessSummary = [];
        if ($hasManufacturing && $isDashboardSurface) {
            $summaryDate = trim((string)($currentQuery['processing_date'] ?? date('Y-m-d')));
            $operatorUser = is_array($this->context['operator_user'] ?? null)
                ? $this->context['operator_user']
                : null;
            $workProcessSummary = WorkProcessSummaryAdapter::getData(
                $summaryDate,
                $operatorUser,
                $this->context,
                $this->username,
                $this->context['operator_route_access_resolver'] ?? null
            );
            if (!$this->operatorViewAllowed('processing') && is_array($workProcessSummary['lanes'] ?? null)) {
                foreach ($workProcessSummary['lanes'] as &$lane) {
                    if (is_array($lane)) {
                        $lane['destination'] = '';
                    }
                }
                unset($lane);
            }
        }

        return [
            'dashboard_title' => $this->tr('operator.overview.title', 'Overview'),
            'manufacturing_available' => $hasManufacturing,
            'common_home_tiles' => $commonHomeTiles,
            'dashboard_tiles' => $tiles,
            'daily_order_chart' => $hasManufacturing ? $this->buildDailyOrderChartData() : $this->emptyDailyOrderChartData(),
            'overview_cards' => $hasManufacturing ? $this->buildOverviewCards($allTiles) : [],
            'critical_title' => $this->tr('operator.critical.title', 'Critical Items'),
            'critical_cards' => $hasManufacturing ? [
                $this->buildCriticalPartsDetailData(),
                $this->buildCriticalZairyoDetailData(),
            ] : [],
            'recent_activity' => $recentActivity,
            'parts_table' => OperatorPartsWorkspaceService::getPartsTable(
                is_array($this->context['operator_user'] ?? null) ? $this->context['operator_user'] : null,
                $currentQuery
            ),
            'part_detail_focus' => $hasManufacturing ? $this->buildPartDetailFocusData() : [],
            'production_focus' => $hasManufacturing ? $this->buildProductionFocusData() : [],
            'processing_focus' => $hasManufacturing ? $this->buildProcessingFocusData() : [],
            'preparation_focus' => $hasManufacturing ? $this->buildPreparationFocusData() : [],
            'dispatch_focus' => $hasManufacturing ? $this->buildDispatchFocusData() : [],
            'dispatch_detail_focus' => $hasManufacturing ? $this->buildDispatchDetailFocusData() : [],
            'orders_focus'    => $hasManufacturing ? $this->buildOrdersFocusData() : [],
            'demand_focus'    => $hasManufacturing ? $this->buildDemandFocusData() : [],
            'coverage_focus'  => $hasManufacturing ? $this->buildCoverageFocusData() : [],
            'qc_focus'        => $hasManufacturing ? $this->buildQcFocusData() : [],
            'dispatch_adapter_focus' => $hasManufacturing ? $this->buildDispatchAdapterFocusData() : [],
            'machines_focus'  => $hasManufacturing ? $this->buildMachinesFocusData() : [],
            'assembly_focus'  => $hasManufacturing ? $this->buildAssemblyFocusData() : [],
            'materials_focus' => $hasManufacturing ? $this->buildMaterialsFocusData() : [],
            'impact_focus' => $hasManufacturing ? $this->buildImpactFocusData() : [],
            'notifications_focus' => $notificationsFocus,
            'messages_focus' => $messagesFocus,
            'handoff_focus' => $hasManufacturing ? $this->buildHandoffFocusData() : [],
            'handoff_production_context' => $hasManufacturing ? $this->buildHandoffProductionContext() : [],
            'preferences_focus' => $this->buildPreferencesFocusData(),
            'tasks_focus'     => $tasksFocus,
            'worker_work' => $workerWork,
            'work_process_summary' => $workProcessSummary,
            'operator_interaction_profile' => $roleHome['profile'],
            'operator_read_only' => $roleHome['read_only'],
            'operator_role_regions' => $roleHome['regions'],
            'operator_role_home_enabled' => $roleHome['regions'] !== [] && in_array($roleHome['profile'], ['leader', 'read_only'], true),
            'operator_role_home_mode' => $roleHome['profile'],
            'operator_role_home_title' => $roleHome['profile'] === 'leader'
                ? $this->tr('operator.home.leader_title', 'Leadership view')
                : $this->tr('operator.home.read_only_title', 'Read-only view'),
            'account_panel' => $this->buildAccountPanelData(),
        ];
    }

    /**
     * Resolve owner-provided home contributions only for explicit leader or
     * read-only profiles. Workers retain the OH-AUTO1-081..084 composition.
     *
     * @return array{profile:string,read_only:bool,regions:array<string,array<int,array<string,mixed>>>}
     */
    private function buildRoleHomeComposition(): array
    {
        $profile = OperatorRoleHomeComposer::resolveInteractionProfile($this->context);
        if (!in_array($profile, ['leader', 'read_only'], true)) {
            return ['profile' => $profile, 'read_only' => false, 'regions' => []];
        }

        $hasEvidence = (int)($this->context['authenticated_user_id'] ?? 0) > 0
            && array_key_exists('active_assigned_apps', $this->context)
            && is_callable($this->context['operator_route_access_resolver'] ?? null);
        if (!$hasEvidence) {
            return ['profile' => $profile, 'read_only' => $profile === 'read_only', 'regions' => []];
        }

        try {
            $regions = HostSurfaceRegistryService::build('me', [ // compatibility owner-surface bridge
                'user' => Auth::user(),
                'context' => $this->context,
            ]);
            return OperatorRoleHomeComposer::compose($this->context, $regions);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildRoleHomeComposition: ' . $e->getMessage());
            return ['profile' => $profile, 'read_only' => $profile === 'read_only', 'regions' => []];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildPartDetailFocusData(): array
    {
        try {
            $data = PartDetailAdapter::getData(
                (array)($this->context['current_query'] ?? []),
                $this->username,
                is_array($this->context['operator_user'] ?? null) ? $this->context['operator_user'] : null
            );
            $routeResolver = $this->context['operator_route_access_resolver'] ?? null;
            $readOnly = OperatorRoleHomeComposer::resolveInteractionProfile($this->context) === 'read_only';
            $data['actions'] = is_callable($routeResolver)
                ? OperatorPartDetailActionAuthority::filter(
                    (array)($data['actions'] ?? []),
                    $this->username,
                    $routeResolver,
                    $readOnly
                )
                : [];
            return $data;
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildPartDetailFocusData: ' . $e->getMessage());
            return ['product' => null, 'metrics' => [], 'context' => [], 'actions' => [], 'orders' => [], 'activity' => [], 'empty' => true, 'error' => 'operator.parts.detail.error.load'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildDispatchFocusData(): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $query = (array)($this->context['current_query'] ?? []);
        $selectedDate = trim((string)($query['dispatch_date'] ?? $today));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $selectedDate = $today;
        }
        $toDate = (new \DateTimeImmutable($selectedDate))->modify('+6 days')->format('Y-m-d');

        $selectedProductId = (int)($query['product_id'] ?? 0);

        // Exact dispatch context (OH-MFG-DISPATCH-CONTINUITY-01): strict
        // record identifiers consumed by the existing dispatch workspace.
        // Any exact context suppresses the general bundle window below —
        // invalid or denied exact navigation never falls back to
        // unfiltered results.
        $exactInput = [];
        foreach (['dispatch_entry_id', 'production_entry_id', 'qc_entry_id'] as $exactKey) {
            if (array_key_exists($exactKey, $query)) {
                $exactInput[$exactKey] = $query[$exactKey];
            }
        }
        $exactActive = $exactInput !== [];
        $exactContext = ['state' => 'none', 'rows' => [], 'return_plan_id' => 0];
        if ($exactActive) {
            try {
                $exactContext = ProductionOperationService::dispatchExactContext($exactInput, Auth::user());
            } catch (\Throwable $e) {
                error_log('OperatorSurfaceComposer::buildDispatchFocusData exact context: ' . $e->getMessage());
                $exactContext = ['state' => 'unavailable', 'rows' => [], 'return_plan_id' => 0];
            }
        }

        $products = [];
        $rows = [];
        $destinations = [];
        $defaultDriver = '';
        $defaultTruck = '';

        // General-window read isolation: bundle/product/destination/default
        // datasets are restricted to the actor's eligible organizations
        // through line-product ownership (NULL-owned legacy preserved per
        // the established index predicate). Unresolved actor -> no rows.
        $admissionPredicate = null;
        $admissionParams = [];
        $bundleAdmissionParams = [];
        $bundleAdmissionSql = '';
        $lineAggregateSql = '';
        $lineAggregateParams = [];
        try {
            $actorUser = Auth::user();
            $actorId = is_array($actorUser) ? (int)($actorUser['id'] ?? 0) : 0;
            if ($actorId > 0) {
                $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($actorId);
                $bundleAdmissionSql = 'EXISTS (SELECT 1 FROM mfg_dispatch_bundle_lines bl INNER JOIN products bp ON bp.id = bl.product_id WHERE bl.bundle_id = h.id AND ' . \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), 'bp')['sql'] . ')';
                $admissionPredicate = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), '');
                $admissionParams = $admissionPredicate['params'];
                $bundleAdmissionParams = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), 'bp')['params'];
                $lineAggregatePredicate = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), 'p');
                $lineAggregateSql = $lineAggregatePredicate['sql'];
                $lineAggregateParams = $lineAggregatePredicate['params'];
            }
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildDispatchFocusData admission: ' . $e->getMessage());
            $admissionPredicate = null;
        }

        try {
            if ($admissionPredicate !== null) {
                $products = DB::fetchAll(
                    "SELECT id, parts_name, parts_number
                 FROM products
                 WHERE {$admissionPredicate['sql']}
                 ORDER BY parts_name ASC, id ASC
                 LIMIT 300",
                    $admissionParams
                );

                // Line-derived aggregates (MIN/SUM/GROUP_CONCATs) are
                // restricted to admitted lines via CASE guards, mirroring
                // the exact-detail contract; header EXISTS admission,
                // grouping and header fields are unchanged.
                $sql =
                    "SELECT
                    h.id AS bundle_id,
                    MIN(CASE WHEN {$lineAggregateSql} THEN l.dispatch_date END) AS dispatch_date,
                    COALESCE(NULLIF(TRIM(h.destination), ''), 'Unspecified Destination') AS destination,
                    COALESCE(NULLIF(TRIM(h.driver_name), ''), '-') AS driver_name,
                    COALESCE(NULLIF(TRIM(h.truck_no), ''), '-') AS truck_no,
                    COALESCE(NULLIF(TRIM(h.bundle_code), ''), CONCAT('B-', h.id)) AS load_reference,
                    COALESCE(NULLIF(TRIM(h.pallet_code), ''), '') AS pallet_code,
                    h.eta_load_at,
                    ROUND(COALESCE(SUM(CASE WHEN {$lineAggregateSql} THEN l.qty ELSE 0 END), 0), 2) AS dispatchable_qty,
                    GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', l.product_id)) END ORDER BY p.parts_name ASC SEPARATOR ', ') AS part_name,
                    GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') END ORDER BY p.parts_number ASC SEPARATOR ', ') AS part_number,
                    COALESCE(NULLIF(TRIM(h.status), ''), 'draft') AS bundle_status,
                    GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(d.dispatch_status), ''), 'Ready') END ORDER BY d.dispatch_status ASC SEPARATOR ', ') AS dispatch_statuses,
                    GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(d.completion_status), ''), 'draft') END ORDER BY d.completion_status ASC SEPARATOR ', ') AS completion_statuses
                 FROM mfg_dispatch_bundle_headers h
                 INNER JOIN mfg_dispatch_bundle_lines l ON l.bundle_id = h.id
                 INNER JOIN products p ON p.id = l.product_id
                 LEFT JOIN dispatch_entries d ON d.id = l.dispatch_entry_id
                 WHERE l.dispatch_date BETWEEN ? AND ?";
                // Positional binding order: the six SELECT CASE predicates
                // (MIN, SUM, part_name, part_number, dispatch_statuses,
                // completion_statuses) precede the WHERE parameters; the
                // ORDER BY CASE copy is appended after them below.
                $params = [];
                for ($caseIndex = 0; $caseIndex < 6; $caseIndex++) {
                    $params = array_merge($params, $lineAggregateParams);
                }
                $params[] = $selectedDate;
                $params[] = $toDate;
                if ($selectedProductId > 0) {
                    $sql .= ' AND l.product_id = ?';
                    $params[] = $selectedProductId;
                }
                $sql .= " AND {$bundleAdmissionSql}";
                $params = array_merge($params, $bundleAdmissionParams);
                $params = array_merge($params, $lineAggregateParams);
                $sql .=
                    " GROUP BY h.id, destination, driver_name, truck_no, load_reference, h.eta_load_at, bundle_status
                  ORDER BY COALESCE(h.eta_load_at, CONCAT(MIN(CASE WHEN {$lineAggregateSql} THEN l.dispatch_date END), ' 23:59:59')) ASC, destination ASC, h.id ASC
                  LIMIT 240";
                $rows = DB::fetchAll($sql, $params);

                $destinationRows = DB::fetchAll(
                    "SELECT DISTINCT COALESCE(NULLIF(TRIM(h.destination), ''), '') AS destination
                 FROM mfg_dispatch_bundle_headers h
                 WHERE h.destination IS NOT NULL
                   AND {$bundleAdmissionSql}
                 ORDER BY destination ASC
                 LIMIT 200",
                    $bundleAdmissionParams
                );
                foreach ($destinationRows as $destinationRow) {
                    $destination = trim((string)($destinationRow['destination'] ?? ''));
                    if ($destination !== '') {
                        $destinations[] = $destination;
                    }
                }

                $defaultRow = DB::fetchOne(
                    "SELECT
                    COALESCE(NULLIF(TRIM(h.driver_name), ''), '') AS driver_name,
                    COALESCE(NULLIF(TRIM(h.truck_no), ''), '') AS truck_no
                      FROM mfg_dispatch_bundle_headers h
                 WHERE (COALESCE(NULLIF(TRIM(h.driver_name), ''), '') <> ''
                    OR COALESCE(NULLIF(TRIM(h.truck_no), ''), '') <> '')
                   AND {$bundleAdmissionSql}
                 ORDER BY h.updated_at DESC, h.id DESC
                 LIMIT 1",
                    $bundleAdmissionParams
                );
                if (is_array($defaultRow)) {
                    $defaultDriver = trim((string)($defaultRow['driver_name'] ?? ''));
                    $defaultTruck = trim((string)($defaultRow['truck_no'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildDispatchFocusData: ' . $e->getMessage());
        }

        $flash = (string)($_SESSION['operator_dispatch_flash_ok'] ?? '');
        $error = (string)($_SESSION['operator_dispatch_flash_err'] ?? '');
        unset($_SESSION['operator_dispatch_flash_ok'], $_SESSION['operator_dispatch_flash_err']);

        if ($exactActive) {
            $rows = [];
        }

        return [
            'title' => $this->tr('operator.dispatch.title', 'Dispatch'),
            'subtitle' => $this->tr('operator.dispatch.subtitle', 'Dispatch queue is populated from Preparation ready bundles and sorted by next schedule.'),
            'selected_date' => $selectedDate,
            'selected_to_date' => $toDate,
            'selected_product_id' => $selectedProductId,
            'products' => $products,
            'rows' => $rows,
            'exact_active' => $exactActive,
            'exact_context' => $exactContext,
            'destinations' => array_values(array_unique($destinations)),
            'default_driver_name' => $defaultDriver,
            'default_truck_no' => $defaultTruck,
            'flash' => $flash,
            'error' => $error,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function buildDispatchDetailFocusData(): array
    {
        $query = (array)($this->context['current_query'] ?? []);
        $bundleId = (int)($query['bundle_id'] ?? 0);

        $header = null;
        $lines = [];
        if ($bundleId > 0) {
            try {
                // Destination revalidation (never trust list visibility):
                // the bundle must contain at least one line whose product
                // is admitted to the actor (established membership
                // predicate, NULL-owned legacy interim preserved), and
                // lines are filtered to admitted products only.
                $actorUser = Auth::user();
                $actorId = is_array($actorUser) ? (int)($actorUser['id'] ?? 0) : 0;
                $admission = null;
                $admissionParams = [];
                if ($actorId > 0) {
                    $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($actorId);
                    $admission = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), 'bp');
                    $admissionParams = $admission['params'];
                }
                if ($admission !== null) {
                    $bundleAdmissionSql = 'EXISTS (SELECT 1 FROM mfg_dispatch_bundle_lines bl INNER JOIN products bp ON bp.id = bl.product_id WHERE bl.bundle_id = h.id AND ' . $admission['sql'] . ')';
                    $header = DB::fetchOne(
                        "SELECT
                        h.id,
                        COALESCE(NULLIF(TRIM(h.bundle_code), ''), CONCAT('B-', h.id)) AS bundle_code,
                        COALESCE(NULLIF(TRIM(h.pallet_code), ''), '-') AS pallet_code,
                        COALESCE(NULLIF(TRIM(h.destination), ''), 'Unspecified Destination') AS destination,
                        h.eta_load_at,
                        COALESCE(NULLIF(TRIM(h.driver_name), ''), '-') AS driver_name,
                        COALESCE(NULLIF(TRIM(h.truck_no), ''), '-') AS truck_no,
                        COALESCE(NULLIF(TRIM(h.status), ''), 'draft') AS bundle_status,
                        COALESCE(NULLIF(TRIM(h.notes), ''), '-') AS notes
                     FROM mfg_dispatch_bundle_headers h
                     WHERE h.id = ?
                       AND {$bundleAdmissionSql}
                     LIMIT 1",
                        array_merge([$bundleId], $admissionParams)
                    );

                    if (is_array($header)) {
                        $linePredicate = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::indexOrganizationPredicate((string)($memberships['state'] ?? ''), (array)($memberships['ids'] ?? []), 'p');
                        $lines = DB::fetchAll(
                            "SELECT
                        l.id,
                        l.dispatch_date,
                        l.product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', l.product_id)) AS part_name,
                        COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                        ROUND(COALESCE(l.qty, 0), 2) AS qty,
                        COALESCE(NULLIF(TRIM(d.dispatch_status), ''), '-') AS dispatch_status,
                        COALESCE(NULLIF(TRIM(d.completion_status), ''), '-') AS completion_status,
                        COALESCE(NULLIF(TRIM(d.load_reference), ''), '-') AS load_reference
                     FROM mfg_dispatch_bundle_lines l
                     INNER JOIN products p ON p.id = l.product_id
                     LEFT JOIN dispatch_entries d ON d.id = l.dispatch_entry_id
                     WHERE l.bundle_id = ?
                       AND {$linePredicate['sql']}
                     ORDER BY l.dispatch_date ASC, p.parts_name ASC, l.id ASC",
                            array_merge([$bundleId], $linePredicate['params'])
                        );
                    }
                }
            } catch (\Throwable $e) {
                error_log('OperatorSurfaceComposer::buildDispatchDetailFocusData: ' . $e->getMessage());
                $header = null;
                $lines = [];
            }
        }

        $admittedTotalQty = 0.0;
        foreach ($lines as $detailLine) {
            $admittedTotalQty += (float)($detailLine['qty'] ?? 0);
        }

        return [
            'bundle_id' => $bundleId,
            'header' => $header,
            'lines' => $lines,
            'admitted_total_qty' => round($admittedTotalQty, 2),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function buildCoverageFocusData(): array
    {
        try {
            $actor = Auth::user();
            $productId = filter_var((string)(($this->context['current_query'] ?? [])['product_id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            return CoverageAdapter::getData(is_array($actor) ? $actor : null, $productId === false ? 0 : (int)$productId);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildCoverageFocusData: ' . $e->getMessage());
            return [
                'summary' => ['open_orders' => 0, 'demand_qty' => 0.0, 'shortage_qty' => 0.0, 'coverage_pct' => 0.0, 'critical_orders_count' => 0, 'low_coverage_orders_count' => 0, 'fully_covered_orders_count' => 0, 'window_today_count' => 0, 'window_3day_count' => 0, 'window_7day_count' => 0],
                'risk_bands' => [],
                'demand_window' => [],
                'critical_orders' => [],
                'low_coverage_orders' => [],
                'product_id' => 0,
                'empty' => true,
                'error' => 'operator.common.data_unavailable',
            ];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildOrdersFocusData(): array
    {
        try {
            $query  = (array)($this->context['current_query'] ?? []);
            $userId = (int)((Auth::user())['id'] ?? 0);

            // Keys that constitute a structural filter choice (not search/date)
            $filterKeys = ['status', 'coverage', 'range'];
            $hasExplicit = count(array_intersect_key($query, array_flip($filterKeys))) > 0;

            // Auto-save when user explicitly submits filters
            if ($hasExplicit && !empty($query['save_filters'])) {
                $toSave = [];
                foreach ($filterKeys as $k) {
                    if (isset($query[$k])) {
                        $toSave[$k] = (string)$query[$k];
                    }
                }
                OperatorPreferencesService::saveFilters($userId, 'orders', $toSave);
            }

            // On a clean load (no filter params in URL), restore saved filters
            if (!$hasExplicit) {
                $saved = OperatorPreferencesService::getFilters($userId, 'orders');
                if (!empty($saved)) {
                    // Saved values fill in — explicit URL keys (focus, q, date) keep priority
                    $query = array_merge($saved, $query);
                }
            }

            $actor = Auth::user();
            return DailyOrdersAdapter::getData($query, is_array($actor) ? $actor : null);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildOrdersFocusData: ' . $e->getMessage());
            return ['summary' => [], 'rows' => [], 'date' => date('Y-m-d'), 'status' => 'open', 'range_mode' => 'week', 'empty' => true, 'error' => 'operator.orders.error.load'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildDemandFocusData(): array
    {
        try {
            $user = Auth::user();
            $userArr = is_array($user) ? $user : (array)$user;
            return DemandAdapter::getData((array)($this->context['current_query'] ?? []), (int)($userArr['id'] ?? 0));
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildDemandFocusData: ' . $e->getMessage());
            return ['summary' => [], 'rows' => [], 'anchor_date' => date('Y-m-d'), 'scope_mode' => 'my', 'empty' => true, 'error' => 'operator.demand.error.load'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildQcFocusData(): array
    {
        try {
            $days = $this->resolveDateRangeDays();
            $user = Auth::user();
            return QcAdapter::getData($days, is_array($user) ? $user : null);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildQcFocusData: ' . $e->getMessage());
            return ['kpi' => [], 'run_now' => [], 'pending_qc' => [], 'failed_recheck' => [], 'ready_dispatch' => [], 'sla' => [], 'today' => date('Y-m-d'), 'days' => 0, 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildDispatchAdapterFocusData(): array
    {
        try {
            $actor = Auth::user();
            return DispatchAdapter::getData(is_array($actor) ? $actor : null);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildDispatchAdapterFocusData: ' . $e->getMessage());
            return ['kpi' => [], 'ready_now' => [], 'blocked_hold' => [], 'partial_queue' => [], 'aging_overdue' => [], 'release_candidates' => [], 'today' => date('Y-m-d'), 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildMachinesFocusData(): array
    {
        try {
            $currentQuery = (array)($this->context['current_query'] ?? []);
            $machineQuery = array_intersect_key($currentQuery, array_flip(['machine_id', 'section']));
            $machinesData = MachinesAdapter::getData(
                is_array($this->context['operator_user'] ?? null) ? $this->context['operator_user'] : null,
                'operator',
                $machineQuery
            );
            $machinesData['setup_flash'] = (string)($_SESSION['operator_machines_flash_ok'] ?? '');
            $machinesData['setup_error'] = (string)($_SESSION['operator_machines_flash_err'] ?? '');
            unset($_SESSION['operator_machines_flash_ok'], $_SESSION['operator_machines_flash_err']);
            return $machinesData;
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildMachinesFocusData: ' . $e->getMessage());
            return ['kpi' => [], 'run_now' => [], 'next_queue' => [], 'delayed_jobs' => [], 'waiting_qc' => [], 'sections' => [], 'today' => date('Y-m-d'), 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildAssemblyFocusData(): array
    {
        try {
            $days = $this->resolveDateRangeDays();
            $user = Auth::user();
            return AssemblyAdapter::getData($days, is_array($user) ? $user : null);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildAssemblyFocusData: ' . $e->getMessage());
            return ['kpi' => [], 'today_entries' => [], 'in_progress' => [], 'pending_approval' => [], 'today' => date('Y-m-d'), 'days' => 0, 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildMaterialsFocusData(): array
    {
        try {
            $actor = Auth::user();
            $materialQuery = array_intersect_key((array)($this->context['current_query'] ?? []), array_flip(['material_id']));
            return MaterialsAdapter::getData(is_array($actor) ? $actor : null, $materialQuery);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildMaterialsFocusData: ' . $e->getMessage());
            return ['kpi' => [], 'low_stock' => [], 'open_orders' => [], 'critical_shortage' => [], 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function buildImpactFocusData(): array
    {
        $unavailable = [
            'state' => 'unavailable',
            'resource_type' => '',
            'resource_id' => 0,
            'result' => ['state' => 'unavailable'],
            'options' => ['machines' => [], 'materials' => [], 'molds' => []],
            'error' => 'operator.common.data_unavailable',
        ];
        try {
            $actor = Auth::user();
            $user = is_array($actor) ? $actor : null;
            if ($user === null || (int)($user['id'] ?? 0) <= 0) {
                return $unavailable;
            }
            $query = (array)($this->context['current_query'] ?? []);
            $resourceType = strtolower(trim((string)($query['type'] ?? '')));
            if (!in_array($resourceType, ['machine', 'material', 'mold'], true)) {
                $resourceType = '';
            }
            $resourceId = (int)($query['id'] ?? 0);
            $scope = ProductionOperationService::operatorAssignmentScope($user);
            $options = ['machines' => [], 'materials' => [], 'molds' => []];
            if (is_array($scope) && empty($scope['denied'])) {
                $options = ProductionDisruptionImpactService::listResourceOptions($user, $scope);
                try {
                    $materialsData = MaterialsAdapter::getData($user);
                    $materialOptions = [];
                    foreach (array_merge((array)($materialsData['low_stock'] ?? []), (array)($materialsData['critical_shortage'] ?? [])) as $materialOption) {
                        if (!is_array($materialOption)) {
                            continue;
                        }
                        $optionId = (int)($materialOption['id'] ?? 0);
                        if ($optionId > 0 && !isset($materialOptions[$optionId])) {
                            $materialOptions[$optionId] = ['id' => $optionId, 'name' => (string)($materialOption['material_name'] ?? ''), 'code' => (string)($materialOption['material_code'] ?? '')];
                        }
                    }
                    $options['materials'] = array_values($materialOptions);
                } catch (\Throwable) {
                    $options['materials'] = [];
                }
            }
            $selections = [];
            if ($resourceType !== '' && $resourceId > 0) {
                $selections[] = ['type' => $resourceType, 'id' => $resourceId];
            }
            foreach (['machine' => 'machine_id', 'material' => 'material_id', 'mold' => 'mold_id'] as $selectionType => $selectionParam) {
                $selectionId = (int)($query[$selectionParam] ?? 0);
                if ($selectionId > 0) {
                    $selections[] = ['type' => $selectionType, 'id' => $selectionId];
                }
            }
            if ($selections === []) {
                return [
                    'state' => 'none',
                    'resource_type' => $resourceType,
                    'resource_id' => $resourceId,
                    'result' => ['state' => 'none'],
                    'options' => $options,
                    'error' => '',
                ];
            }
            $result = ProductionDisruptionImpactService::forCombined($selections, $user, $scope);
            return [
                'state' => (string)($result['state'] ?? 'unavailable'),
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'result' => $result,
                'options' => $options,
                'error' => (($result['state'] ?? '') === 'unavailable') ? 'operator.common.data_unavailable' : '',
            ];
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildImpactFocusData: ' . $e->getMessage());
            return $unavailable;
        }
    }

    private function buildNotificationsFocusData(): array
    {
        return (new OperatorNotificationsFocusComposer())->build($this->username, $this->context);
    }

    private function buildHandoffFocusData(): array
    {
        try {
            $user   = Auth::user();
            $userId = (int)($user['id'] ?? 0);
            return \Apps\Shell\Services\ShiftHandoffService::getForDate($userId, (string)($_GET['shift_date'] ?? ''));
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildHandoffFocusData: ' . $e->getMessage());
            return ['notes' => [], 'unacked_count' => 0, 'error' => 'operator.common.data_unavailable'];
        }
    }

    private function buildHandoffProductionContext(): array
    {
        try {
            $user = Auth::user();
            return \Apps\Manufacturing\Services\ProductionOperationService::operatorHandoffProductionContext($user);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildHandoffProductionContext: ' . $e->getMessage());
            return ['authorized' => false, 'plans' => []];
        }
    }

    private function buildTasksFocusData(): array
    {
        try {
            $user   = Auth::user();
            $userId = (int)($user['id'] ?? 0);
            return \Apps\Shell\Services\OperatorTaskService::getForUser($userId);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildTasksFocusData: ' . $e->getMessage());
            return ['tasks' => [], 'open_count' => 0, 'error' => 'operator.common.data_unavailable'];
        }
    }

    private function buildPreferencesFocusData(): array
    {
        try {
            $user   = Auth::user();
            $userId = (int)($user['id'] ?? 0);
            return OperatorPreferencesService::getAll($userId);
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildPreferencesFocusData: ' . $e->getMessage());
            return OperatorPreferencesService::DEFAULTS;
        }
    }

    private function buildMessagesFocusData(): array
    {
        return (new OperatorMessagesFocusComposer())->build($this->username, $this->context);
    }

    /**
     * @return array<string,mixed>
     */
    private function buildPreparationFocusData(): array
    {
        $query = (array)($this->context['current_query'] ?? []);
        $dashboardType = strtolower(trim((string)($this->context['dashboard_type'] ?? 'operator')));
        return (new OperatorPreparationFocusComposer(
            null,
            null,
            null,
            static fn (string $date, ?array $user): array => \Plugins\DispatchEntries\Services\DispatchLeaderDashboardService::build(['date' => $date], $user)
        ))->build($query, $dashboardType);
    }

    /**
     * @return array<string,mixed>
     */
    private function buildProcessingFocusData(): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $query = (array)($this->context['current_query'] ?? []);
        $selectedDate = trim((string)($query['processing_date'] ?? $today));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $selectedDate = $today;
        }

        $selectedProductId = (int)($query['product_id'] ?? 0);
        $dashboardType = strtolower(trim((string)($this->context['dashboard_type'] ?? 'operator')));
        $user = Auth::user();
        $projection = ProcessingAdapter::getData(
            $selectedDate,
            is_array($user) ? $user : (array)$user,
            $selectedProductId,
            $dashboardType
        );

        $flash = (string)($_SESSION['operator_processing_flash_ok'] ?? '');
        $error = (string)($_SESSION['operator_processing_flash_err'] ?? '');
        unset($_SESSION['operator_processing_flash_ok'], $_SESSION['operator_processing_flash_err']);

        return [
            'title' => $this->tr('operator.processing.title', 'Processing'),
            'subtitle' => $this->tr('operator.processing.subtitle', 'Minimal workbench for assembly and QC planning queues.'),
            'selected_date' => (string)($projection['selected_date'] ?? $selectedDate),
            'selected_product_id' => (int)($projection['selected_product_id'] ?? 0),
            'products' => (array)($projection['products'] ?? []),
            'assembly_rows' => (array)($projection['assembly_rows'] ?? []),
            'qc_rows' => (array)($projection['qc_rows'] ?? []),
            'authorized' => (bool)($projection['authorized'] ?? false),
            'can_mutate' => (bool)($projection['can_mutate'] ?? false),
            'assembly_allowed' => (bool)($projection['assembly_allowed'] ?? false),
            'qc_allowed' => (bool)($projection['qc_allowed'] ?? false),
            'flash' => $flash,
            'error' => $error,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function buildProductionFocusData(): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        // OH-MFG-OPERATOR-EXECUTION-01: explicit exact-plan navigation is
        // strictly normalized; a malformed filter fails closed in the service.
        $rawPlanId = $_GET['production_plan_id'] ?? null;
        $productionPlanId = 0;
        $planFilterInvalid = false;
        if ($rawPlanId !== null) {
            $normalizedPlanId = ProductionOperationService::normalizeOperatorId($rawPlanId);
            if ($normalizedPlanId === null) {
                $planFilterInvalid = true;
            } else {
                $productionPlanId = $normalizedPlanId;
            }
        }
        $rawPlanStatus = strtolower(trim((string)($_GET['plan_status'] ?? '')));
        if ($rawPlanStatus === 'in progress') {
            $rawPlanStatus = 'inprogress';
        }
        $planStatusFilter = in_array($rawPlanStatus, ['draft', 'planned', 'inprogress'], true) ? $rawPlanStatus : '';
        $rawMoldId = $_GET['mold_id'] ?? null;
        $moldId = $rawMoldId !== null ? (ProductionOperationService::normalizeOperatorId($rawMoldId) ?? 0) : 0;
        $projection = ProductionOperationService::operatorFocus(
            $today,
            Auth::user(),
            $productionPlanId,
            $planFilterInvalid,
            $planStatusFilter,
            $moldId
        );

        $rawQcPlanId = $_GET['qc_plan_id'] ?? null;
        $qcPlanId = $rawQcPlanId !== null ? (ProductionOperationService::normalizeOperatorId($rawQcPlanId) ?? 0) : 0;
        $productionFlash = (string)($_SESSION['operator_production_flash_ok'] ?? '');
        $productionError = (string)($_SESSION['operator_production_flash_err'] ?? '');
        unset($_SESSION['operator_production_flash_ok'], $_SESSION['operator_production_flash_err']);
        $recordOld = $_SESSION['operator_production_old'] ?? [];
        unset($_SESSION['operator_production_old']);
        $qcOld = $_SESSION['operator_qc_old'] ?? [];
        unset($_SESSION['operator_qc_old']);
        $dispositionOld = $_SESSION['operator_disposition_old'] ?? [];
        unset($_SESSION['operator_disposition_old']);
        $qcApprovalOld = $_SESSION['operator_qc_approval_old'] ?? [];
        unset($_SESSION['operator_qc_approval_old']);
        $planEditOld = $_SESSION['operator_plan_edit_old'] ?? [];
        unset($_SESSION['operator_plan_edit_old']);

        $printPack = [];
        $printDate = '';
        $printDateInvalid = false;
        $rawPrintDate = $_GET['print_date'] ?? null;
        if (is_string($rawPrintDate) && $rawPrintDate !== '') {
            $parsedPrintDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawPrintDate);
            if ($parsedPrintDate !== false && $parsedPrintDate->format('Y-m-d') === $rawPrintDate) {
                $printDate = $rawPrintDate;
                $printPack = ProductionOperationService::leaderPrintPack($printDate, Auth::user());
            } else {
                $printDateInvalid = true;
            }
        }

        $createBriefing = [];
        $createDate = '';
        $createDateInvalid = false;
        $rawCreateDate = $_GET['create_date'] ?? null;
        if (is_string($rawCreateDate) && $rawCreateDate !== '') {
            $parsedCreateDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawCreateDate);
            if ($parsedCreateDate !== false && $parsedCreateDate->format('Y-m-d') === $rawCreateDate) {
                $createDate = $rawCreateDate;
            } else {
                $createDateInvalid = true;
            }
        }
        $createMachineId = ProductionOperationService::normalizeOperatorId($_GET['create_machine_id'] ?? null) ?? 0;
        $createProductId = ProductionOperationService::normalizeOperatorId($_GET['create_product_id'] ?? null) ?? 0;
        $createSequenceNo = ProductionOperationService::normalizeOperatorId($_GET['create_sequence_no'] ?? null) ?? 0;
        $createMoldId = ProductionOperationService::normalizeOperatorId($_GET['create_mold_id'] ?? null) ?? 0;
        $createRevisionId = ProductionOperationService::normalizeOperatorId($_GET['create_revision_id'] ?? null) ?? 0;
        $createRuntime = isset($_GET['create_runtime']) && is_numeric($_GET['create_runtime']) && (float)$_GET['create_runtime'] > 0 ? (float)$_GET['create_runtime'] : 0.0;
        if ($createDate !== '' || $createMachineId > 0 || $createProductId > 0) {
            $createBriefing = ProductionOperationService::leaderCreateBriefing(
                $createDate !== '' ? $createDate : $today,
                $createProductId,
                $createMachineId,
                Auth::user(),
                $createSequenceNo,
                $createMoldId,
                $createRevisionId,
                $createRuntime
            );
        }

        $urgentParts = [];
        try {
            $urgentParts = ProductionOperationService::leaderUrgentParts(Auth::user());
        } catch (\Throwable) {
            $urgentParts = [];
        }

        $leaveAlerts = [];
        try {
            $leaveAlerts = ProductionOperationService::leaderLeaveAlerts(Auth::user(), (array)($projection['queue_rows'] ?? []));
        } catch (\Throwable) {
            $leaveAlerts = [];
        }

        $planEditOld = $_SESSION['operator_plan_edit_old'] ?? [];
        unset($_SESSION['operator_plan_edit_old']);

        $printPack = [];
        $printDate = '';
        $printDateInvalid = false;
        $rawPrintDate = $_GET['print_date'] ?? null;
        if (is_string($rawPrintDate) && $rawPrintDate !== '') {
            $parsedPrintDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawPrintDate);
            if ($parsedPrintDate !== false && $parsedPrintDate->format('Y-m-d') === $rawPrintDate) {
                $printDate = $rawPrintDate;
                $printPack = ProductionOperationService::leaderPrintPack($printDate, Auth::user());
            } else {
                $printDateInvalid = true;
            }
        }

        $createBriefing = [];
        $createDate = '';
        $createDateInvalid = false;
        $rawCreateDate = $_GET['create_date'] ?? null;
        if (is_string($rawCreateDate) && $rawCreateDate !== '') {
            $parsedCreateDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawCreateDate);
            if ($parsedCreateDate !== false && $parsedCreateDate->format('Y-m-d') === $rawCreateDate) {
                $createDate = $rawCreateDate;
            } else {
                $createDateInvalid = true;
            }
        }
        $createMachineId = ProductionOperationService::normalizeOperatorId($_GET['create_machine_id'] ?? null) ?? 0;
        $createProductId = ProductionOperationService::normalizeOperatorId($_GET['create_product_id'] ?? null) ?? 0;
        $createSequenceNo = ProductionOperationService::normalizeOperatorId($_GET['create_sequence_no'] ?? null) ?? 0;
        $createMoldId = ProductionOperationService::normalizeOperatorId($_GET['create_mold_id'] ?? null) ?? 0;
        $createRevisionId = ProductionOperationService::normalizeOperatorId($_GET['create_revision_id'] ?? null) ?? 0;
        $createRuntime = isset($_GET['create_runtime']) && is_numeric($_GET['create_runtime']) && (float)$_GET['create_runtime'] > 0 ? (float)$_GET['create_runtime'] : 0.0;
        if ($createDate !== '' || $createMachineId > 0 || $createProductId > 0) {
            $createBriefing = ProductionOperationService::leaderCreateBriefing(
                $createDate !== '' ? $createDate : $today,
                $createProductId,
                $createMachineId,
                Auth::user(),
                $createSequenceNo,
                $createMoldId,
                $createRevisionId,
                $createRuntime
            );
        }

        $urgentParts = [];
        try {
            $urgentParts = ProductionOperationService::leaderUrgentParts(Auth::user());
        } catch (\Throwable) {
            $urgentParts = [];
        }

        $leaveAlerts = [];
        try {
            $leaveAlerts = ProductionOperationService::leaderLeaveAlerts(Auth::user(), (array)($projection['queue_rows'] ?? []));
        } catch (\Throwable) {
            $leaveAlerts = [];
        }

        return [
            'title' => $this->tr('operator.production.title', 'Production'),
            'subtitle' => $this->tr('operator.production.subtitle', 'Plans queue, coverage, and quick plan creation in one workspace.'),
            'authorized' => !empty($projection['authorized']),
            'can_mutate' => !empty($projection['can_mutate']),
            'can_prepare_dispatch_draft' => !empty($projection['can_prepare_dispatch_draft']),
            'summary' => (array)($projection['summary'] ?? []),
            'coverage_rows' => (array)($projection['coverage_rows'] ?? []),
            'queue_rows' => (array)($projection['queue_rows'] ?? []),
            'production_plan_id' => (int)($projection['production_plan_id'] ?? 0),
            'qc_plan_id' => $qcPlanId,
            'plan_filter_invalid' => !empty($projection['plan_filter_invalid']),
            'plan_status_filter' => (string)($projection['plan_status_filter'] ?? $planStatusFilter),
            'record_old' => is_array($recordOld) ? $recordOld : [],
            'qc_old' => is_array($qcOld) ? $qcOld : [],
            'disposition_old' => is_array($dispositionOld) ? $dispositionOld : [],
            'qc_approval_old' => is_array($qcApprovalOld) ? $qcApprovalOld : [],
            'plan_edit_old' => is_array($planEditOld) ? $planEditOld : [],
            'recorded_entries' => (array)($projection['recorded_entries'] ?? []),
            'recorded_status_summary' => (array)($projection['recorded_status_summary'] ?? []),
            'recorded_entries_state' => (string)($projection['recorded_entries_state'] ?? 'not_selected'),
            'planning' => (array)($projection['planning'] ?? []),
            'print_pack' => $printPack,
            'print_date' => $printDate,
            'print_date_invalid' => $printDateInvalid,
            'create_briefing' => $createBriefing,
            'create_date' => $createDate,
            'create_date_invalid' => $createDateInvalid,
            'create_machine_id' => $createMachineId,
            'create_product_id' => $createProductId,
            'create_sequence_no' => $createSequenceNo,
            'create_mold_id' => $createMoldId,
            'create_revision_id' => $createRevisionId,
            'create_runtime' => $createRuntime,
            'urgent_parts' => array_values($urgentParts),
            'leave_alerts' => array_values($leaveAlerts),
            'products' => (array)($projection['products'] ?? []),
            'machines' => (array)($projection['machines'] ?? []),
            'today' => $today,
            'create_action' => '/u/' . urlencode($this->username) . '/production/plan/create',
            'list_url' => '/u/' . $this->username . '/production',
            'queue_url' => '/u/' . $this->username . '/production',
            'flash' => $productionFlash,
            'error' => $productionError,
        ];
    }

    /**
     * @return array{account:array<string,mixed>,policy:array<string,mixed>,flash:string,error:string}
     */
    private function buildAccountPanelData(): array
    {
        return (new OperatorAccountPanelComposer())->build();
    }

    /**
     * @param array<string,mixed> $panel
     */
    private function renderAccountPanelMarkup(array $panel): string
    {
        $viewPath = APP_ROOT . '/plugins/Base/Views/account/my_account.php';
        if (!is_file($viewPath)) {
            return '<div class="recent-focus-empty">' . htmlspecialchars($this->tr('account.load_error', 'Unable to load account page.')) . '</div>';
        }

        $account = is_array($panel['account'] ?? null) ? (array)$panel['account'] : [];
        $policy = is_array($panel['policy'] ?? null) ? (array)$panel['policy'] : [];
        $flash = (string)($panel['flash'] ?? '');
        $error = (string)($panel['error'] ?? '');
        $account_base_url = '/u/' . rawurlencode($this->username) . '/account';

        ob_start();
        include $viewPath;
        return (string)ob_get_clean();
    }

    /**
     * @return array{key:string,title:string,subtitle:string,metric_label:string,empty_label:string,rows:array<int,array{name:string,value_label:string,bar_percent:float,detail_left:string,detail_right:string}>}
     */
    private function buildCriticalPartsDetailData(): array
    {
        $empty = [
            'key' => 'parts',
            'title' => $this->tr('operator.critical.parts_detail_title', 'Parts Criticality'),
            'subtitle' => $this->tr('operator.critical.parts_detail_subtitle', 'Shortage and coverage risk by part (today).'),
            'metric_label' => $this->tr('operator.critical.shortage', 'Shortage'),
            'empty_label' => $this->tr('operator.critical.no_data', 'No critical records found.'),
            'rows' => [],
        ];

        try {
            $rows = DB::fetchAll(
                "SELECT
                    COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                    COALESCE(SUM(GREATEST(COALESCE(d.shortage_qty, 0), 0)), 0) AS shortage_qty,
                    COALESCE(SUM(COALESCE(d.qty, 0)), 0) AS demand_qty,
                    COALESCE(MAX(COALESCE(d.usable_stock_qty, 0)), 0) AS stock_qty,
                    MIN(COALESCE(d.coverage_pct, 100)) AS min_coverage
                 FROM daily_orders d
                 LEFT JOIN products p ON p.id = d.product_id
                 WHERE d.order_date = ?
                 GROUP BY d.product_id, part_name
                 HAVING shortage_qty > 0 OR min_coverage < 100
                 ORDER BY shortage_qty DESC, min_coverage ASC, part_name ASC
                 LIMIT 8",
                [date('Y-m-d')]
            );
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildCriticalPartsDetailData: ' . $e->getMessage());
            return $empty;
        }

        $maxShortage = 0.0;
        foreach ((array)$rows as $row) {
            $maxShortage = max($maxShortage, (float)($row['shortage_qty'] ?? 0));
        }

        $formatted = [];
        foreach ((array)$rows as $row) {
            $shortage = max(0.0, (float)($row['shortage_qty'] ?? 0));
            $coverage = max(0.0, (float)($row['min_coverage'] ?? 0));
            $demand = max(0.0, (float)($row['demand_qty'] ?? 0));
            $stock = max(0.0, (float)($row['stock_qty'] ?? 0));
            $formatted[] = [
                'name' => trim((string)($row['part_name'] ?? '')),
                'value_label' => number_format($shortage, 0, '.', ''),
                'bar_percent' => $maxShortage > 0 ? round(($shortage / $maxShortage) * 100, 2) : 0.0,
                'detail_left' => $this->tr('operator.critical.coverage', 'Coverage') . ': ' . number_format($coverage, 1, '.', '') . '%',
                'detail_right' => $this->tr('operator.critical.stock_demand', 'Stock / Demand') . ': ' . number_format($stock, 0, '.', '') . ' / ' . number_format($demand, 0, '.', ''),
            ];
        }

        $empty['rows'] = $formatted;
        return $empty;
    }

    /**
     * @return array{key:string,title:string,subtitle:string,metric_label:string,empty_label:string,rows:array<int,array{name:string,value_label:string,bar_percent:float,detail_left:string,detail_right:string}>}
     */
    private function buildCriticalZairyoDetailData(): array
    {
        $empty = [
            'key' => 'zairyo',
            'title' => $this->tr('operator.critical.zairyo_detail_title', 'Material Pressure'),
            'subtitle' => $this->tr('operator.critical.zairyo_detail_subtitle', 'Material shortage against active production plans.'),
            'metric_label' => $this->tr('operator.critical.shortage', 'Shortage'),
            'empty_label' => $this->tr('operator.critical.no_data', 'No critical records found.'),
            'rows' => [],
        ];

        try {
            $rows = DB::fetchAll(
                "SELECT
                    COALESCE(NULLIF(TRIM(m.material_name), ''), CONCAT('Material #', m.id)) AS material_name,
                    COALESCE(SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100)), 0) AS required_qty,
                    COALESCE(led.on_hand_qty, 0) AS on_hand_qty,
                    COALESCE(res.reserved_qty, 0) AS reserved_qty,
                    GREATEST(
                        COALESCE(SUM(pp.planned_qty * COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) * (1 + COALESCE(pm.scrap_pct, 0) / 100)), 0)
                        - (COALESCE(led.on_hand_qty, 0) - COALESCE(res.reserved_qty, 0)),
                        0
                    ) AS shortage_qty,
                    COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom
                 FROM production_plans pp
                 INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
                 INNER JOIN materials m ON m.id = pm.material_id
                 LEFT JOIN (
                     SELECT material_id, SUM(qty_delta) AS on_hand_qty
                     FROM material_ledger
                     GROUP BY material_id
                 ) led ON led.material_id = m.id
                 LEFT JOIN (
                     SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved_qty
                     FROM material_reservations
                     WHERE LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
                     GROUP BY material_id
                 ) res ON res.material_id = m.id
                 WHERE pp.plan_date = ?
                   AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                   AND COALESCE(pm.is_active, 1) = 1
                 GROUP BY m.id, material_name, uom, led.on_hand_qty, res.reserved_qty
                 HAVING shortage_qty > 0
                 ORDER BY shortage_qty DESC, material_name ASC
                 LIMIT 8",
                [date('Y-m-d')]
            );
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildCriticalZairyoDetailData: ' . $e->getMessage());
            return $empty;
        }

        $maxShortage = 0.0;
        foreach ((array)$rows as $row) {
            $maxShortage = max($maxShortage, (float)($row['shortage_qty'] ?? 0));
        }

        $formatted = [];
        foreach ((array)$rows as $row) {
            $shortage = max(0.0, (float)($row['shortage_qty'] ?? 0));
            $required = max(0.0, (float)($row['required_qty'] ?? 0));
            $available = (float)($row['on_hand_qty'] ?? 0) - (float)($row['reserved_qty'] ?? 0);
            $uom = trim((string)($row['uom'] ?? 'kg'));
            $formatted[] = [
                'name' => trim((string)($row['material_name'] ?? '')),
                'value_label' => number_format($shortage, 2, '.', '') . ' ' . ($uom !== '' ? $uom : 'kg'),
                'bar_percent' => $maxShortage > 0 ? round(($shortage / $maxShortage) * 100, 2) : 0.0,
                'detail_left' => $this->tr('operator.critical.required', 'Required') . ': ' . number_format($required, 2, '.', '') . ' ' . ($uom !== '' ? $uom : 'kg'),
                'detail_right' => $this->tr('operator.critical.available', 'Available') . ': ' . number_format($available, 2, '.', '') . ' ' . ($uom !== '' ? $uom : 'kg'),
            ];
        }

        $empty['rows'] = $formatted;
        return $empty;
    }

    /**
     * @return array{title:string,filter_label:string,all_label:string,date_label:string,qty_label:string,empty_label:string,dates:array<int,string>,products:array<int,array{key:string,label:string,series:array<int,int>,total:int,color_index:int}>}
     */
    private function buildDailyOrderChartData(): array
    {
        return (new OperatorDailyOrderChartComposer())->build();
    }

    /**
     * @param array<int, array<string,mixed>> $tiles
     * @return array<int, array<string,mixed>>
     */
    private function buildOverviewCards(array $tiles): array
    {
        return (new OperatorOverviewCardsComposer())->build($tiles);
    }

    /**
     * Compose footer with layer switching links
     */
    public function buildFooter(): array
    {
        $normalizedUser = rawurlencode(trim((string)$this->username));
        return [
            'switch_admin_url' => '/admin/' . $normalizedUser,
            'current_layer' => 'operator',
        ];
    }

    // ── Operator Header ───────────────────────────────────────────────────────
    // Edit this method to change the operator topbar and avatar/account panel.
    // Called once from render(). Uses: $data (page data), $i18n (translations),
    // $operatorLanguageOptions, $operatorLanguage, $operatorCurrency, $operatorThemeChoices.
    private function buildHeaderMarkup(
        array $data,
        array $i18n,
        array $operatorLanguageOptions,
        string $operatorLanguage,
        string $operatorCurrency,
        array $operatorThemeChoices
    ): string {
        return OperatorHeaderComposer::render(
            $data,
            $i18n,
            $operatorLanguageOptions,
            $operatorLanguage,
            $operatorCurrency,
            $operatorThemeChoices
        );
    }

    // ── Operator Sidebar ──────────────────────────────────────────────────────
    // Edit this method to change the left contextual navigation sidebar.
    // Called once from render(). Uses: $data['contextual_sidebar'] which contains
    // app_label, sections[], and each section has items[]{route, icon, label, badge}.
    private function buildSidebarMarkup(array $data): string
    {
        return OperatorSidebarComposer::render($data);
    }

    /**
     * Render complete operator layer HTML page with Gmail-style sidebar
     */
    public function render(): string
    {
        $navigation = $this->buildNavigation();
        $content = $this->buildContent();
        $footer = $this->buildFooter();
        $authorityRole = strtolower(trim((string)($this->context['authority_role'] ?? 'app_user')));
        $canSwitchToAdmin = $authorityRole === 'platform_admin';
        $hasManufacturing = (bool)($content['manufacturing_available'] ?? false);

        // When on manufacturing-focused pages, force sidebar context to Manufacturing
        // so the left nav always matches what the user is doing.
        $focusApp = (string)(($this->context['current_query'] ?? [])['focus'] ?? '');
        $renderQuery = (array)($this->context['current_query'] ?? []);
        $manufacturingFocuses = ['critical', 'parts', 'parts-detail', 'production', 'demand', 'orders', 'processing', 'preparation', 'dispatch', 'dispatch-detail', 'fulfillment', 'coverage', 'qc', 'dispatch-adapter', 'machines', 'assembly', 'materials', 'handoff', 'impact'];
        if (!$hasManufacturing && in_array($focusApp, $manufacturingFocuses, true)) {
            unset($renderQuery['focus']);
            $renderQuery['notice'] = 'manufacturing_unavailable';
            $focusApp = '';
        }

        $sidebarAppOverride = in_array($focusApp, ['production', 'demand', 'processing', 'preparation', 'dispatch', 'dispatch-detail', 'qc', 'dispatch-adapter', 'machines', 'assembly', 'materials', 'impact'], true) ? 'manufacturing' : null;

        // Format sidebar items with username
        $sidebarItems = $sidebarAppOverride !== null
            ? $this->sidebarService->getContextualSidebar($sidebarAppOverride)
            : $this->contextualSidebar;

        if (in_array($focusApp, ['production', 'processing'], true)) {
            $sidebarItems = $this->sidebarService->getContextualSidebar('my-work');
        }

        $formatted_contextual = $this->sidebarService->formatSidebarItems(
            $sidebarItems,
            $this->username
        );
        $currentApp = $sidebarAppOverride ?? $this->sidebarService->getCurrentAppSelection();

        // Determine which sidebar route should be highlighted as active.
        // Sub-pages (machines, qc, etc.) light up their parent sidebar item.
        $fulfillmentTab = trim((string)($renderQuery['tab'] ?? ''));
        $dispatchSidebarRoute = '/u/' . rawurlencode($this->username) . '/fulfillment?tab=dispatch';
        $preparationSidebarRoute = '/u/' . rawurlencode($this->username) . '/fulfillment?tab=prepare';
        $sidebarActiveRouteMap = [
            'dashboard'        => '/u/' . rawurlencode($this->username) . '/dashboard',
            'work-entry'       => '/u/' . rawurlencode($this->username) . '/work-entry',
            'data-exchange'    => '/u/' . rawurlencode($this->username) . '/data-exchange',
            'critical'         => '/u/' . rawurlencode($this->username) . '/critical',
            'recent'           => '/u/' . rawurlencode($this->username) . '/recent',
            'production'       => '/u/' . rawurlencode($this->username) . '/production',
            'demand'           => '/u/' . rawurlencode($this->username) . '/production',
            'machines'         => '/u/' . rawurlencode($this->username) . '/production',
            'coverage'         => '/u/' . rawurlencode($this->username) . '/production',
            'parts'            => '/u/' . rawurlencode($this->username) . '/production',
            'parts-detail'     => '/u/' . rawurlencode($this->username) . '/production',
            'processing'       => '/u/' . rawurlencode($this->username) . '/processing',
            'assembly'         => '/u/' . rawurlencode($this->username) . '/processing',
            'qc'               => '/u/' . rawurlencode($this->username) . '/processing',
            'fulfillment'      => $fulfillmentTab === 'dispatch' ? $dispatchSidebarRoute : $preparationSidebarRoute,
            'preparation'      => $preparationSidebarRoute,
            'dispatch'         => $dispatchSidebarRoute,
            'dispatch-detail'  => $dispatchSidebarRoute,
            'dispatch-adapter' => '/u/' . rawurlencode($this->username) . '/fulfillment',
            'materials'        => '/u/' . rawurlencode($this->username) . '/materials',
            'impact'           => '/u/' . rawurlencode($this->username) . '/production',
            'sbaio'            => '/u/' . rawurlencode($this->username) . '/sbaio',
            'hospitality'      => '/u/' . rawurlencode($this->username) . '/hospitality',
            'account'          => '/u/' . rawurlencode($this->username) . '/account',
            'notifications'    => '/u/' . rawurlencode($this->username) . '/notifications',
            'messages'         => '/u/' . rawurlencode($this->username) . '/messages',
            'handoff'          => '/u/' . rawurlencode($this->username) . '/handoff',
            'overview'         => '/u/' . rawurlencode($this->username) . '/dashboard',
        ];
        $sidebarActiveRoute = $sidebarActiveRouteMap[$focusApp] ?? '';

        // Load refresh_rate preference — 0 means disabled.
        $refreshSeconds = 0;
        $__uid = 0;
        try {
            $__authUser = \App\Core\Auth::user();
            $__uid = (int)(is_array($__authUser) ? ($__authUser['id'] ?? 0) : ($__authUser->id ?? 0));
            if ($__uid > 0) {
                $refreshSeconds = OperatorPreferencesService::refreshRateSeconds($__uid);
            }
        } catch (\Throwable) {
            $refreshSeconds = 0;
        }
        // Suppress auto-refresh on pages with forms the user actively edits.
        $noRefreshFocuses = ['work-entry', 'data-exchange', 'preferences', 'account'];
        if (in_array($focusApp, $noRefreshFocuses, true)) {
            $refreshSeconds = 0;
        }

        $realtimeEnabled = false;
        if ($__uid > 0) {
            $realtimeEnabled = OperatorPreferencesService::get($__uid, 'realtime_enabled') === '1';
        }

        $realtimeEligibleFocuses = [
            'dashboard', 'production', 'processing', 'preparation', 'dispatch', 'dispatch-adapter',
            'coverage', 'qc', 'machines', 'assembly', 'materials', 'handoff',
        ];
        $realtimeViewMap = [
            'dashboard' => 'dashboard',
            'production' => 'production',
            'processing' => 'production',
            'preparation' => 'dispatch',
            'dispatch' => 'dispatch',
            'dispatch-adapter' => 'dispatch',
            'coverage' => 'coverage',
            'qc' => 'qc',
            'machines' => 'machines',
            'assembly' => 'assembly',
            'materials' => 'materials',
            'handoff' => 'dashboard',
        ];
        $realtimeView = $realtimeViewMap[$focusApp] ?? '';
        $realtimeEnabled = $realtimeEnabled
            && in_array($focusApp, $realtimeEligibleFocuses, true)
            && $realtimeView !== '';

        $sessionThemeOverride = '';
        if ($__uid > 0) {
            $themeOverrides = $_SESSION['operator_theme_preference_overrides'] ?? [];
            if (is_array($themeOverrides)) {
                $sessionThemeOverride = (string)($themeOverrides[(string)$__uid] ?? '');
            }
        }

        $effectiveThemePreference = ThemePreferenceService::normalizePreference((string)($content['preferences_focus']['theme'] ?? ''));
        if ($sessionThemeOverride !== '') {
            $effectiveThemePreference = ThemePreferenceService::normalizePreference($sessionThemeOverride, $effectiveThemePreference);
        }

        return $this->renderHTML(array_merge(
            [
                'username' => $this->username,
                'authenticated_user_id' => $__uid,
                'refresh_seconds' => $refreshSeconds,
                'home_url' => '/u/' . urlencode($this->username) . '/dashboard',
                'my_account_url' => '/u/' . urlencode($this->username) . '/account',
                'notifications_url' => $this->operatorViewAllowed('notifications') ? '/u/' . urlencode($this->username) . '/notifications' : '',
                'messages_url' => $this->operatorViewAllowed('messages') ? '/u/' . urlencode($this->username) . '/messages' : '',
                'user_email' => (string)($this->context['user_email'] ?? 'operator'),
                'company_name' => trim((string)($this->context['company_name'] ?? 'IPM Local')),
                'company_logo' => trim((string)($this->context['company_logo'] ?? '')),
                'company_logo_icon' => trim((string)($this->context['company_logo_icon'] ?? '')),
                'company_logo_svg_inline' => trim((string)($this->context['company_logo_svg_inline'] ?? '')),
                'company_logo_svg_theme' => trim((string)($this->context['company_logo_svg_theme'] ?? '')),
                'company_fallback_text' => trim((string)($this->context['company_fallback_text'] ?? 'OdareHub OS')),
                'company_fallback_text_compact' => trim((string)($this->context['company_fallback_text_compact'] ?? 'S')),
                'branch_name' => trim((string)($this->context['branch_name'] ?? ($this->context['branch'] ?? ''))),
                'notifications_count' => (int)($this->context['notifications_count'] ?? (int)(($content['notifications_focus']['unread'] ?? $content['notifications_focus']['total_all'] ?? 0))),
                'messages_count' => (int)($this->context['messages_count'] ?? (int)(($content['messages_focus']['unread'] ?? 0))),
                'authority_role' => (string)($this->context['authority_role'] ?? 'app_user'),
                'can_switch_to_admin' => $canSwitchToAdmin,
                'dashboard_type' => (string)($this->context['dashboard_type'] ?? 'operator'),
                'assigned_apps' => array_values((array)($this->context['active_assigned_apps'] ?? $this->context['assigned_apps'] ?? [])),
                'active_assigned_apps' => array_values((array)($this->context['active_assigned_apps'] ?? [])),
                'permissions' => array_values((array)($this->context['permissions'] ?? [])),
                'current_query' => $renderQuery,
                'theme_choices' => ThemePreferenceService::themeChoices(),
                'default_theme_preference' => $effectiveThemePreference,
                // Gmail-style sidebar data
                'contextual_sidebar' => $formatted_contextual,
                'current_app' => $currentApp,
                'sidebar_active_route' => $sidebarActiveRoute,
                'page_focus_label' => OperatorFocusLabelComposer::resolveFromQuery(
                    (array)$renderQuery,
                    fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params)
                ),
                'profile_quick_actions' => $this->resolveProfileQuickActions(),
                'workspace_profile_name' => (string)($this->context['workspace_profile']['name'] ?? ''),
                'workspace_profile_key' => (string)($this->context['workspace_profile']['profile_key'] ?? ''),
                'workspace_profile_is_pinned' => !empty($this->context['workspace_profile']['is_pinned']),
                'widget_discovery' => (string)($this->context['workspace_profile']['widget_discovery'] ?? 'auto'),
                'realtime_enabled' => $realtimeEnabled,
                'realtime_view' => $realtimeView,
            ],
            $navigation,
            $content,
            $footer
        ));
    }

    /**
     * @param array<string,mixed> $partRow
     * @return array{show_action:bool,action_label:string,action_url:string,action_helper:string,show_status:bool,status_label:string,status_url:string,status_helper:string}
     */
    private function resolvePartsDetailPlanAction(array $partRow): array
    {
        return OperatorPartPlanComposer::resolveAction(
            $partRow,
            (array)$this->context,
            $this->username,
            fn (string $key, string $fallback, array $params = []): string => $this->tr($key, $fallback, $params)
        );
    }

    /**
     * @param array<string,mixed> $data
     */
    private function renderHTML(array $data): string
    {
        $operatorRouteSearchPrefix = '/u/' . rawurlencode((string)($data['username'] ?? $this->username));
        $operatorSearchUsername = trim((string)($data['username'] ?? $this->username));
        $operatorRouteSearchIndex = OperatorSearchComposer::buildRouteIndex(
            $data,
            $operatorSearchUsername,
            $this->tr('operator.surface.workspace', 'Workspace'),
            $this->tr('common.my_account', 'My Account')
        );
        $operatorEntitySearchIndex = OperatorSearchComposer::buildEntityIndex(
            $data,
            $operatorRouteSearchIndex,
            $operatorSearchUsername,
            $this->tr('operator.surface.part_fallback_label', 'Part #{id}')
        );
        $operatorSearchScope = AuthorizedSearchIndexService::publish(
            ['id' => (int)($data['authenticated_user_id'] ?? 0)],
            'operator',
            array_merge($operatorRouteSearchIndex, $operatorEntitySearchIndex),
            ['path_prefix' => $operatorRouteSearchPrefix]
        );
        ob_start();
        $operatorLanguage = function_exists('current_lang') ? (string)current_lang() : 'en';
        $operatorCurrency = function_exists('current_currency') ? (string)current_currency() : 'usd';
        $operatorLanguageOptions = function_exists('supported_language_labels')
            ? (array)supported_language_labels()
            : ['en' => 'English'];
        $operatorThemeChoices = (array)($data['theme_choices'] ?? ThemePreferenceService::themeChoices());
        $operatorDefaultThemePreference = ThemePreferenceService::normalizePreference((string)($data['default_theme_preference'] ?? ThemePreferenceService::defaultPreference()));
        $operatorThemeMode = ThemePreferenceService::modeFromPreference($operatorDefaultThemePreference);
        $operatorColorStyle = ThemePreferenceService::colorStyleFromPreference($operatorDefaultThemePreference);
        $operatorEffectiveTheme = $operatorThemeMode === 'light' ? 'light' : 'dark';
        $tr = function (string $key, string $fallback, array $params = []) {
            if (function_exists('t')) {
                $translated = (string)t($key, $params);
                if ($translated !== '' && $translated !== $key) {
                    return $translated;
                }
            }
            if ($params === []) {
                return $fallback;
            }
            $replace = [];
            foreach ($params as $paramKey => $paramValue) {
                $replace['{' . $paramKey . '}'] = (string)$paramValue;
            }
            return strtr($fallback, $replace);
        };
        $workspaceTitle = $tr('operator.surface.workspace_title', '{username}\'s Workspace', ['username' => (string)($data['username'] ?? '')]);
        $pageFocusLabel = (string)($data['page_focus_label'] ?? '');
        if ($pageFocusLabel !== '' && strtolower($pageFocusLabel) !== 'dashboard') {
            $workspaceTitle = $pageFocusLabel . ' | ' . $workspaceTitle;
        }
        $i18n = [
            'menu' => $tr('operator.surface.menu', 'Menu'),
            'company_home' => $tr('operator.surface.company_home', 'Company Home'),
            'search' => $tr('common.search', 'Search'),
            'scan' => $tr('operator.surface.scan', 'Scan'),
            'profile' => $tr('operator.surface.profile', 'Profile'),
            'workspace' => $tr('operator.surface.workspace', 'Workspace'),
            'company_name' => $tr('operator.surface.company_name', 'Company Name'),
            'branch' => $tr('operator.surface.branch', 'Branch'),
            'username' => $tr('operator.surface.username', 'Username'),
            'email' => $tr('operator.surface.email', 'Email'),
            'my_account' => $tr('common.my_account', 'My Account'),
            'notifications' => $tr('operator.surface.notifications', 'Notifications'),
            'message' => $tr('common.message', 'Message'),
            'language' => $tr('common.language', 'Language'),
            'currency' => $tr('common.currency', 'Currency'),
            'theme' => $tr('common.theme', 'Theme'),
            'sign_out' => $tr('common.sign_out', 'Sign out'),
            'sign_out_confirm' => $tr('operator.surface.sign_out_confirm', 'Sign out now?'),
            'operator_layer' => $tr('operator.surface.operator_layer', 'Operator Layer'),
            'shift_ready' => $tr('operator.surface.shift_ready', 'Shift Ready'),
            'shift_subtitle' => $tr('operator.surface.shift_subtitle', 'Your workspace is configured. Use modules and quick actions to jump into queue work.'),
            'quick_actions' => $tr('operator.surface.quick_actions', 'Quick Actions'),
            'actions' => $tr('common.actions', 'Actions'),
            'operator_workspace' => $tr('operator.surface.operator_workspace', 'Operator Workspace'),
            'switch_to_admin' => $tr('operator.surface.switch_to_admin', 'Switch to Admin'),
            'switch_to_me' => $tr('operator.surface.switch_to_me', 'Switch to Admin'),
            'scan_prompt_manual' => $tr('operator.surface.scan_prompt_manual', 'Enter scanned value'),
            'scan_panel_title' => $tr('operator.surface.scan_panel_title', 'Scan code'),
            'scan_starting_camera' => $tr('operator.surface.scan_starting_camera', 'Starting camera...'),
            'scan_enter_value' => $tr('operator.surface.scan_enter_value', 'Enter value'),
            'cancel' => $tr('common.cancel', 'Cancel'),
            'scan_scanning' => $tr('operator.surface.scan_scanning', 'Scanning...'),
            'scan_unavailable' => $tr('operator.surface.scan_unavailable', 'Scanner unavailable'),
            'search_no_route' => $tr('operator.surface.search_no_route', 'No matching /u route found'),
            'search_no_match' => $tr('operator.surface.search_no_match', 'No matching result found'),
            'search_result_route' => $tr('operator.surface.search_result_route', 'Route'),
            'search_result_content' => $tr('operator.surface.search_result_content', 'Content'),
            'search_result_entity' => $tr('operator.surface.search_result_entity', 'Entity'),
            'scan_function_unavailable' => $tr('operator.surface.scan_function_unavailable', 'Scan function is unavailable on this surface'),
            'action_placeholder' => $tr('operator.surface.action_placeholder', 'Action not wired yet: {label}'),
            'offline_banner' => $tr('operator.surface.offline_banner', 'You\'re offline — showing cached data. Changes will not be saved.'),
        ];
        ?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($operatorLanguage); ?>" data-theme="<?php echo htmlspecialchars($operatorEffectiveTheme); ?>" data-theme-mode="<?php echo htmlspecialchars($operatorThemeMode); ?>" data-color-style="<?php echo htmlspecialchars($operatorColorStyle); ?>" data-theme-preference="<?php echo htmlspecialchars($operatorDefaultThemePreference); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
    <?php $__refreshSeconds = (int)($data['refresh_seconds'] ?? 0); ?>
    <?php if ($__refreshSeconds > 0): ?>
    <meta http-equiv="refresh" content="<?php echo $__refreshSeconds; ?>">
    <?php endif; ?>
    <title><?php echo htmlspecialchars($workspaceTitle); ?></title>
    <script>
    (function () {
      var storageKey = 'erp-theme-preference';
      var fallbackPreference = <?php echo json_encode($operatorDefaultThemePreference, JSON_UNESCAPED_SLASHES); ?>;
      var allowedPreferences = <?php echo json_encode(array_values(array_keys($operatorThemeChoices)), JSON_UNESCAPED_SLASHES); ?>;

      function normalizeThemePreference(value) {
        var raw = (value || '').toString().trim().toLowerCase();
        var fallbackParts = (fallbackPreference || 'system-liquid-glass').split('-');
        var fallbackStyle = fallbackParts.slice(1).join('-') || 'liquid-glass';
        if (allowedPreferences.indexOf(raw) !== -1) return raw;
        if (raw === 'light') return 'light-' + fallbackStyle;
        if (raw === 'dark') return 'dark-' + fallbackStyle;
        if (raw === 'system') return 'system-' + fallbackStyle;
        return fallbackPreference || 'system-liquid-glass';
      }

      function resolveSystemTheme() {
        return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
          ? 'dark' : 'light';
      }

      function applyThemePreference(value) {
        var preference = normalizeThemePreference(value);
        var parts = preference.split('-');
        var mode = parts[0] === 'light' || parts[0] === 'dark' ? parts[0] : 'system';
        var colorStyle = parts.slice(1).join('-') || 'liquid-glass';
        var effectiveTheme = mode === 'system' ? resolveSystemTheme() : mode;
        document.documentElement.setAttribute('data-theme-mode', mode);
        document.documentElement.setAttribute('data-theme', effectiveTheme);
        document.documentElement.setAttribute('data-color-style', colorStyle);
        document.documentElement.setAttribute('data-theme-preference', preference);
        document.documentElement.style.colorScheme = effectiveTheme;
      }

      try {
        applyThemePreference(window.localStorage.getItem(storageKey) || fallbackPreference);
      } catch (_e) {
        applyThemePreference(fallbackPreference);
      }
    })();
    </script>
        <link rel="stylesheet" href="/assets/branding/ipm-logo.css">
    <!-- All CSS managed by StyleRegistryService -->
    <?php
        if (class_exists('\Apps\Shell\Services\StyleRegistryService')) {
            $allStyles = array_merge(
                \Apps\Shell\Services\StyleRegistryService::globals(),
                \Apps\Shell\Services\StyleRegistryService::forSurface('operator', $data ?? [])
            );
            foreach ($allStyles as $style) {
                $styleUrl = $style['url'] ?? '';
                $styleVersion = $style['version'] ?? '1';
                if ($styleUrl !== '') {
                    echo '    <link rel="stylesheet" href="' . htmlspecialchars($styleUrl) . '?v=' . htmlspecialchars($styleVersion) . '">' . "\n";
                }
            }
        }
        ?>
    <?php $__focusApp = trim((string)(($data['current_query'] ?? [])['focus'] ?? '')); ?>
    <?php if ($__focusApp === 'coverage'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <?php if ($__focusApp === 'qc' || $__focusApp === 'dispatch-adapter' || $__focusApp === 'machines' || $__focusApp === 'assembly' || $__focusApp === 'materials'): ?>
    <!-- No extra scripts required for Phase 4 adapter views -->
    <?php endif;
        unset($__focusApp); ?>
    <?php if (!empty($data['realtime_enabled'])): ?>
    <link rel="stylesheet" href="/assets/operator-realtime.css?v=1">
    <script src="/assets/operator-realtime.js?v=2" defer></script>
    <?php endif; ?>
    <!-- Service Worker registration (Phase 9 — offline support for /u/ pages) -->
    <script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/operator-sw.js', { scope: '/u/' })
            .catch(function () { /* non-fatal */ });
    }
    </script>
</head>
<body class="layout-shell operator-shell-page">
    <!-- Offline banner (Phase 9) — shown by JS when network is unavailable -->
    <div class="u-style-5f57447038" id="op-offline-banner" role="alert" aria-live="assertive">
        <?php echo htmlspecialchars($i18n['offline_banner'] ?? 'You\'re offline — showing cached data. Changes will not be saved.'); ?>
    </div>
    <script>
    (function () {
        var banner = document.getElementById('op-offline-banner');
        function update() { if (banner) banner.style.display = navigator.onLine ? 'none' : 'block'; }
        update();
        window.addEventListener('online', update);
        window.addEventListener('offline', update);
    }());
    </script>
    <?php if (!empty($data['realtime_enabled']) && !empty($data['realtime_view'])): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.OperatorRealtimeClient) {
            return;
        }

        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        if (!csrfToken) {
            return;
        }

        const protocol = window.location.protocol === 'https:';
        const client = new window.OperatorRealtimeClient(
            <?php echo json_encode((string)($data['username'] ?? ''), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>,
            <?php echo json_encode((string)($data['realtime_view'] ?? ''), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>,
            csrfToken,
            {
                host: window.location.hostname,
                // HTTPS pages reach the plain-ws realtime server through the
                // ServBay nginx TLS terminator on 443 (/operator/ proxy);
                // HTTP dev pages connect directly to the ws port.
                port: protocol ? 443 : 8001,
                useSecure: protocol,
            }
        );

        client.connect();
        window.operatorRealtimeClient = client;
    });
    </script>
    <?php endif; ?>
    <?php if ($__refreshSeconds > 0): ?><div class="op-refresh-badge" aria-hidden="true">&#8635; <?php echo $__refreshSeconds; ?>s</div><?php endif; ?>
    <!-- Header + Hamburger Menu — edit: buildHeaderMarkup() -->
    <?php echo $this->buildHeaderMarkup($data, $i18n, $operatorLanguageOptions, $operatorLanguage, $operatorCurrency, $operatorThemeChoices); ?>

    <!-- Breadcrumbs (via OperatorLayerWrapperComposer) -->
    <?php
        $__opWrapperComposer = new \Apps\Shell\Services\OperatorLayerWrapperComposer([
            'username'      => (string)($data['username'] ?? $this->username),
            'company_name'  => (string)($data['company_name'] ?? ''),
            'company_logo'  => (string)($data['company_logo'] ?? ''),
            'assigned_apps' => (array)($data['assigned_apps'] ?? []),
            'current_focus' => trim((string)(($data['current_query'] ?? [])['focus'] ?? '')),
            'operator_views' => (string)($this->context['resolved_operator_view_keys'] ?? $this->context['operator_views'] ?? ''),
        ]);
        // Keep instance alive — renderBottomNav() called before </body>
        ?>

    <!-- App Shell (Single Contextual Sidebar + Content) -->
    <div class="app-shell" id="appShell">
        <!-- Contextual Sidebar — edit: buildSidebarMarkup() -->
        <?php echo $this->buildSidebarMarkup($data); ?>

        <!-- Main Content Area -->
        <div class="main-content workspace-surface shell-inactive-layer" id="operatorMainContent">
            <?php echo OperatorDashboardComposer::renderFocusStack(
                $data,
                $i18n,
                (array)$this->context,
                fn (array $partRow): array => $this->resolvePartsDetailPlanAction($partRow),
                fn (array $panel): string => $this->renderAccountPanelMarkup($panel)
            ); ?>
    </div>
    </div><!-- /.app-shell -->

    <?php
    $layoutFooterShowLayerLinks = false;
        include APP_ROOT . '/public/views/partials/layout-footer.php';
        ?>



    <?php echo \Apps\Shell\Services\ShellOverlayFramework::renderInfrastructureScript(); ?>
    <?php echo \Apps\Shell\Overlay\Compatibility\Adapters\OperatorSurface\OperatorSearchResultsAdapter::renderScript(); ?>
    <?php echo \Apps\Shell\Overlay\Compatibility\Adapters\OperatorSurface\OperatorHamburgerDrawerAdapter::renderScript(); ?>
    <?php echo \Apps\Shell\Overlay\Compatibility\Adapters\OperatorSurface\OperatorAvatarPanelAdapter::renderScript(); ?>
    <?php echo \Apps\Shell\Overlay\Compatibility\Adapters\OperatorSurface\OperatorMobileActionSheetAdapter::renderScript(); ?>
    <?php echo \Apps\Shell\Overlay\Compatibility\Adapters\Shared\CameraScanOverlayAdapter::renderScript(); ?>
    <?php echo OperatorInteractionScriptComposer::render(
        $data,
        $i18n,
        $operatorSearchScope,
        $operatorDefaultThemePreference,
        $operatorThemeChoices,
        (string)($data['username'] ?? $this->username)
    ); ?>
    <!-- Live KPI polling (Phase 8) — updates dashboard tile values every 30 s without a full reload -->
    <script>
    (function () {
        'use strict';
        var KPI_FEED_URL = '/u/kpi-feed';
        var POLL_INTERVAL_MS = 30000;
        var KPI_KEY_ATTR = 'data-dashboard-key';
        var VALUE_CLASS = 'dashboard-tile-value';
        var DOT_ID = 'op-kpi-live-dot';
        var LABEL_ID = 'op-kpi-live-label';

        function updateDot(state) {
            var dot = document.getElementById(DOT_ID);
            var lbl = document.getElementById(LABEL_ID);
            if (!dot || !lbl) return;
            if (state === 'live') {
                dot.style.background = '#22c55e';
                dot.title = 'Live';
            } else if (state === 'error') {
                dot.style.background = '#ef4444';
                dot.title = 'Update failed';
            } else {
                dot.style.background = '#94a3b8';
                dot.title = 'Connecting…';
            }
        }

        function applyKpis(kpis) {
            if (!Array.isArray(kpis)) return;
            kpis.forEach(function (item) {
                var key = item.key;
                var val = String(item.value);
                var tile = document.querySelector('[' + KPI_KEY_ATTR + '="' + key + '"]');
                if (!tile) return;
                var el = tile.querySelector('.' + VALUE_CLASS);
                if (el && el.textContent !== val) {
                    el.textContent = val;
                    el.classList.add('op-kpi-flash');
                    setTimeout(function () { el.classList.remove('op-kpi-flash'); }, 600);
                }
            });
        }

        function poll() {
            fetch(KPI_FEED_URL, { credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) {
                    if (!r.ok) throw new Error('status ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    applyKpis(data.kpis || []);
                    updateDot('live');
                })
                .catch(function () {
                    updateDot('error');
                });
        }

        // Inject live indicator dot into the dashboard title area (if present)
        document.addEventListener('DOMContentLoaded', function () {
            var titleEl = document.querySelector('.dashboard-top-title');
            if (titleEl) {
                var dot = document.createElement('span');
                dot.id = DOT_ID;
                dot.style.cssText = 'display:inline-block;width:8px;height:8px;border-radius:50%;background: var(--style-subtle-bg);margin-left:8px;vertical-align:middle;transition:background .4s;cursor:default;';
                dot.title = 'Connecting…';
                var lbl = document.createElement('span');
                lbl.id = LABEL_ID;
                titleEl.appendChild(dot);
                titleEl.appendChild(lbl);
            }
            poll();
            setInterval(poll, POLL_INTERVAL_MS);
        });
    }());
    </script>
    <!-- Shared row-click navigation -->
    <?php echo $__opWrapperComposer->renderRowClickScript(); ?>
    <!-- Mobile bottom navigation -->
    <?php echo $__opWrapperComposer->renderBottomNav();
        unset($__opWrapperComposer); ?>
    <?php echo OperatorAvatarMenuComposer::render($data, $i18n, $operatorLanguageOptions, $operatorLanguage, $operatorCurrency, $operatorThemeChoices); ?>
</body>
</html>
        <?php
            return ob_get_clean() ?: '';
    }
}
