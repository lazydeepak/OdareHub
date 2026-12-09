<?php
declare(strict_types=1);

/**
 * Database-free IPM-031 workspace contract probe.
 *
 * This probe verifies source-level boundaries only. Authenticated rendering
 * and lifecycle execution remain governed by the disposable acceptance path.
 */
$root = dirname(__DIR__, 5);
$module = $root . '/apps/Manufacturing/modules/InjectionMolding';
$read = (string)file_get_contents($module . '/Services/MoldRevisionReadService.php');
$compatibility = (string)file_get_contents($module . '/Services/MoldMachineCompatibilityAssessmentService.php');
$controller = (string)file_get_contents($module . '/Controllers/MoldRevisionController.php');
$view = (string)file_get_contents($module . '/Views/index.php');
$routes = (string)file_get_contents($module . '/routes.php');
$navigation = (string)file_get_contents($root . '/apps/Manufacturing/navigation.php');
$admission = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php');

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
    } else {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$check(str_contains($read, 'public static function listMoldPage(')
    && str_contains($read, 'public static function findMold(')
    && str_contains($read, 'public static function listForMold('), 'workspace read seam exposes bounded mold and revision reads');
$check(str_contains($read, 'INNER JOIN products p')
    && str_contains($read, 'm.organization_id=?')
    && str_contains($read, 'p.organization_id=?'), 'mold and Product reads require matching organization ownership');
$check(str_contains($read, 'LIMIT ? OFFSET ?')
    && str_contains($read, 'count($rows) > $limit')
    && !str_contains($read, 'COUNT(*)'), 'mold and revision pages use bounded extra-row pagination without global counts');
$check(str_contains($read, 'm.mold_code LIKE ?')
    && str_contains($read, 'p.parts_number LIKE ?')
    && str_contains($read, 'likeTerm'), 'search is parameterized across canonical mold and Product identity');
$check(str_contains($read, "['draft', 'released', 'superseded', 'archived']")
    && str_contains($read, 'normalizeStatus'), 'revision status filter is allowlisted');
$check(str_contains($controller, 'listMoldPage($context, $query, 50, $offset)')
    && str_contains($controller, 'findMold($moldId, $context)')
    && str_contains($controller, 'listForMold('), 'controller composes the existing scoped read seam');
$check(str_contains($controller, 'queryText(')
    && str_contains($controller, 'statusFilter(')
    && str_contains($controller, 'nonNegativeInt('), 'controller strictly normalizes search, status, and offsets');
$check(str_contains($controller, "'read_error' => \$readError")
    && str_contains($controller, 'module.injection_molding.read_unavailable'), 'database read failure becomes a localized unavailable state');
$check(str_contains($view, 'name="q"')
    && str_contains($view, 'name="status"')
    && str_contains($view, 'moldPageUrl')
    && str_contains($view, 'revisionPageUrl'), 'workspace provides search, filtering, and pagination controls');
$check(str_contains($view, 'product_parts_name')
    && str_contains($view, '/apps/manufacturing/products/360')
    && str_contains($view, 'organization_id='), 'workspace links to the existing scoped Product / Part 360 surface');
$check(str_contains($view, 'current_release')
    && str_contains($view, 'no_release_evidence')
    && str_contains($view, 'released_at'), 'current release and genuine release evidence are distinguished');
$check(str_contains($view, 'if ($rowStatus === \'draft\' && $mutationEnabled)')
    && str_contains($view, 'if (!$mutationEnabled)')
    && str_contains($view, 'read_only_workspace'), 'mutation UI follows the disabled runtime gate and explains unavailability');
$check((bool)preg_match('/public static function isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $admission)
    && str_contains($controller, 'MoldRevisionMutationService::isRuntimeMutationEnabled()'), 'committed runtime mutation activation remains literally disabled');
$check(str_contains($view, 'release_confirm')
    && str_contains($view, 'archive_confirm')
    && str_contains($view, 'type="submit"'), 'consequential lifecycle forms retain confirmation and CSRF conventions');
$check(str_contains($compatibility, 'workspaceSummary(')
    && str_contains($compatibility, 'unavailable_without_shared_catalog_authority')
    && str_contains($compatibility, 'not_engineering_compatibility_evidence'), 'IPM-032 compatibility summary fails closed at the unresolved global-catalog boundary');
$check(str_contains($controller, 'MoldMachineCompatibilityAssessmentService::workspaceSummary')
    && str_contains($controller, "'compatibility' => \$compatibility"), 'controller composes compatibility summary without replacing the revision read seam');
$check(str_contains($view, 'compatibility_title')
    && str_contains($view, 'compatibility_unresolved')
    && str_contains($view, '/machines')
    && str_contains($view, '/part-machine-map'), 'workspace exposes engineering requirements and canonical machine navigation without duplicate masters');
$check(!preg_match('/<form[^>]+(?:compatibility|machine|part-machine)/i', $view), 'IPM-032 workspace adds no compatibility or machine mutation form');
$check(str_contains($routes, "/apps/manufacturing/injection-molding/revisions")
    && substr_count($routes, "Auth::requireCsrf") >= 4, 'canonical workspace and lifecycle routes retain app and CSRF boundaries');
$check(str_contains($navigation, "'key' => 'injection_molding_revisions'")
    && str_contains($navigation, "'url' => '/apps/manufacturing/injection-molding/revisions'")
    && str_contains($navigation, "'visible_if' => 'manufacturing.view'"), 'Manufacturing navigation exposes the canonical workspace entry');

echo "IPM-031 workspace contract probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
