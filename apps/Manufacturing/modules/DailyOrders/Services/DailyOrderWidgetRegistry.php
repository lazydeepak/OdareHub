<?php
declare(strict_types=1);

namespace Plugins\DailyOrders\Services;

use Apps\Manufacturing\Services\ModuleSurfaceWidgetFactory;
use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\Organization\Services\OrganizationService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationService.php';

/**
 * Daily Orders widget (OH-MFG-WIDGET-SCOPE-01).
 *
 * Figures reuse DailyOrderReportService::summary() — the same admitted
 * definitions as the operational report — scoped to one validated
 * organization: an explicitly selected admitted organization when the host
 * context carries one, otherwise the user's single eligible organization.
 * Multiple eligible organizations without selection, no eligible
 * organization, and unavailable/malformed membership evidence never fall
 * back to global figures; the widget shows a localized scope state that
 * routes to the admitted report instead. Drill-down destinations are the
 * canonical admitted report/export (the quick-filter form is suppressed
 * because the demand index it targets is not organization-admitted).
 */
final class DailyOrderWidgetRegistry
{
    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    public static function contribute(string $region, array $context = []): array
    {
        $scope = self::resolveWidgetScope($context);
        $organizationId = $scope['organization_id'];
        $state = $scope['state'];
        $snapshot = $state === 'ready' ? self::snapshot($organizationId) : null;
        $usable = $state === 'ready' && $snapshot !== null;
        $scopeText = match (true) {
            $usable => (string)t('daily_orders.widget_scope_label') . ': ' . self::organizationLabel($organizationId),
            $state === 'required' => (string)t('daily_orders.widget_organization_required'),
            default => (string)t('daily_orders.widget_organization_unavailable'),
        };
        $reportUrl = '/apps/manufacturing/daily-orders/report'
            . ($usable ? '?organization_id=' . $organizationId : '');
        $exportUrl = '/apps/manufacturing/daily-orders/export'
            . ($usable ? '?organization_id=' . $organizationId : '');

        return ModuleSurfaceWidgetFactory::build($region, $context, [
            'key' => 'daily_orders',
            'title' => 'Daily Orders',
            'url' => $usable
                ? '/apps/manufacturing/daily-orders/report?organization_id=' . $organizationId
                : '/apps/manufacturing/daily-orders/report',
            'report_url' => $reportUrl,
            'export_url' => $exportUrl,
            'table' => 'daily_orders',
            'priority' => 21,
            'include_summary' => true,
            'include_form' => false,
            'summary_value' => static fn (): int|string => $usable ? (int)$snapshot['due_today'] : '',
            'summary_meta' => static fn (): string => $usable
                ? $scopeText . ' · Low coverage: ' . $snapshot['low_coverage'] . ' · Shortage qty: ' . number_format((float)$snapshot['total_shortage'])
                : $scopeText,
            'summary_tone' => static fn (): string => $usable && ($snapshot['low_coverage'] > 0 || $snapshot['due_today'] > 0) ? 'warn' : 'neutral',
            'summary_widget_type' => static fn (): string => $usable && ($snapshot['low_coverage'] > 0 || $snapshot['due_today'] > 0) ? 'alert' : 'reference',
            'chart_title' => (string)t('mfg.orders.chart_title'),
            'chart_description' => (string)t('mfg.orders.chart_description'),
            'chart_empty_message' => $scopeText,
            'chart_rows' => static fn (): array => $usable ? [
                ['label' => (string)t('mfg.orders.kpi.due_today'), 'value' => $snapshot['due_today'], 'meta' => (string)t('mfg.orders.meta.due_today')],
                ['label' => (string)t('mfg.orders.kpi.due_7d'), 'value' => $snapshot['due_7day'], 'meta' => (string)t('mfg.orders.meta.due_7d')],
                ['label' => (string)t('mfg.orders.kpi.low_coverage'), 'value' => $snapshot['low_coverage'], 'meta' => (string)t('mfg.orders.meta.low_coverage')],
                ['label' => (string)t('mfg.orders.kpi.full_coverage'), 'value' => $snapshot['full_coverage'], 'meta' => (string)t('mfg.orders.meta.full_coverage')],
            ] : [],
            'table_title' => 'Daily Orders · Queues',
            'table_description' => 'Reference queues that separate immediate demand from coverage risk.',
            'table_kind' => 'queue',
            'table_empty_message' => $scopeText,
            'table_rows' => static fn (): array => $usable ? [
                [
                    'title' => 'Due Today',
                    'subtitle' => 'Orders required today or earlier',
                    'meta' => $snapshot['due_today'] . ' open orders',
                    'status' => $snapshot['due_today'] > 0 ? 'Urgent' : 'Stable',
                    'progress_pct' => self::queueSharePercent($snapshot['due_today'], $snapshot['total_open']),
                    'entries' => (int)$snapshot['due_today'],
                    'cells' => ['Due Today', 'Orders required today or earlier', (string)$snapshot['due_today']],
                ],
                [
                    'title' => 'Coverage Risk',
                    'subtitle' => 'Low-coverage open orders',
                    'meta' => 'Shortage qty ' . number_format((float)$snapshot['total_shortage']),
                    'status' => $snapshot['low_coverage'] > 0 ? 'Watch' : 'Stable',
                    'progress_pct' => self::queueSharePercent($snapshot['low_coverage'], $snapshot['total_open']),
                    'entries' => (int)$snapshot['low_coverage'],
                    'cells' => ['Coverage Risk', 'Low-coverage open orders', (string)$snapshot['low_coverage']],
                ],
                [
                    'title' => '7-Day Window',
                    'subtitle' => 'Open orders due in the next 7 days',
                    'meta' => $snapshot['due_7day'] . ' near-term orders',
                    'status' => $snapshot['due_7day'] > 0 ? 'Planning' : 'Clear',
                    'progress_pct' => self::queueSharePercent($snapshot['due_7day'], $snapshot['total_open']),
                    'entries' => (int)$snapshot['due_7day'],
                    'cells' => ['7-Day Window', 'Open orders due in the next 7 days', (string)$snapshot['due_7day']],
                ],
            ] : [],
        ]);
    }

