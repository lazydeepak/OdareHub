<?php
declare(strict_types=1);

/**
 * Database-free IPM-033 process configuration and calculation probe.
 */
$root = dirname(__DIR__, 5);
$servicePath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProcessConfigurationCalculator.php';
$migrationPath = $root . '/apps/Manufacturing/modules/InjectionMolding/migrations/003_revision_process_configuration.sql';
$service = (string)file_get_contents($servicePath);
$migration = (string)file_get_contents($migrationPath);
require_once $servicePath;

use Plugins\InjectionMolding\Services\MoldProcessConfigurationCalculator;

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

$revision = [
    'cavity_count' => 8,
    'effective_cavity_count' => 6,
    'cycle_time_sec' => '12.5',
    'setup_duration_sec' => '300',
    'mold_changeover_duration_sec' => '600',
    'expected_process_loss_pct' => '2.5',
    'part_weight_g' => '20.0000',
    'runner_sprue_weight_g' => '8.0000',
];
$summary = MoldProcessConfigurationCalculator::summarize($revision);
$calculation = MoldProcessConfigurationCalculator::calculate($revision, '2', '1000');

$check(
    str_contains($migration, 'effective_cavity_count')
        && str_contains($migration, 'expected_process_loss_pct')
        && str_contains($migration, 'runner_sprue_weight_g'),
    'migration adds only revision-owned process engineering fields'
);
$check(
    !str_contains($service, 'DB::')
        && !str_contains($service, 'machines')
        && !str_contains($service, 'part_machine_map'),
    'calculator is pure and does not read machine or eligibility persistence'
);
$check(
    ($summary['status'] ?? '') === 'calculable'
        && abs((float)($summary['theoretical_output_per_hour'] ?? 0) - 1728.0) < 0.0001,
    'theoretical hourly output uses effective cavities and cycle time'
);
$check(
    ($calculation['required_cycles'] ?? null) === 167,
    'required cycles round upward for the good-part target'
);
$check(
    abs((float)($calculation['theoretical_output'] ?? 0) - 3456.0) < 0.0001,
    'duration calculation returns theoretical output only'
);
$check(
    abs((float)($calculation['gross_material_kg'] ?? 0) - 21.9104) < 0.0001,
    'gross material calculation includes runner weight and explicit loss allowance'
);
$check(
    ($calculation['status'] ?? '') === 'calculated'
        && !in_array('guaranteed_yield', (array)($calculation['reasons'] ?? []), true),
    'calculation does not imply guaranteed yield or capacity'
);
$check(
    MoldProcessConfigurationCalculator::summarize([
        'cavity_count' => 8,
        'effective_cavity_count' => null,
        'cycle_time_sec' => '12.5',
    ])['status'] === 'incomplete',
    'missing effective cavity count remains incomplete'
);
$check(
    MoldProcessConfigurationCalculator::calculate($revision, null, null)['theoretical_output'] === null,
    'no duration is silently invented'
);
$check(
    MoldProcessConfigurationCalculator::calculate($revision, '0', '1000')['theoretical_output'] === null,
    'zero duration is not treated as a valid production duration'
);
$check(
    MoldProcessConfigurationCalculator::summarize([
        'cavity_count' => 8,
        'effective_cavity_count' => 9,
        'cycle_time_sec' => '12.5',
    ])['status'] === 'calculable',
    'calculator remains data-pure and leaves relationship validation to mutation boundary'
);
$check(
    MoldProcessConfigurationCalculator::calculate([
        'effective_cavity_count' => 6,
        'cycle_time_sec' => '12.5',
    ], '2', '1000')['gross_material_kg'] === null,
    'missing material weights do not produce a material requirement'
);
$check(
    MoldProcessConfigurationCalculator::calculate([
        'effective_cavity_count' => 6,
        'cycle_time_sec' => '12.5',
    ], '2', '1000')['required_cycles'] === 167,
    'material calculation is independent from cycle count calculation'
);
$check(
    MoldProcessConfigurationCalculator::calculate($revision, '2', '1000')['gross_material_kg'] !== null,
    'material requirement is available only with explicit material weights'
);
$check(
    str_contains($service, 'excludes_utilization_downtime_and_machine_availability')
        && str_contains($service, 'expected_process_loss_is_an_explicit_allowance'),
    'calculation assumptions explicitly exclude operational commitments'
);
$check(
    str_contains($migration, 'chk_ipm_revision_effective_cavity_bound')
        && str_contains($migration, 'chk_ipm_revision_process_loss_range'),
    'migration constrains cavity relationship and loss range'
);
$check(
    preg_match('/public static function calculate\(/', $service) === 1
        && preg_match('/public static function summarize\(/', $service) === 1,
    'calculator exposes separate summary and requested-target calculation seams'
);

echo "IPM-033 process configuration probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
