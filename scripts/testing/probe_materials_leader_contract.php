<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for the Materials Leader slice:
 * disclosure-classified visibility (master-level containment retained,
 * global-pool labeling, on-page material navigation, empty states) and
 * the machine-organization correction.
 *
 * Asserts replenishment ORDER DETAIL fields stay unrendered in /u
 * (admin-gated canManage surface), already-visible stock/reserved/net
 * quantities remain, global-pool wording is present, and no mutation
 * actions were introduced. No database is contacted; runtime row-level
 * qualification remains pending consolidated Owner authorization.
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;
    return is_file($file) ? (string)file_get_contents($file) : '';
};

$view = $read('apps/Manufacturing/Views/operator/materials.php');
$check(str_contains($view, 'operator.materials.global_pool_note'), 'global-pool meaning labeled on page');
$check(str_contains($view, 'operator.materials.critical.empty'), 'critical shortage empty state localized');
$check(str_contains($view, 'operator.materials.low_stock.empty'), 'low-stock empty state localized');
$check(str_contains($view, '#mat-stock-'), 'critical rows navigate on-page to admitted stock context by material identity');
$check(str_contains($view, "'reserved_qty'") && str_contains($view, "'net_qty'"), 'already-visible reserved/net quantities retained (no new formula)');
foreach (['order_reference', 'order_ref', 'expected_date', 'expected_delivery_date', 'outstanding_qty'] as $blockedField) {
    $check(!str_contains($view, $blockedField), 'replenishment order field not rendered in /u: ' . $blockedField);
}
$check(!str_contains($view, '/materials/orders') && !str_contains($view, 'materials/stock'), 'no links into admin materials mutation surfaces');

$adapter = $read('apps/Manufacturing/Services/OperatorLayerAdapters/MaterialsAdapter.php');
$check(str_contains($adapter, 'part_material_map'), 'master-level mapped-product containment predicate retained');
$check(str_contains($adapter, 'public static function getData(?array $user = null): array'), 'adapter remains actor-parameterized fail-closed');

$leaderService = $read('apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php');
$check(str_contains($leaderService, 'm.organization_id AS machine_organization_id'), 'machine organization identity is authoritative machine org (no plan-org substitution)');
$check(!str_contains($leaderService, 'COALESCE(pp.organization_id, m.organization_id)'), 'plan/machine organization COALESCE removed (no inferred substitute)');

$access = $read('apps/Manufacturing/modules/MaterialManagement/Services/MaterialAccessService.php');
$check(str_contains($access, "self::canManage()"), 'admin orders surface remains canManage-gated (classification basis)');

$lang = $read('apps/Shell/Resources/lang/en.php');
$check(str_contains($lang, "'operator.materials.global_pool_note'"), 'lang en defines global_pool_note');

$check(str_contains($adapter, 'projectedRequirementsByMaterial'), 'projected requirements computed in adapter from admitted plans');
$check(str_contains($adapter, "LOWER(COALESCE(pp.approval_status, 'draft')) = 'approved'"), 'approval eligibility mirrors productionPlanDemandRows contract');
$check(str_contains($adapter, "INTERVAL 30 DAY"), '30-day plan window mirrors authoritative demand rows');
$check(str_contains($adapter, "(1 + COALESCE(pm.scrap_pct, 0) / 100)"), 'existing usage/scrap formula reused');
$check(str_contains($adapter, 'LIMIT 1'), 'one mapped row per plan+material (no multiplication via overlapping windows)');
$check(str_contains($view, 'operator.materials.col.projected_requirement'), 'projected requirement rendered with explicit label');
$reqStart = strpos($adapter, 'function projectedRequirementsByMaterial');
$reqSegment = $reqStart !== false ? substr($adapter, $reqStart) : '';
$check($reqSegment !== '' && !str_contains($reqSegment, 'material_orders'), 'no replenishment/order quantities pulled into requirement computation');

// Mapping-selection comparison (deterministic, source-level): the
// authoritative service joins ALL effective mappings; the adapter picks
// exactly one per plan+material. Canonical schema enforces at most one
// mapping row per (product, material) pair, so both agree on valid data;
// they diverge only on anomalous overlapping rows (service multiplies,
// adapter does not).
$mmService = $read('apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php');
$schemaSvc = $read('apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php');
$check(str_contains($schemaSvc, 'UNIQUE KEY uniq_product_material_pair (product_id, material_id)'), 'schema enforces one mapping row per product+material pair');
$check(str_contains($mmService, 'INNER JOIN part_material_map pm ON pm.product_id = pp.product_id'), 'authoritative demand query joins all effective mappings (no dedupe)');
$check(str_contains($adapter, 'ORDER BY COALESCE(pm2.is_primary, 0) DESC, pm2.sequence_no ASC, pm2.effective_from DESC, pm2.id DESC'), 'adapter precedence matches mapping read order (primary, sequence, effective-from)');
$check(str_contains($adapter, 'LIMIT 1'), 'adapter selects exactly one mapping per plan+material');

echo sprintf("Materials leader contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
