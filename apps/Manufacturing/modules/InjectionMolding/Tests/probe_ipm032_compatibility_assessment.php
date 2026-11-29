<?php
declare(strict_types=1);

/**
 * Database-free IPM-032 compatibility assessment probe.
 *
 * The assessment is pure and receives explicit snapshots. It does not load
 * application bootstrap, connect to a database, or execute SQL.
 */
$root = dirname(__DIR__, 5);
$servicePath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityAssessmentService.php';
$service = (string)file_get_contents($servicePath);
require_once $servicePath;

use Plugins\InjectionMolding\Services\MoldMachineCompatibilityAssessmentService;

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

$completeRevision = [
    'status' => 'released',
    'min_clamp_ton_required' => 100,
    'min_shot_g_required' => 80,
    'mold_thickness_mm' => 200,
    'mold_width_mm' => 400,
    'mold_height_mm' => 300,
];
$completeMachine = [
    'clamping_force_ton' => 120,
    'shot_capacity_g' => 100,
    'min_mold_height_mm' => 150,
    'max_mold_height_mm' => 250,
    'tie_bar_spacing_mm' => '500x400',
    'platen_size_mm' => '600x500',
];

$compatible = MoldMachineCompatibilityAssessmentService::assess($completeRevision, $completeMachine);
$check($compatible['status'] === 'unresolved', 'unsupported engineering parameters keep a passing represented check unresolved');
$check($compatible['safety_certified'] === false, 'assessment never claims physical safety certification');

$incompatible = MoldMachineCompatibilityAssessmentService::assess(
    $completeRevision,
    array_merge($completeMachine, ['clamping_force_ton' => 90])
);
$check($incompatible['status'] === 'confirmed_incompatible', 'known clamp contradiction is confirmed incompatible');
$check(in_array('machine_clamp_below_requirement', $incompatible['reasons'], true), 'incompatibility reason is explicit');

$footprintIncompatible = MoldMachineCompatibilityAssessmentService::assess(
    $completeRevision,
    array_merge($completeMachine, ['platen_size_mm' => '350x250'])
);
$check($footprintIncompatible['status'] === 'confirmed_incompatible', 'known platen contradiction is confirmed incompatible');
$check(in_array('mold_footprint_exceeds_platen_size', $footprintIncompatible['reasons'], true), 'footprint contradiction identifies the failing machine boundary');

$missing = MoldMachineCompatibilityAssessmentService::assess(
    ['min_clamp_ton_required' => 100],
    ['clamping_force_ton' => 120]
);
$check($missing['status'] === 'unresolved', 'missing engineering fields cannot produce compatibility confirmation');
$check(in_array('mold_height_window_incomplete', $missing['reasons'], true), 'missing mold and machine geometry remains unresolved');

$summary = MoldMachineCompatibilityAssessmentService::workspaceSummary(
    ['mold_width_mm' => 400],
    [$completeRevision]
);
$check($summary['status'] === 'unassessed', 'workspace summary remains unassessed without authorized machine catalog input');
$check($summary['machine_catalog_status'] === 'unavailable_without_shared_catalog_authority', 'global machine catalog boundary is explicit');
$check($summary['product_machine_map_status'] === 'not_engineering_compatibility_evidence', 'Product-machine mapping is not treated as mold compatibility');
$check(is_array($summary['reference_revision']) && $summary['reference_revision']['status'] === 'released', 'released revision is preferred as reference snapshot');

$check(str_contains($service, 'PartMachineMap')
    && str_contains($service, 'not_engineering_compatibility_evidence'), 'service documents the Product-machine semantic boundary');
$check(!preg_match('/DB::|SELECT\\s|INSERT\\s+INTO|UPDATE\\s|DELETE\\s+FROM/i', $service), 'assessment service has no database or mutation authority');
$check(!str_contains($service, 'safety_certified\' => true'), 'service cannot claim safety certification');

echo "IPM-032 compatibility assessment probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
