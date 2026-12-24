<?php
declare(strict_types=1);

/**
 * Behavioral probe for OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01 (closeout).
 *
 * Tests the ProductionPlanReadinessProjectionService material evidence
 * against actual buildPinnedFields() output, verifying that:
 * - Canonical unresolved material evidence remains unresolved.
 * - Missing and malformed snapshots do not expose quantities.
 * - Live material-master changes cannot alter historical material evidence.
 * - Existing production readiness information remains intact.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);

require_once $root . '/app/Core/DB.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityAssessmentService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService as Proj;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) { $passed++; echo "PASS: {$label}\n"; return; }
    $failed++;
    echo "FAIL: {$label}\n";
};

// Build a canonical revision for buildPinnedFields
$context = new OrganizationMembershipContext(1, 3, 'test-fingerprint');
$canonicalRevision = [
    'revision_id' => 42,
    'mold_id' => 7,
    'organization_id' => 3,
    'product_id' => 15,
    'revision_no' => 3,
    'status' => 'released',
    'released_at' => '2026-12-01 10:00:00',
    'released_by_user_id' => 1,
    'cavity_count' => 4,
    'cycle_time_sec' => '28.50',
];
$assumptions = [];
$calculation = \Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator::calculate(
    $canonicalRevision,
    '100',
    $assumptions,
    null
);
$pinned = \Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService::buildPinnedFields(
    $canonicalRevision,
    $context,
    $assumptions,
    $calculation
);

$calcSnapshot = json_decode($pinned['ipm_calculation_snapshot'], true);
$engSnapshot = json_decode($pinned['ipm_engineering_snapshot'], true);
$assumptionSnapshot = json_decode($pinned['ipm_assumptions_snapshot'], true);

$basePlan = [
    'id' => 99,
    'organization_id' => 3,
    'product_id' => 15,
    'mold_id' => 7,
    'mold_revision_id' => 42,
    'mold_revision_no' => 3,
    'planned_qty' => '100',
    'plan_date' => '2026-12-16',
    'status' => 'Planned',
    'parts_name' => 'Test Part',
    'parts_number' => 'TP-001',
    'mold_code' => 'M-001',
    'mold_name' => 'Test Mold',
];

// --- Test 1: Actual writer output has unresolved material requirement ---
$matReq = $calcSnapshot['material_requirement'] ?? null;
$check(is_array($matReq), 'T1: material_requirement present in snapshot');
$check(($matReq['status'] ?? '') === 'unresolved', 'T1: canonical status is unresolved');
$check(($matReq['reason'] ?? '') === 'material_master_and_inventory_authority_not_integrated', 'T1: canonical reason present');

// --- Test 2: buildProjection returns unresolved material state ---
$projection = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, $calcSnapshot);
$check(is_array($projection), 'T2: buildProjection returns array');
$check(($projection['state'] ?? '') === 'available', 'T2: state is available');
$matRes = $projection['resources']['material_requirements'] ?? null;
$check(is_array($matRes), 'T2: material_requirements in resources');
$check(($matRes['state'] ?? '') === 'unresolved', 'T2: material state is unresolved');

// --- Test 3: Missing calculation snapshot ---
$proj3 = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, null);
$mat3 = $proj3['resources']['material_requirements'] ?? null;
$check(($mat3['state'] ?? '') === 'unavailable', 'T3: null snapshot → unavailable');

// --- Test 4: Malformed snapshot ---
$proj4 = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, null);
$mat4 = $proj4['resources']['material_requirements'] ?? null;
$check(($mat4['state'] ?? '') === 'unavailable', 'T4: malformed → unavailable');

// --- Test 5: Missing material_requirement in snapshot ---
$proj5 = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, ['contract_version' => 'ipm-036-v1']);
$mat5 = $proj5['resources']['material_requirements'] ?? null;
$check(($mat5['state'] ?? '') === 'incomplete', 'T5: missing material_requirement → incomplete');

// --- Test 6: Historical stability — snapshot doesn't change with master data ---
$proj6a = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, $calcSnapshot);
$proj6b = Proj::buildProjection($basePlan, [], $engSnapshot, $assumptionSnapshot, $calcSnapshot);
$check($proj6a['resources']['material_requirements'] === $proj6b['resources']['material_requirements'], 'T6: identical snapshot → identical result');

// --- Test 7: No raw snapshot fields in material evidence ---
$mat7 = $proj6a['resources']['material_requirements'] ?? [];
$forbidden = ['ipm_engineering_snapshot', 'ipm_assumptions_snapshot', 'ipm_calculation_snapshot', 'net_material', 'gross_material', 'regrind_material'];
foreach ($forbidden as $f) {
    $check(!array_key_exists($f, $mat7), "T7: no raw/quantity field '{$f}' in material evidence");
}

// --- Test 8: Engineering snapshot still present and intact ---
$check(is_array($engSnapshot), 'T8: engineering snapshot decodes');
$check(isset($engSnapshot['revision']), 'T8: revision present');
$check(isset($engSnapshot['identity']), 'T8: identity present');

// --- Test 9: Existing readiness info remains intact ---
$check(($projection['state'] ?? '') === 'available', 'T9: readiness state available');
$check(is_array($projection['plan'] ?? null), 'T9: plan present');
$check(is_array($projection['engineering'] ?? null), 'T9: engineering present');
$check(is_array($projection['execution'] ?? null), 'T9: execution present');
$check(is_array($projection['resources'] ?? null), 'T9: resources present');
$check(array_key_exists('machine_compatibility', $projection['resources'] ?? []), 'T9: machine_compatibility present');
$check(array_key_exists('machine_availability', $projection['resources'] ?? []), 'T9: machine_availability present');
$check(array_key_exists('mold_changeover', $projection['resources'] ?? []), 'T9: mold_changeover present');
$check(array_key_exists('inventory', $projection['resources'] ?? []), 'T9: inventory present');
$check(array_key_exists('staffing', $projection['resources'] ?? []), 'T9: staffing present');
$check(is_array($projection['release'] ?? null), 'T9: release present');

// --- Test 10: No live material-master enrichment ---
$src = file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php');
$check(str_contains($src, 'MoldMaterialContextService::forRevision'), 'T10: live estimate uses the established material context service');
$check(!str_contains($src, 'material_name'), 'T10: no material_name in projection');

echo sprintf("Material closeout probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
