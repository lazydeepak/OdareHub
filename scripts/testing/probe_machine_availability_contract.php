<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Machine Availability evidence
 * integration into the Machine Leader workspace.
 *
 * Asserts: reuse of MachineAvailabilityReadService (no parallel
 * calculator), operator-surface-only bounded enrichment from scoped row
 * machine identities, organization-context caching, fail-closed
 * unresolved semantics, badge rendering with state/reason/observation,
 * additive service column, and absence of safety/ready claims or
 * mutations. No database is contacted; runtime row-level qualification
 * remains pending consolidated Owner authorization.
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

$service = $read('apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php');
$check(str_contains($service, "'safety_certified' => false"), 'availability service never certifies safety');
$check(str_contains($service, "'operational_evidence_only'"), 'availability semantics labeled evidence-only');

$adapter = $read('apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php');
$check(str_contains($adapter, 'MachineAvailabilityReadService::forOrganization('), 'adapter reuses established availability read service');
$check(str_contains($adapter, "if (\$surface !== 'display')"), 'availability enrichment limited to operator surface (display unchanged)');
$check(str_contains($adapter, 'array_slice($machineIds, 0, 60, true)'), 'availability lookups bounded to 60 distinct machines');
$check(str_contains($adapter, 'ProductOrganizationScope::resolve('), 'organization context resolved per distinct organization (cached)');
$check(str_contains($adapter, "'machine_availability' => []"), 'availability defaults empty (fail-closed shape)');
$check(str_contains($adapter, "machine_organization_id"), 'organization identity comes from scoped row data (no extra lookup)');

$leaderService = $read('apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php');
$check(str_contains($leaderService, 'AS machine_organization_id'), 'plan rows carry machine organization identity additively');

$view = $read('apps/Manufacturing/Views/operator/machines.php');
$check(str_contains($view, '$mchAvailabilityBadge'), 'view renders availability badge helper');
$check(substr_count($view, '$mchAvailabilityBadge(') >= 5, 'badges shown in queue tables and exceptions');
$check(str_contains($view, 'operator.machines.availability.'), 'availability labels localized by state');
$check(!str_contains($view, 'safety') && !str_contains($view, 'Safe to operate'), 'no safety certification language in view');
$check(!str_contains($view, 'machine_availability') || str_contains($view, '$mchAvailability'), 'availability data only from adapter map');

$all = $adapter . $view;
$check(!preg_match('/UPDATE machines|INSERT INTO machines|DELETE FROM machines/', $all), 'no machine mutation introduced');

$lang = $read('apps/Shell/Resources/lang/en.php');
foreach (['available', 'unavailable', 'unresolved'] as $state) {
    $check(str_contains($lang, "'operator.machines.availability.{$state}'"), 'lang en defines availability.' . $state);
}

echo sprintf("Machine availability contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
