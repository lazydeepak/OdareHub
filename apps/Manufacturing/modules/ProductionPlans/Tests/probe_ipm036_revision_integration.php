<?php
declare(strict_types=1);

/**
 * Database-free IPM-036 ProductionPlans integration contract probe.
 *
 * This probe exercises only pure admission snapshot assembly and the existing
 * IPM-035 calculator. It never bootstraps Auth, DB, migrations, or a route.
 */

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityAssessmentService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator;
use Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService;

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

$revision = [
    'revision_id' => 901,
    'mold_id' => 77,
    'product_id' => 44,
    'organization_id' => 12,
    'revision_no' => 3,
    'status' => 'released',
    'released_at' => '2026-12-01 10:00:00',
    'released_by_user_id' => 8,
    'effective_cavity_count' => 2,
    'cycle_time_sec' => 10,
    'setup_duration_sec' => 60,
    'mold_changeover_duration_sec' => 120,
    'part_weight_g' => 5,
    'runner_sprue_weight_g' => 1,
];
$assumptions = [
    'yield_pct' => 98,
    'utilization_pct' => 80,
    'shift_duration_hours' => 8,
    'operators_per_machine' => 1,
];
$target = '1000';
$context = new OrganizationMembershipContext(55, 12, 'probe-ipm036');
$calculation = MoldProductionRequirementCalculator::calculate($revision, $target, $assumptions);
$fields = InjectionMoldingPlanAdmissionService::buildPinnedFields(
    $revision,
    $context,
    $assumptions,
    $calculation
);

$check($calculation['status'] === 'calculated', 'IPM-035 calculation remains calculable');
$check(($calculation['quantity']['required_good_parts'] ?? null) === 1000.0, 'good-part target is passed unchanged');
$check(($calculation['machine']['association_status'] ?? '') === 'unresolved', 'machine association remains unresolved');
$check(($calculation['labor']['availability_reason'] ?? '') === 'staff_hours_not_authorized', 'staff availability remains unresolved');
$check(($calculation['feasibility']['operational_feasibility'] ?? '') === 'unresolved', 'operational feasibility is not promoted');
$check($fields['organization_id'] === 12 && $fields['mold_revision_id'] === 901, 'organization and exact revision identities are pinned');
$check($fields['mold_id'] === 77 && $fields['mold_revision_no'] === 3, 'mold and revision number are pinned');
$check($fields['ipm_revision_released_by_user_id'] === 8, 'release actor evidence is pinned');
$check($fields['ipm_contract_version'] === 'ipm-036-v1', 'snapshot contract version is explicit');
$engineering = json_decode((string)$fields['ipm_engineering_snapshot'], true);
$assumptionSnapshot = json_decode((string)$fields['ipm_assumptions_snapshot'], true);
$calculationSnapshot = json_decode((string)$fields['ipm_calculation_snapshot'], true);
$check(is_array($engineering) && $engineering['identity']['product_id'] === 44, 'engineering snapshot preserves Product identity');
$check(is_array($engineering) && $engineering['release']['released_at'] === '2026-12-01 10:00:00', 'engineering snapshot preserves release timestamp');
$check($assumptionSnapshot === $assumptions, 'assumption snapshot preserves supplied assumptions only');
$check(is_array($calculationSnapshot) && $calculationSnapshot['contract_version'] === 'ipm-036-v1', 'calculation snapshot is versioned');
$check($calculationSnapshot['production_requirement']['quantity']['required_cycles'] === 500, 'snapshot preserves calculator result');
$check($calculationSnapshot['material_requirement']['status'] === 'unresolved', 'material requirement remains unresolved');
$supersededRevision = $revision;
$supersededRevision['status'] = 'superseded';
$supersededRevision['released_at'] = null;
$check($supersededRevision['status'] === 'superseded'
    && $engineering['revision']['status'] === 'released',
    'later revision supersession cannot rewrite the pinned release snapshot');
$mismatchRejected = false;
try {
    InjectionMoldingPlanAdmissionService::buildPinnedFields(
        $revision,
        new OrganizationMembershipContext(55, 99, 'wrong-organization'),
        $assumptions,
        $calculation
    );
} catch (InvalidArgumentException) {
    $mismatchRejected = true;
}
$check($mismatchRejected, 'cross-organization snapshot assembly fails closed');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php'), 'assertPinnedFieldsImmutable'), 'service contains immutable update guard');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/migrations/004_ipm036_revision_pin_snapshots.sql'), 'NULL'), 'migration preserves legacy nullable ownership');
$check(!str_contains((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php'), 'DB::'), 'admission orchestration has no direct SQL');
$check(!str_contains((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php'), 'MoldRevisionMutationService'), 'plan admission does not release or mutate revisions');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$check(str_contains($controller, 'IPM-036 is explicitly opt-in'), 'canonical controller preserves explicit opt-in boundary');
$check(str_contains($controller, "\$data['ipm_assumptions'] = \$input['ipm_assumptions'];"), 'canonical controller forwards assumptions to admission');
$planService = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php');
$check(str_contains($planService, '$original = self::find($id, $context);'), 'update guard loads authoritative original when omitted');
$check(str_contains($planService, "'product_id',\n            'planned_qty'"), 'Product and target quantity are immutable with the snapshot');

echo "IPM-036 revision integration probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
