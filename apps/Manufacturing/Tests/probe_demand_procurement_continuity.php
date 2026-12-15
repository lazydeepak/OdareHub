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

$candidate = static fn(int $id, ?int $org, int $product): array => [
    'id' => $id, 'request_ref' => 'REQ-' . $id, 'organization_id' => $org,
    'product_id' => $product, 'requested_qty' => '10.00', 'needed_date' => '2026-12-20',
    'request_status' => 'approved',
];

// --- Pure classification (actual function) ---
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21)], 21, 5, [5]);
$check($result['state'] === 'exact' && count($result['requests']) === 1,
    'single parity-valid authorized request is exact');
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21), $candidate(2, 5, 21)], 21, 5, [5]);
$check($result['state'] === 'multiple' && count($result['requests']) === 2,
    'multiple authorized exact requests are reported as ambiguity, never collapsed');
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 22)], 21, 5, [5]);
$check($result['state'] === 'incomplete' && count($result['requests']) === 1,
    'authorized request with Product mismatch is incomplete evidence');
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 9, 21)], 21, 5, [5]);
$check($result['state'] === 'no_admitted_match' && $result['requests'] === [],
    'unauthorized-only candidates disclose nothing and prove no global absence');
$result = ProcurementOverviewService::classifyDemandLink([], 21, 5, [5]);
$check($result['state'] === 'not_intaken',
    'zero candidates establishes absence of any intake relationship');
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, 5, 21)], 21, null, [5]);
$check($result['state'] === 'incomplete',
    'missing Product organization can never produce exact parity');
$result = ProcurementOverviewService::classifyDemandLink([$candidate(1, null, 21)], 21, 5, [5]);
$check($result['state'] === 'no_admitted_match',
    'NULL-organization requests are never admitted evidence');

// --- Ownership and admission contracts (source) ---
$service = (string)file_get_contents($root . '/apps/Procurement/Services/ProcurementOverviewService.php');
$linksStart = strpos($service, 'function purchasingLinksForManufacturingDemands');
$linksSegment = $linksStart === false ? '' : substr($service, $linksStart, 5200);
$check(str_contains($linksSegment, "AclPolicy::can('procurement.view'") && str_contains($linksSegment, "moduleAccessible(\$user, 'requests')"),
    'purchasing disclosure requires procurement.view and Requests module access');
$viewCheckPos = strpos($linksSegment, "moduleAccessible(\$user, 'requests')");
$queryPos = strpos($linksSegment, 'FROM procurement_requests');
$check($viewCheckPos !== false && $queryPos !== false && $viewCheckPos < $queryPos,
    'purchasing authority is established before any purchasing query');
$check(!str_contains($linksSegment, 'ensureSchema'),
    'purchasing link preparation performs no schema initialization');
$check(str_contains($linksSegment, "source_app = 'manufacturing'") && str_contains($linksSegment, "source_ref_type = 'mfg_procurement_demands'"),
    'relationship anchor requires exact persisted source attribution');
$check(str_contains($linksSegment, 'readReadiness()'),
    'purchasing preparation gates on storage readiness');

$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/DemandDashboardController.php');
$check(str_contains($controller, 'purchasingLinksForManufacturingDemands('),
    'Manufacturing controller composes Procurement-owned link evidence');
$check(str_contains($controller, 'ProductOrganizationScope::resolve'),
    'demand preview admission uses established Product organization membership');
$check(str_contains($controller, 'LIMIT 100') && str_contains($controller, 'array_slice($admittedRows, 0, 25)'),
    'preview bound applies after admission at demand grain');

$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/demand/dashboard.php');
$check(str_contains($view, '/apps/procurement/report?organization_id=') && str_contains($view, 'trace_request_ref='),
    'admitted relationships navigate to the existing Procurement trace');
$check(!str_contains($view, 'DB::'),
    'demand view renders prepared evidence without executing SQL');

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
    ] as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' demand procurement locale defines every label');
}

echo sprintf("Demand procurement continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
