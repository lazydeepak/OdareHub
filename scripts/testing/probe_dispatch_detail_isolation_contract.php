<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Dispatch bundle-detail
 * isolation: the /u/dispatch/detail destination must revalidate the
 * requested bundle against the current actor (membership predicate via
 * line-product ownership) instead of trusting bundle_id enumeration.
 * Lines are filtered to admitted products only; unresolved actor yields
 * the not-found state. No database is contacted; runtime row-level
 * qualification remains pending consolidated Owner authorization.
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');

$start = strpos($composer, 'function buildDispatchDetailFocusData');
$end = $start !== false ? strpos($composer, 'function buildCoverageFocusData', $start) : false;
$detail = ($start !== false && $end !== false) ? substr($composer, $start, $end - $start) : '';

$check($detail !== '', 'dispatch detail builder located');
$check(str_contains($detail, 'eligibleMembershipsForUserId'), 'detail resolves actor memberships');
$check(str_contains($detail, 'indexOrganizationPredicate'), 'detail uses established organization predicate');
$check(str_contains($detail, 'EXISTS (SELECT 1 FROM mfg_dispatch_bundle_lines bl'), 'header admission requires an admitted line product');
$check(str_contains($detail, "AND {\$bundleAdmissionSql}"), 'header query carries admission predicate');
$check(str_contains($detail, "AND {\$linePredicate['sql']}"), 'line query filtered to admitted products');
$check(str_contains($detail, 'if ($admission !== null)'), 'unresolved actor yields no detail (fail-closed not-found state)');
$check(!str_contains($detail, "WHERE h.id = ?\n                     LIMIT 1"), 'unguarded header-by-id query removed');
$check(!str_contains($detail, "WHERE l.bundle_id = ?\n                     ORDER BY"), 'unguarded lines-by-bundle query removed');

echo sprintf("Dispatch detail isolation contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
