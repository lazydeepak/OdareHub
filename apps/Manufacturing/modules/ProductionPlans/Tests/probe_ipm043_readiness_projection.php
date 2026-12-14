<?php
declare(strict_types=1);

/**
 * Database-free IPM-043 readiness projection contract probe.
 *
 * This probe exercises the pure projection packet only. It never boots the
 * application database, performs SQL, changes a file, or invokes release or
 * execution mutation paths.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService;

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

$plan = [
    'id' => 501,
    'organization_id' => 42,
    'product_id' => 77,
    'parts_name' => 'Probe Part',
    'parts_number' => 'P-501',
    'mold_id' => 91,
    'mold_code' => 'M-091',
    'mold_name' => 'Probe Mold',
    'mold_revision_id' => 101,
    'mold_revision_no' => 4,
    'planned_qty' => '125.5000',
    'status' => 'InProgress',
    'ipm_contract_version' => 'ipm-036-v1',
    'ipm_engineering_snapshot' => json_encode([
        'identity' => [
            'organization_id' => 42,
            'product_id' => 77,
            'mold_id' => 91,
            'mold_revision_id' => 101,
            'revision_no' => 4,
        ],
        'release' => ['released_at' => '2026-12-01 10:00:00', 'released_by_user_id' => 7],
    ], JSON_THROW_ON_ERROR),
    'ipm_assumptions_snapshot' => '{"yield_pct":"98.00"}',
    'ipm_calculation_snapshot' => json_encode([
        'contract_version' => 'ipm-035-v1',
        'material_requirement' => [
            'status' => 'unresolved',
            'reason' => 'material_master_and_inventory_authority_not_integrated',
        ],
    ], JSON_THROW_ON_ERROR),
];

$entries = [
    [
        'id' => 1,
        'production_plan_id' => 501,
        'status' => 'Posted',
        'produced_qty' => '12.00',
        'good_qty' => '10.00',
        'rejected_qty' => '2.00',
    ],
    [
        'id' => 2,
        'production_plan_id' => 501,
        'status' => 'Draft',
        'produced_qty' => '99.00',
        'good_qty' => '99.00',
        'rejected_qty' => '0.00',
    ],
];

$projection = ProductionPlanReadinessProjectionService::buildProjection(
    $plan,
    $entries,
    json_decode($plan['ipm_engineering_snapshot'], true),
    json_decode($plan['ipm_assumptions_snapshot'], true),
    json_decode($plan['ipm_calculation_snapshot'], true),
    ['revision' => null, 'mold' => null]
);

$check($projection['state'] === 'available', 'complete pinned plan produces an available packet');
$check($projection['plan']['identity_state'] === 'complete', 'plan identity is complete');
$check($projection['engineering']['state'] === 'complete', 'historical engineering snapshot is complete');
$check($projection['engineering']['snapshot_identity_state'] === 'consistent', 'snapshot identity matches the plan');
$check($projection['engineering']['live_identity_state'] === 'unavailable', 'live identity remains unavailable without live evidence');
$check($projection['execution']['state'] === 'posted', 'only Posted execution is counted');
$check($projection['execution']['posted_entry_count'] === 1, 'draft execution is excluded');
$check($projection['execution']['posted_good_qty'] === '10.00', 'posted good quantity is preserved exactly');
$check($projection['execution']['remaining_target_qty'] === '115.5000', 'remaining target preserves decimal precision');
$check($projection['resources']['material_requirements']['state'] === 'unresolved', 'material evidence remains unresolved');
$check($projection['resources']['inventory']['state'] === 'unavailable', 'inventory authority remains unavailable');
$check($projection['resources']['machine_availability']['state'] === 'unavailable', 'machine availability remains unavailable');
$check($projection['resources']['staffing']['state'] === 'unavailable', 'staffing authority remains unavailable');
$check($projection['release']['state'] === 'not_authorized', 'production release remains unauthorized');

$incomplete = $entries;
$incomplete[0]['good_qty'] = null;
$incompleteProjection = ProductionPlanReadinessProjectionService::buildProjection(
    $plan,
    $incomplete,
    json_decode($plan['ipm_engineering_snapshot'], true),
    json_decode($plan['ipm_assumptions_snapshot'], true),
    json_decode($plan['ipm_calculation_snapshot'], true)
);
$check($incompleteProjection['execution']['state'] === 'incomplete', 'incomplete Posted quantity is disclosed');
$check($incompleteProjection['execution']['posted_good_qty'] === null, 'incomplete Posted quantity is not coerced to zero');

$legacy = $plan;
$legacy['organization_id'] = null;
$legacy['mold_revision_id'] = null;
$legacy['mold_revision_no'] = null;
$legacy['ipm_contract_version'] = '';
$legacy['ipm_engineering_snapshot'] = null;
$legacy['ipm_assumptions_snapshot'] = null;
$legacy['ipm_calculation_snapshot'] = null;
$legacyProjection = ProductionPlanReadinessProjectionService::buildProjection(
    $legacy,
    [],
    null,
    null,
    null
);
$check($legacyProjection['engineering']['state'] === 'unavailable', 'legacy plan engineering evidence is unavailable');
$check($legacyProjection['release']['state'] === 'not_authorized', 'legacy plan does not gain release authority');

// --- Negative identity and completeness fixtures (OH-MFG-READINESS-REGRESSION-01) ---
$engineeringFixture = json_decode($plan['ipm_engineering_snapshot'], true, 512, JSON_THROW_ON_ERROR);
$assumptionFixture = json_decode($plan['ipm_assumptions_snapshot'], true, 512, JSON_THROW_ON_ERROR);
$calculationFixture = json_decode($plan['ipm_calculation_snapshot'], true, 512, JSON_THROW_ON_ERROR);

foreach ([
    'organization_id' => 99,
    'product_id' => 78,
    'mold_id' => 92,
    'mold_revision_id' => 102,
    'revision_no' => 5,
] as $identityField => $contradictoryValue) {
    $contradictorySnapshot = $engineeringFixture;
    $contradictorySnapshot['identity'][$identityField] = $contradictoryValue;
    $contradictoryProjection = ProductionPlanReadinessProjectionService::buildProjection(
        $plan,
        $entries,
        $contradictorySnapshot,
        $assumptionFixture,
        $calculationFixture
    );
    $check($contradictoryProjection['engineering']['state'] === 'inconsistent', "engineering identity mismatch on {$identityField} is inconsistent");
    $check($contradictoryProjection['engineering']['snapshot_identity_state'] === 'inconsistent', "snapshot identity reports mismatch on {$identityField}");
    $check($contradictoryProjection['engineering']['reason'] === 'snapshot_identity_mismatch', "reason identifies snapshot mismatch on {$identityField}");
}

$liveMismatchProjection = ProductionPlanReadinessProjectionService::buildProjection(
    $plan,
    $entries,
    $engineeringFixture,
    $assumptionFixture,
    $calculationFixture,
    ['revision' => [
        'organization_id' => 42,
        'product_id' => 77,
        'mold_id' => 91,
        'revision_id' => 999,
        'revision_no' => 4,
    ], 'mold' => null]
);
$check($liveMismatchProjection['engineering']['live_identity_state'] === 'inconsistent', 'contradictory live revision identity is inconsistent');
$check($liveMismatchProjection['engineering']['snapshot_identity_state'] === 'consistent', 'live mismatch does not rewrite the pinned snapshot identity state');

foreach (['ipm_assumptions_snapshot', 'ipm_calculation_snapshot'] as $missingSnapshot) {
    $partialPlan = $plan;
    $partialPlan[$missingSnapshot] = null;
    $partialProjection = ProductionPlanReadinessProjectionService::buildProjection(
        $partialPlan,
        $entries,
        $engineeringFixture,
        $missingSnapshot === 'ipm_assumptions_snapshot' ? null : $assumptionFixture,
        $missingSnapshot === 'ipm_calculation_snapshot' ? null : $calculationFixture
    );
    $check($partialProjection['engineering']['state'] === 'incomplete', "missing {$missingSnapshot} is incomplete");
    $check($partialProjection['engineering']['reason'] === 'snapshot_fields_incomplete', "missing {$missingSnapshot} reports incomplete snapshot fields");
    $check($partialProjection['engineering']['snapshot_identity_state'] === 'consistent', "missing {$missingSnapshot} keeps identity assessment separate");
}

$context = new OrganizationMembershipContext(7, 42, 'ipm043-probe');
$check($context->organizationId() === 42, 'probe uses opaque organization membership context');

$viewSource = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/edit.php');
$controllerSource = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php');
$monitoringSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php');
$check(str_contains($viewSource, 'pp-readiness-packet') && str_contains($viewSource, 'readiness_projection'), 'active detail view composes the readiness packet');
$check(str_contains($viewSource, 'return $text ===') && str_contains($viewSource, 'e($text)') && str_contains($viewSource, 'e(t(\'module.production_plans.readiness.release_notice\'))'), 'dynamic readiness values and notices are escaped');
$check(str_contains($controllerSource, 'ProductOrganizationScope::resolve') && str_contains($controllerSource, 'ProductionPlanReadinessProjectionService::build'), 'controller admits organization before projection');
$check(str_contains($serviceSource, 'WHERE pp.id=? AND pp.organization_id=?') && !preg_match('/\b(?:INSERT|UPDATE|DELETE|ALTER)\b/i', $serviceSource), 'projection is exact-read and non-mutating');
$check(str_contains($monitoringSource, 'pe.organization_id=? AND pe.production_plan_id=?'), 'execution read is organization and exact-plan scoped');
foreach (['en', 'ja', 'ne'] as $locale) {
    $localeSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/' . $locale . '.php');
    $check(str_contains($localeSource, "'module.production_plans.readiness.title'")
        && str_contains($localeSource, "'module.production_plans.readiness.release_notice'"),
        $locale . ' readiness labels and release notice are localized');
}

echo sprintf("IPM-043 readiness projection: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
