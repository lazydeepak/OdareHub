<?php
declare(strict_types=1);

/**
 * Database-free IPM-025 scoped Part 360 mold projection contract probe.
 */
$root = dirname(__DIR__, 5);
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/PartMoldScopedReadService.php');
$part360 = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/Part360Service.php');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Controllers/ProductsController.php');
$operator = (string)file_get_contents($root . '/apps/Manufacturing/Services/OperatorPartDetailContributionService.php');
$view = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Views/part_360.php');
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/routes.php');
$activation = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php');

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

$check(str_contains($service, 'final class PartMoldScopedReadService'), 'Products-owned scoped mold projection exists');
$check(substr_count($service, 'OrganizationMembershipContext') >= 4, 'scoped reads require opaque organization membership context');
$check(str_contains($service, 'listForProduct(') && str_contains($service, 'findForProduct('), 'projection supports bounded list and canonical identity reads');
$check(substr_count($service, 'm.organization_id = ?') === 2, 'both scoped queries apply authoritative mold ownership predicates');
$check(substr_count($service, 'p.organization_id = ?') === 2, 'both scoped queries apply authoritative Product ownership predicates');
$check(str_contains($service, 'p.id = m.product_id'), 'projection validates canonical Product/mold relationship in SQL');
$check(str_contains($service, 'p.organization_id = m.organization_id'), 'projection joins ownership columns without Product-only inheritance');
$check(!str_contains($service, 'm.*'), 'projection uses an explicit mold field allowlist');
$check(str_contains($service, 'return [];') && str_contains($service, 'return null;'), 'missing or malformed context fails closed without disclosure');
$check(!str_contains($service, 'ProductOrganizationScope::resolve'), 'projection does not resolve raw organization input or duplicate Platform resolver');
$check(!str_contains($service, 'Part360Service::build'), 'projection does not invoke or duplicate full Part 360');
$check(str_contains($service, 'NULL-owned legacy molds never'), 'NULL-owned mold policy is explicit and scoped to this read service');
$check(str_contains($part360, 'PartMoldScopedReadService::listForProduct'), 'Part 360 scoped entry point uses the qualified mold projection');
$check(str_contains($controller, 'Part360Service::buildWithScopedMolds'), 'admin Part 360 integrates the scoped mold entry point');
$check(str_contains($operator, 'Part360Service::buildWithScopedMolds'), 'operator Part 360 integrates the scoped mold entry point');
$check(str_contains($view, '$moldScopeAvailable') && str_contains($view, 'work_entry.form_unavailable'), 'UI distinguishes unavailable scope from an empty mold result');
$check(str_contains($view, 'if ($canEditLeadSections && $moldScopeAvailable)'), 'mold actions are hidden when organization scope is unavailable');
$check(!str_contains($controller, 'PartMoldScopedReadService::listForProduct'), 'controller does not duplicate the scoped SQL boundary');
$check(!str_contains($routes, 'PartMoldScopedReadService'), 'no route or fallback path exposes the internal projection');
$check(str_contains($activation, 'return false;'), 'runtime mold ownership activation remains disabled');
$check(!preg_match('/SELECT\s+\*.*FROM\s+part_molds.*WHERE\s+product_id\s*=\s*\?/is', $service), 'scoped service has no product-only mold fallback query');

echo "IPM-025 Part 360 mold projection contract probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
