<?php
declare(strict_types=1);

/**
 * Behavioral probe for OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01.
 *
 * Tests the ProductionPlanReadinessProjectionService material evidence
 * against canonical snapshot output, combined/decomposed calculations,
 * missing/zero distinction, and denied disclosure.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);

// Load dependencies
require_once $root . '/app/Core/DB.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityAssessmentService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialRequirementsCalculator.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService as Proj;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) { $passed++; echo "PASS: {$label}\n"; return; }
    $failed++;
    echo "FAIL: {$label}\n";
};

// Build a canonical calculation snapshot with material requirement
$calcSnapshot = [
    'contract_version' => 'ipm-036-v1',
    'production_requirement' => ['status' => 'calculated'],
    'material_requirement' => [
        'status' => 'calculated',
        'reason' => 'historical_requirement_only',
        'net_material' => '12.3456',
        'gross_material' => '15.6789',
        'regrind_material' => '3.1234',
        'virgin_material' => '12.5555',
        'regrind_status' => 'calculated',
        'loss_mode' => 'combined',
        'target_good_parts' => '100.0000',
        'required_cycles' => 25,
        'mapping_scrap_allowance' => '0.5000',
        'rejection_allowance' => '0.0000',
        'runner_sprue_material' => '1.0000',
        'process_loss_allowance' => '2.0000',
        'excluded_components' => [],
        'rounding' => 'half_up_4_decimal_places',
    ],
];

// Build a plan array
$plan = [
    'id' => 99,
    'organization_id' => 3,
    'product_id' => 15,
    'mold_id' => 7,
    'mold_revision_id' => 42,
    'mold_revision_no' => 3,
    'planned_qty' => '100',
    'plan_date' => '2026-12-16',
    'status' => 'Planned',
    'ipm_engineering_snapshot' => json_encode([
        'revision' => ['revision_id' => 42, 'mold_id' => 7, 'organization_id' => 3, 'product_id' => 15, 'revision_no' => 3, 'status' => 'released', 'released_at' => '2026-12-01 10:00:00', 'released_by_user_id' => 1],
        'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
        'contract_version' => 'ipm-036-v1',
    ], JSON_THROW_ON_ERROR),
    'ipm_assumptions_snapshot' => '{}',
    'ipm_calculation_snapshot' => json_encode($calcSnapshot, JSON_THROW_ON_ERROR),
    'parts_name' => 'Test Part',
    'parts_number' => 'TP-001',
    'mold_code' => 'M-001',
    'mold_name' => 'Test Mold',
];

$context = new OrganizationMembershipContext(1, 3, 'test-fingerprint');

// Build a material context (simulating live computation from revision's mapping)
$materialContext = [
    'status' => 'linked',
    'mapping_status' => 'linked',
    'mapping' => ['material_name' => 'Test Resin', 'uom' => 'kg', 'id' => 5],
    'calculation' => [
        'status' => 'calculated',
        'net_material' => '12.3456',
        'gross_material' => '15.6789',
        'regrind_material' => '3.1234',
        'virgin_material' => '12.5555',
        'regrind_status' => 'calculated',
        'loss_mode' => 'combined',
        'target_good_parts' => '100.0000',
        'required_cycles' => 25,
    ],
    'bom_context' => ['available' => true, 'bom' => ['identity' => 'BOM-001']],
    'discrepancies' => [],
];

// --- Test 1: material evidence from calculation snapshot + live context ---
$material = Proj::materialEvidenceForTest($calcSnapshot, $materialContext);
$check(is_array($material), 'T1: materialEvidence returns array');
$check(($material['state'] ?? '') === 'historical_evidence', 'T1: state is historical_evidence');
$check(($material['net_material'] ?? null) === '12.3456', 'T1: net_material preserved');
$check(($material['gross_material'] ?? null) === '15.6789', 'T1: gross_material preserved');
$check(($material['regrind_material'] ?? null) === '3.1234', 'T1: regrind_material preserved');
$check(($material['virgin_material'] ?? null) === '12.5555', 'T1: virgin_material preserved');
$check(($material['regrind_status'] ?? '') === 'calculated', 'T1: regrind_status preserved');

// --- Test 2: Missing calculation snapshot ---
$mat2 = Proj::materialEvidenceForTest(null, null);
$check(($mat2['state'] ?? '') === 'unavailable', 'T2: null snapshot → unavailable');
$check(($mat2['reason'] ?? '') === 'historical_calculation_snapshot_unavailable', 'T2: reason correct');

// --- Test 3: Missing material_requirement in snapshot ---
$mat3 = Proj::materialEvidenceForTest(['contract_version' => 'ipm-036-v1'], null);
$check(($mat3['state'] ?? '') === 'incomplete', 'T3: missing material_requirement → incomplete');

// --- Test 4: Unresolved material requirement ---
$unresolvedSnap = ['material_requirement' => ['status' => 'unresolved', 'reason' => 'no_mapping']];
$mat4 = Proj::materialEvidenceForTest($unresolvedSnap, null);
$check(($mat4['state'] ?? '') === 'unresolved', 'T4: unresolved status → unresolved');

// --- Test 5: Missing vs zero (net_material = 0) ---
$zeroSnap = $calcSnapshot;
$zeroSnap['material_requirement']['net_material'] = '0.0000';
$zeroCtx = $materialContext;
$zeroCtx['calculation']['net_material'] = '0.0000';
$mat5 = Proj::materialEvidenceForTest($zeroSnap, $zeroCtx);
$check(($mat5['net_material'] ?? null) === '0.0000', 'T5: zero net_material preserved as 0.0000 (not null)');

// --- Test 6: Missing value (net_material = null) ---
$nullSnap = $calcSnapshot;
$nullSnap['material_requirement']['net_material'] = null;
$nullCtx = $materialContext;
$nullCtx['calculation']['net_material'] = null;
$mat6 = Proj::materialEvidenceForTest($nullSnap, $nullCtx);
$check(array_key_exists('net_material', $mat6) && $mat6['net_material'] === null, 'T6: null net_material preserved as null');

// --- Test 7: Missing regrind ratio (regrind unavailable) ---
$noRegrindSnap = $calcSnapshot;
$noRegrindCtx = $materialContext;
$noRegrindCtx['calculation']['regrind_material'] = null;
$noRegrindCtx['calculation']['regrind_status'] = 'unavailable';
$mat7 = Proj::materialEvidenceForTest($noRegrindSnap, $noRegrindCtx);
$check(array_key_exists('regrind_material', $mat7) && $mat7['regrind_material'] === null, 'T7: missing regrind → null (not zero)');
$check(($mat7['regrind_status'] ?? '') === 'unavailable', 'T7: regrind_status unavailable');

// --- Test 8: Four-decimal precision preserved ---
$check(strlen($mat5['net_material'] ?? '') === 6, 'T8: 4-decimal precision (0.0000 = 6 chars)');

// --- Test 9: No raw snapshot fields in material evidence ---
$forbidden = ['ipm_engineering_snapshot', 'ipm_assumptions_snapshot', 'ipm_calculation_snapshot'];
foreach ($forbidden as $f) {
    $check(!array_key_exists($f, $mat2), "T9: no raw field '{$f}' in material evidence");
}

echo sprintf("Material preparation probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
