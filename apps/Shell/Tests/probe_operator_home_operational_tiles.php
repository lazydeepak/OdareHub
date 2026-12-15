<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-OPS-WORKSPACE-INTEGRATION-01.
 *
 * Asserts the operational home tile contracts in source: dashboard-only
 * collection, assignment + view-permission gating before any owner
 * query, narrow complete COUNT aggregates (never bounded previews
 * labeled as totals, never folio/guest detail for the Hospitality
 * tile), creator+organization Procurement counts over the established
 * open-status definition, confined tile navigation validation, and
 * locale coverage. No database is contacted; authenticated rendering
 * remains deferred qualification.
 */

$root = dirname(__DIR__, 3);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$tilesStart = strpos($composer, 'function buildCommonHomeTiles');
$tilesSegment = $tilesStart === false ? '' : substr($composer, $tilesStart, 9000);
$check(str_contains($tilesSegment, 'if ($isDashboardSurface)'),
    'operational tiles collect only on the dashboard surface');
$check(str_contains($tilesSegment, "in_array('hospitality', \$assignedAppKeys, true)")
    && str_contains($tilesSegment, "AclPolicy::can('hospitality.view'"),
    'Hospitality tile requires assignment and hospitality.view before querying');
$check(str_contains($tilesSegment, 'FrontDeskService::operationalCounts()') && str_contains($tilesSegment, 'HousekeepingService::attentionCount()'),
    'Hospitality tile uses narrow owner-local aggregate reads');
$check(!str_contains($tilesSegment, 'HospitalityBoardAdapter::summary'),
    'home integration never collects the complete Hospitality focus payload');
$check(str_contains($tilesSegment, "in_array('procurement', \$assignedAppKeys, true)")
    && str_contains($tilesSegment, "AclPolicy::can('procurement.view'"),
    'Procurement tile requires assignment and procurement.view before querying');
$check(str_contains($tilesSegment, 'eligibleMembershipsForCurrentUser()')
    && str_contains($tilesSegment, 'ownedOperatorRequestCount($actorEmail, $eligibleId)'),
    'Procurement tile counts only creator-owned requests in eligible organizations');
$check(str_contains($composer, 'buildCommonHomeTiles($tasksFocus, $notificationsFocus, $messagesFocus, $recentActivity, $isDashboardSurface)'),
    'dashboard-surface flag is threaded from content composition');

$frontDesk = (string)file_get_contents($root . '/apps/Hospitality/Services/FrontDeskService.php');
$countsStart = strpos($frontDesk, 'function operationalCounts');
$countsSegment = $countsStart === false ? '' : substr($frontDesk, $countsStart, 1400);
$check(str_contains($countsSegment, 'COUNT(*)') && str_contains($countsSegment, "check_in_date = CURDATE()"),
    'Hospitality arrivals count is a complete aggregate, not a preview slice');
$check(!str_contains($countsSegment, 'guest_label') && !str_contains($countsSegment, 'hosp_folios'),
    'Hospitality home counts retrieve no guest or folio detail');

$housekeeping = (string)file_get_contents($root . '/apps/Hospitality/Services/HousekeepingService.php');
$attentionStart = strpos($housekeeping, 'function attentionCount');
$attentionSegment = $attentionStart === false ? '' : substr($housekeeping, $attentionStart, 900);
$check(str_contains($attentionSegment, 'COUNT(*)') && str_contains($attentionSegment, "room_status = 'active'"),
    'attention count is a complete aggregate over active rooms');

$overview = (string)file_get_contents($root . '/apps/Procurement/Services/ProcurementOverviewService.php');
$countStart = strpos($overview, 'function ownedOperatorRequestCount');
$countSegment = $countStart === false ? '' : substr($overview, $countStart, 1300);
$check(str_contains($countSegment, 'created_by = ? AND organization_id = ?'),
    'Procurement tile count preserves creator and organization predicates');
$check(str_contains($countSegment, "IN ('draft', 'approved')"),
    'Procurement open definition reuses the established draft+approved statuses');
$check(str_contains($countSegment, 'readReadiness()'),
    'Procurement count gates on storage readiness without initialization');

$dashboardView = (string)file_get_contents($root . '/apps/Shell/Views/operator/dashboard.php');
$check(str_contains($composer, 'confinedDestinationIsAuthorized('),
    'tile destinations pass through the shared confined-navigation authority');
$check(str_contains($composer, '$identityBound') && str_contains($composer, "in_array(\$profile, ['worker', 'leader', 'read_only'], true)"),
    'operational collection requires authenticated identity parity and a rendering-eligible profile');
$check(!str_contains($dashboardView, "str_starts_with(\$tileUrl, '/u/')"),
    'view no longer applies its own incomplete URL validation');
$check(!str_contains($dashboardView, 'OPERATOR_FOCUS_PAYLOAD') && !str_contains($dashboardView, '/apps/'),
    'dashboard view renders no administrative destinations');

$keys = [
    'operator.home.hospitality.label', 'operator.home.hospitality.arrivals_subtitle',
    'operator.home.hospitality.inhouse', 'operator.home.hospitality.attention',
    'operator.home.procurement.label', 'operator.home.procurement.subtitle', 'operator.home.procurement.subtitle_multi',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($keys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' home tile locale defines every label');
}

echo sprintf("Operational home tiles: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
