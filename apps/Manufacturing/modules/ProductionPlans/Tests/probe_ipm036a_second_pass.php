<?php
declare(strict_types=1);

/**
 * IPM-036A independent second-pass review probe.
 *
 * This is a database-free source/contract review. It intentionally does not
 * qualify an installed or disposable application runtime.
 */

$root = dirname(__DIR__, 5);
$planServicePath = $root . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php';
$admissionPath = $root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php';
$migrationPath = $root . '/apps/Manufacturing/modules/ProductionPlans/migrations/004_ipm036_revision_pin_snapshots.sql';
$canonicalControllerPath = $root . '/apps/Manufacturing/Controllers/ProductionPlansController.php';
$moduleControllerPath = $root . '/apps/Manufacturing/modules/ProductionPlans/Controllers/ProductionPlansController.php';
$entityPath = $root . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
$revisionReadPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
$mutationPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionMutationService.php';
$activationPath = $root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php';
$calculatorPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';

$read = static fn (string $path): string => (string)file_get_contents($path);
$planService = $read($planServicePath);
$admission = $read($admissionPath);
$migration = $read($migrationPath);
$canonicalController = $read($canonicalControllerPath);
$moduleController = $read($moduleControllerPath);
$entity = $read($entityPath);
$revisionRead = $read($revisionReadPath);
$mutation = $read($mutationPath);
$activation = $read($activationPath);
$calculator = $read($calculatorPath);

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

$check(str_contains($admission, 'MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context)'), 'admission uses exact organization-scoped revision read seam');
$check(str_contains($admission, "!== 'released'"), 'only released revisions are admitted');
$check(str_contains($admission, "released_at") && str_contains($admission, "released_by_user_id"), 'release evidence is required');
$check(str_contains($admission, "['product_id'] ?? 0") && str_contains($admission, "['organization_id'] ?? 0"), 'Product and organization identity parity is checked');
$check(str_contains($admission, 'MoldProductionRequirementCalculator::calculate('), 'IPM-035 calculator remains the calculation authority');
$check(str_contains($admission, 'material_master_and_inventory_authority_not_integrated'), 'unresolved material authority is explicit');
$check(!str_contains($admission, 'MoldRevisionMutationService'), 'admission cannot release or mutate a revision');
$check(str_contains($revisionRead, 'r.revision_id') && str_contains($revisionRead, 'r.organization_id=?'), 'revision read projection is bounded and organization-scoped');
$check(str_contains($mutation, 'ProductMoldMutationAdmission::isRuntimeActivationEnabled'), 'revision mutation remains behind the existing runtime gate');
$check(preg_match('/public static function isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $activation) === 1, 'mold ownership runtime activation remains literal false');

$immutableFields = [
    "'product_id'",
    "'planned_qty'",
    "'organization_id'",
    "'mold_revision_id'",
    "'mold_id'",
    "'mold_revision_no'",
    "'ipm_revision_released_at'",
    "'ipm_revision_released_by_user_id'",
    "'ipm_contract_version'",
    "'ipm_engineering_snapshot'",
    "'ipm_assumptions_snapshot'",
    "'ipm_calculation_snapshot'",
];
$check(str_contains($planService, '$original = self::find($id, $context);'), 'updates recover authoritative original state when omitted');
foreach ($immutableFields as $field) {
    $check(str_contains($planService, $field), "pinned update guard contains {$field}");
}
$check(str_contains($planService, 'return self::getStore()->update'), 'existing ProductionPlans update authority remains in place');

$check(str_contains($canonicalController, "foreach (['organization_id', 'mold_revision_id', 'mold_id'] as \$field)"), 'canonical controller preserves opt-in identity inputs');
$check(str_contains($canonicalController, "\$data['ipm_assumptions'] = \$input['ipm_assumptions'];"), 'canonical controller preserves opt-in assumptions');
$check(str_contains($moduleController, "['organization_id', 'mold_revision_id', 'mold_id', 'ipm_assumptions']"), 'module controller forwards the same opt-in fields');
$check(str_contains($entity, "'ipm_calculation_snapshot' => ['type' => 'text']"), 'entity definition exposes forward snapshot fields');

$check(str_contains($migration, 'organization_id INT NULL'), 'organization ownership is nullable for legacy compatibility');
$check(str_contains($migration, 'mold_revision_id BIGINT UNSIGNED NULL'), 'revision identity is nullable and typed');
$check(!str_contains(strtolower($migration), 'update production_plans'), 'migration does not backfill historical plans');
$check(!str_contains(strtolower($migration), 'drop column'), 'migration does not alter historical columns destructively');

$check(str_contains($planService, 'hasRevisionAdmissionInput'), 'ordinary plans remain on the unchanged create path');
$check(str_contains($planService, "array_key_exists('ipm_assumptions', \$data)"), 'revision admission is explicitly opt-in');
$check(str_contains($planService, "'approve' => 'InProgress'") || str_contains($planService, "'approve' => 'InProgress'"), 'generic approve remains a planning workflow transition');
$check(!str_contains($planService, 'releaseDraft'), 'plan approval does not call revision release');

$check(str_contains($calculator, "'operational_feasibility' => 'unresolved'"), 'theoretical calculation cannot claim operational readiness');
$check(str_contains($calculator, 'machine_catalog_not_organization_scoped'), 'machine availability remains unresolved');
$check(str_contains($calculator, 'staff_hours_not_authorized'), 'staffing availability remains unresolved');

echo "IPM-036A second-pass probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