    /**
     * Resolve the widget organization scope. An explicit host-context
     * candidate is only ever a selection request: it is validated through
     * the strict parser and the membership resolver before use, and never
     * trusted directly. Without a candidate, a single eligible membership
     * is reused (the resolver's established single-selection contract);
     * multiple memberships require selection via the admitted report.
     *
     * @param array<string,mixed> $context
     * @return array{state:string,organization_id:int}
     */
    private static function resolveWidgetScope(array $context): array
    {
        $candidate = $context['organization_id'] ?? null;
        if ($candidate !== null && $candidate !== '') {
            $parsed = OrganizationSelectionInput::parse($candidate);
            $selectedId = OrganizationSelectionInput::selectedId($parsed);
            if ($selectedId !== null) {
                $scope = ProductOrganizationScope::resolve($selectedId);
                $resolvedContext = $scope['context'] ?? null;
                if (($scope['allowed'] ?? false) === true
                    && $resolvedContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    && $resolvedContext->organizationId() === $selectedId) {
                    return ['state' => 'ready', 'organization_id' => $selectedId];
                }

                return ['state' => 'unavailable', 'organization_id' => 0];
            }
            if (OrganizationSelectionInput::isInvalid($parsed)) {
                return ['state' => 'unavailable', 'organization_id' => 0];
            }
            // Absent sentinel (0/'0'): fall through to enumeration.
        }

        $memberships = DailyOrderReportService::eligibleMembershipsForCurrentUser();
        if ($memberships['state'] !== 'ok') {
            return ['state' => 'unavailable', 'organization_id' => 0];
        }
        $ids = $memberships['ids'];
        if (count($ids) === 1) {
            return ['state' => 'ready', 'organization_id' => (int)$ids[0]];
        }

        return ['state' => $ids === [] ? 'unavailable' : 'required', 'organization_id' => 0];
    }

    /**
     * Organization-scoped snapshot from the shared report definition.
     * Cached per admitted organization only; failures are never cached as
     * zero demand.
     *
     * @return array<string,int|float>|null
     */
    private static function snapshot(int $organizationId): ?array
    {
        static $snapshots = [];
        if (isset($snapshots[$organizationId])) {
            return $snapshots[$organizationId];
        }

        try {
            $summary = DailyOrderReportService::summary($organizationId);
        } catch (\Throwable) {
            return null;
        }

        $snapshot = [
            'total_open' => (int)$summary['total_open'],
            'total_qty' => (float)$summary['total_qty'],
            'total_shortage' => (float)$summary['total_shortage'],
            'due_today' => (int)$summary['due_today'],
            'due_7day' => (int)$summary['due_7day'],
            'low_coverage' => (int)$summary['low_coverage'],
            'full_coverage' => (int)$summary['full_coverage'],
        ];
        $snapshots[$organizationId] = $snapshot;

        return $snapshot;
    }

    private static function organizationLabel(int $organizationId): string
    {
        try {
            $company = OrganizationService::companyById($organizationId);
            $name = trim((string)($company['company_name'] ?? ''));
            if ($name !== '') {
                return $name;
            }
        } catch (\Throwable) {
            // Fall through to the validated id label.
        }

        return '#' . $organizationId;
    }

    private static function queueSharePercent(int|float|string $count, int|float|string $totalOpen): float
    {
        $total = max(0.0, (float)$totalOpen);
        $value = max(0.0, (float)$count);
        if ($total <= 0.0) {
            return 0.0;
        }

        return round(min(100.0, ($value / $total) * 100), 1);
    }
}
