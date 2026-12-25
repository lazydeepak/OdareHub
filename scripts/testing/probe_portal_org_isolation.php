<?php
declare(strict_types=1);

/**
 * Database-free structural regression for P1 demand organization isolation.
 * No database, session or application bootstrap: service-source checks only.
 * Behavioral two-organization qualification requires governed disposable DB
 * authorization (pending) and is intentionally not executed here.
 */

$root = dirname(__DIR__, 2);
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

$source = (string)file_get_contents($root . '/apps/Manufacturing/Services/DemandExecutionService.php');
$segment = static function (string $from, string $to) use ($source): string {
    $start = strpos($source, $from);
    $end = $to === '' ? strlen($source) : strpos($source, $to, $start === false ? 0 : $start);
    if ($start === false) {
        return '';
    }
    return substr($source, $start, ($end === false ? strlen($source) : $end) - $start);
};

$qc = $segment('function qcDemandRows', 'function assemblyDemandRows');
$assembly = $segment('function assemblyDemandRows', 'function pressureSummary');
$sum = $segment('function sumDemandByType', 'function qcPassQty');
$productionMap = $segment('function productionDemandMapByDate', 'function qcDemandRows');

$check(str_contains($source, 'ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser()'),
    'admission uses the established membership contract');
$check(str_contains($source, "=== 'ok'") && str_contains($source, "' AND 1=0'"),
    'non-ok or empty admission fails closed to zero rows');
$check(str_contains($source, 'array_fill(0, count($ids)'),
    'organization ids are parameterized placeholders');
$check(!str_contains($source, 'self::$admittedOrganizationIds')
    && !str_contains($source, 'private static ?array $admittedOrganizationIds'),
    'no cross-actor admission cache (resolved fresh per call)');
$check(!str_contains($source, 'indexOrganizationPredicate'),
    'legacy-fallback predicate is not reused');

$check(str_contains($qc, 'admittedOrganizationPredicate()'), 'qcDemandRows enforces organization admission');
$check(str_contains($assembly, 'admittedOrganizationPredicate()'), 'assemblyDemandRows enforces organization admission');
$check(str_contains($sum, 'admittedOrganizationPredicate()')
    && str_contains($sum, 'INNER JOIN products p ON p.id=d.product_id'),
    'sumDemandByType joins products and enforces admission (aggregates cannot bypass)');

$check(str_contains($qc, "d.demand_type='qc'") && str_contains($qc, 'd.demand_date >= ?') && str_contains($qc, 'd.demand_date <= ?'),
    'qc date/type semantics preserved');
$check(str_contains($assembly, "d.demand_type='assembly'") && str_contains($assembly, 'd.demand_date >= ?') && str_contains($assembly, 'd.demand_date <= ?'),
    'assembly date/type semantics preserved');
$check(str_contains($sum, "d.status='approved'") && str_contains($sum, "d.status<>'approved'")
    && str_contains($sum, 'd.demand_date >= ?') && str_contains($sum, 'd.demand_date <= ?'),
    'aggregate status/date semantics preserved');

$check(!str_contains($productionMap, 'admittedOrganizationPredicate'),
    'out-of-scope productionDemandMapByDate unchanged');
$check(str_contains($source, ".organization_id IN ('"),
    'predicate matches on product organization ownership');

$pressure = $segment('function pressureSummary', 'function sumDemandByType');
$check(substr_count($pressure, 'INNER JOIN products p ON p.id=de.product_id') === 3,
    'all three dispatch aggregates join product ownership');
$check(substr_count($pressure, '$dispatchOrgPredicate[' . "'sql']") === 3
    && substr_count($pressure, '$dispatchOrgPredicate[' . "'params']") === 3,
    'all three dispatch aggregates apply the admission predicate with its params');
$check(str_contains($pressure, "IN ('ready','prepared')")
    && str_contains($pressure, "IN ('draft')")
    && str_contains($pressure, "de.source_type='third_party'"),
    'dispatch status/source-type semantics preserved');

echo sprintf("P1 demand organization isolation: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
