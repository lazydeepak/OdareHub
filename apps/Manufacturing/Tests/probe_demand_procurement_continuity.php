<?php

declare(strict_types=1);

/**
 * Database-free probe for OH-OPS-BUSINESS-CONTINUITY-01.
 *
 * Exercises the actual pure demand-link classification (exact,
 * multiple, incomplete, no-admitted-match, not-intaken semantics),
 * then asserts the ownership boundaries: Manufacturing owns demand
 * selection/admission, Procurement owns purchasing disclosure behind
 * view+module+membership gates computed before any purchasing query,
 * preview bounds are applied after admission at demand grain, and
 * navigation targets the existing Procurement trace without granting
 * access. No database is contacted; Decision E is unchanged.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Procurement/Services/ProcurementOverviewService.php';

use Apps\Procurement\Services\ProcurementOverviewService;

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

$candidate = static fn (int $id, ?int $org, int $product): array => [
    'id' => $id, 'request_ref' => 'REQ-' . $id, 'organization_id' => $org,
    'product_id' => $product, 'requested_qty' => '10.00', 'needed_date' => '2026-12-20',
    'request_status' => 'approved',
];

// --- Pure classification (actual function) ---
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21)], 21, 5, [5]);
$check(
    $result['state'] === 'exact' && count($result['requests']) === 1,
    'single parity-valid authorized request is exact'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21), $candidate(2, 5, 21)], 21, 5, [5]);
$check(
    $result['state'] === 'multiple' && count($result['requests']) === 2,
    'multiple authorized exact requests are reported as ambiguity, never collapsed'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 22)], 21, 5, [5]);
$check(
    $result['state'] === 'incomplete' && count($result['requests']) === 1,
    'authorized request with Product mismatch is incomplete evidence'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 9, 21)], 21, 5, [5]);
$check(
    $result['state'] === 'no_admitted_match' && $result['requests'] === [],
    'unauthorized-only candidates disclose nothing and prove no global absence'
);
$result = ProcurementOverviewService::classifyDemandLink([], 21, 5, [5]);
$check(
    $result['state'] === 'no_admitted_match',
    'absence within the authorized population is uniform — no global not-intaken claim'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21), $candidate(2, 5, 99)], 21, 5, [5]);
$check(
    $result['state'] === 'mixed' && count($result['requests']) === 2
    && ($result['requests'][0]['exact'] ?? null) === true && ($result['requests'][1]['exact'] ?? null) === false,
    'mixed exact and inconsistent admitted evidence stays distinguishable'
);
$many = [];
for ($i = 1; $i <= 6; $i++) {
    $many[] = $candidate($i, 5, 21);
}
$result = ProcurementOverviewService::classifyDemandLink($many, 21, 5, [5]);
$check(
    $result['state'] === 'multiple' && count($result['requests']) === 5
    && $result['authorized_count'] === 6 && $result['requests_truncated'] === true,
    'relationship disclosure is bounded with explicit count and truncation'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21)], 21, null, [5]);
$check(
    $result['state'] === 'incomplete',
    'missing Product organization can never produce exact parity'
);
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, null, 21)], 21, 5, [5]);
$check(
    $result['state'] === 'no_admitted_match',
    'NULL-organization requests are never admitted evidence'
);

// --- Ownership and admission contracts (source) ---
$service = (string)file_get_contents($root . '/apps/Procurement/Services/ProcurementOverviewService.php');
$linksStart = strpos($service, 'function purchasingLinksForManufacturingDemands');
$linksSegment = $linksStart === false ? '' : substr($service, $linksStart, 12000);
$check(
    str_contains($linksSegment, "AclPolicy::can('procurement.view'") && str_contains($linksSegment, "moduleAccessible(\$user, 'requests')"),
    'purchasing disclosure requires procurement.view and Requests module access'
);
$viewCheckPos = strpos($linksSegment, "moduleAccessible(\$user, 'requests')");
$queryPos = strpos($linksSegment, 'FROM procurement_requests');
$check(
    $viewCheckPos !== false && $queryPos !== false && $viewCheckPos < $queryPos,
    'purchasing authority is established before any purchasing query'
);
$check(
    !str_contains($linksSegment, 'ensureSchema'),
    'purchasing link preparation performs no schema initialization'
);
$check(
    str_contains($linksSegment, "source_app = 'manufacturing'") && str_contains($linksSegment, "source_ref_type = 'mfg_procurement_demands'"),
    'relationship anchor requires exact persisted source attribution'
);
$check(
    str_contains($linksSegment, 'readReadiness()'),
    'purchasing preparation gates on storage readiness'
);

$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/DemandDashboardController.php');
$check(
    str_contains($controller, 'purchasingLinksForManufacturingDemands('),
    'Manufacturing controller composes Procurement-owned link evidence'
);
$check(
    str_contains($controller, 'ProductOrganizationScope::resolve'),
    'demand preview admission uses established Product organization membership'
);
$check(
    str_contains($controller, 'LIMIT 200') && str_contains($controller, 'array_slice($admittedRows, 0, 25)'),
    'preview bound applies after admission at demand grain'
);

$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/demand/dashboard.php');
$check(
    str_contains($view, '/apps/procurement/report?organization_id=') && str_contains($view, 'trace_request_ref='),
    'admitted relationships navigate to the existing Procurement trace'
);
$check(
    !str_contains($view, 'DB::'),
    'demand view renders prepared evidence without executing SQL'
);

foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ([
        'mfg.demand.procurement_title', 'mfg.demand.procurement_note', 'mfg.demand.procurement_demand_col',
        'mfg.demand.procurement_status_col', 'mfg.demand.procurement_purchasing_col',
        'mfg.demand.procurement_unavailable', 'mfg.demand.procurement_empty', 'mfg.demand.procurement_truncated',
        'mfg.demand.procurement_legacy_org', 'mfg.demand.procurement_state_multiple',
        'mfg.demand.procurement_state_incomplete', 'mfg.demand.procurement_state_no_admitted_match',
        'mfg.demand.procurement_state_not_intaken', 'mfg.demand.procurement_state_not_authorized',
        'mfg.demand.procurement_state_mixed',
    ] as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' demand procurement locale defines every label');
}

$enumPos = strpos($linksSegment, 'eligibleMembershipsForCurrentUser()');
$queryPos2 = strpos($linksSegment, 'FROM procurement_requests');
$check(
    $enumPos !== false && $queryPos2 !== false && $enumPos < $queryPos2,
    'eligible organizations are established before any purchasing query'
);
$check(
    str_contains($linksSegment, 'organization_id IN ({$organizationPlaceholders})'),
    'purchasing query is restricted to the admitted organization population'
);
$check(
    str_contains($linksSegment, "preg_match('/^[1-9][0-9]*$/D', \$sourceRefId)"),
    'source references require canonical exact identity, never lossy casts'
);
$check(
    str_contains($linksSegment, "(int)(\$authUser['id'] ?? 0) !== (int)\$user['id']"),
    'membership identity is bound to the authenticated actor'
);
$check(
    str_contains($controller, 'demandModuleAuthorized') && str_contains($controller, "canAccessModule(\$user, 'demands')"),
    'demand preview requires established demand-module admission'
);
$check(
    str_contains($controller, 'INNER JOIN products') && str_contains($controller, 'p.organization_id IS NOT NULL'),
    'preview query requires existing Product records with persisted organization'
);
// --- Membership failure kinds + final closeout contracts ---
require_once $root . '/apps/Catalog/Services/ProductOrganizationScope.php';
use Apps\Catalog\Services\ProductOrganizationScope;

$check(
    ProductOrganizationScope::membershipFailureKind(['allowed' => true, 'context' => new stdClass()]) === 'resolved',
    'resolved membership outcome is distinguished'
);
$check(
    ProductOrganizationScope::membershipFailureKind(['allowed' => false, 'reason_code' => 'organization_not_member', 'status' => 'organization_not_member']) === 'not_member',
    'ordinary non-membership is distinguished from evidence failure'
);
foreach (['malformed_evidence', 'organization_evidence_malformed', 'organization_evidence_contradictory', 'organization_context_unavailable', 'membership_evidence_unavailable', 'duplicate_active_membership'] as $failureReason) {
    $check(
        ProductOrganizationScope::membershipFailureKind(['allowed' => false, 'reason_code' => $failureReason, 'status' => $failureReason]) === 'unavailable',
        'non-throwing resolver failure ' . $failureReason . ' is unavailable evidence'
    );
}
$check(
    str_contains($linksSegment, 'ROW_NUMBER() OVER (PARTITION BY r.source_ref_id'),
    'detail preview is bounded per demand at the query boundary'
);
$check(
    str_contains($controller, 'demandModuleAuthorized') && str_contains($controller, "canAccessModule(\$user, 'demands')"),
    'preview establishes demand-module admission before querying'
);
$check(
    str_contains($controller, 'membershipFailureKind'),
    'preview distinguishes unavailable membership evidence from non-membership'
);
$check(
    !str_contains($view, 'not_intaken'),
    'obsolete not-intaken presentation branch is removed'
);
$check(substr_count($view, 'requests_truncated') >= 1,
    'relationship truncation is disclosed consistently');

echo sprintf("Demand procurement continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
