<?php
declare(strict_types=1);

/**
 * Database-free IPM-044A machine evidence contract probe.
 *
 * Exercises the pure readiness projection and the pure compatibility
 * assessment, then asserts source-level boundaries. It never boots the
 * application database, performs SQL, or mutates anything.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\InjectionMolding\Services\MoldMachineCompatibilityAssessmentService;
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
    'id' => 601,
    'organization_id' => 42,
    'product_id' => 77,
    'machine_id' => 12,
    'parts_name' => 'Probe Part',
    'parts_number' => 'P-601',
    'mold_id' => 91,
    'mold_code' => 'M-091',
    'mold_name' => 'Probe Mold',
    'mold_revision_id' => 101,
    'mold_revision_no' => 4,
    'planned_qty' => '100.0000',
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
    ], JSON_THROW_ON_ERROR),
    'ipm_assumptions_snapshot' => '{"yield_pct":"98.00"}',
    'ipm_calculation_snapshot' => '{"contract_version":"ipm-035-v1"}',
];
$entries = [];
$engineering = json_decode($plan['ipm_engineering_snapshot'], true);
$assumptions = json_decode($plan['ipm_assumptions_snapshot'], true);
$calculation = json_decode($plan['ipm_calculation_snapshot'], true);

$project = static function (array $machineEvidence) use ($plan, $entries, $engineering, $assumptions, $calculation): array {
    return ProductionPlanReadinessProjectionService::buildProjection(
        $plan,
        $entries,
        $engineering,
        $assumptions,
        $calculation,
        [],
        $machineEvidence
    );
};

// --- Pure projection: every machine state stays descriptive ---
$default = $project([]);
$check($default['resources']['machine_compatibility']['state'] === 'unresolved', 'no evidence keeps the historical unresolved state');

$cases = [
    'machine_catalog_unavailable' => ['state' => 'machine_catalog_unavailable', 'reason' => 'machine_not_available_in_organization'],
    'eligibility_unavailable' => ['state' => 'eligibility_unavailable', 'reason' => 'eligibility_evidence_unavailable'],
    'not_eligible' => ['state' => 'not_eligible', 'reason' => 'product_machine_not_eligible_in_organization'],
    'compatibility_unresolved' => ['state' => 'compatibility_unresolved', 'reason' => 'unrepresented_engineering_checks_remain'],
    'confirmed_incompatible' => ['state' => 'confirmed_incompatible', 'reason' => 'represented_engineering_contradiction'],
    'engineering_evidence_only' => ['state' => 'engineering_evidence_only', 'reason' => 'represented_engineering_checks_passed'],
];
$forbidden = ['available', 'allocated', 'scheduled', 'released', 'executable', 'ready'];
foreach ($cases as $expected => $evidence) {
    $packet = $project($evidence);
    $resource = $packet['resources']['machine_compatibility'];
    $check($resource['state'] === $expected, "machine evidence reports {$expected}");
    $check(!in_array($resource['state'], $forbidden, true), "{$expected} is not an availability or release claim");
    $check(($resource['safety_certified'] ?? true) === false, "{$expected} never certifies safety");
    $check($packet['resources']['machine_availability']['state'] === 'unavailable', "{$expected} leaves availability unavailable");
    $check($packet['release']['state'] === 'not_authorized', "{$expected} leaves release unauthorized");
}

$unknown = $project(['state' => 'allocated']);
$check($unknown['resources']['machine_compatibility']['state'] === 'machine_catalog_unavailable', 'unknown machine states fail closed');

// --- Mold changeover: descriptive engineering estimate only ---
$changeoverReady = $project([
    'state' => 'engineering_evidence_only',
    'reason' => 'represented_engineering_checks_passed',
    'revision_status' => 'released',
    'setup_duration_sec' => '1800',
    'mold_changeover_duration_sec' => '3600.50',
]);
$changeover = $changeoverReady['resources']['mold_changeover'] ?? [];
$check(($changeover['state'] ?? '') === 'engineering_evidence_only', 'released revision yields descriptive changeover evidence');
$check(($changeover['setup_duration_sec'] ?? '') === '1800'
    && ($changeover['mold_changeover_duration_sec'] ?? '') === '3600.5',
    'changeover durations preserve their values');
$check(($changeover['total_duration_sec'] ?? '') === '5400.5', 'changeover total is a bounded engineering sum');
$check(($changeover['semantics'] ?? '') === 'engineering_estimate_only', 'changeover is labelled an engineering estimate');

$changeoverDraft = $project([
    'state' => 'engineering_evidence_only',
    'revision_status' => 'draft',
    'setup_duration_sec' => '60',
]);
$check(($changeoverDraft['resources']['mold_changeover']['state'] ?? '') === 'revision_not_released', 'draft revision cannot claim changeover readiness');

$changeoverNoCatalog = $project(['state' => 'machine_catalog_unavailable', 'reason' => 'machine_not_available_in_organization']);
$check(($changeoverNoCatalog['resources']['mold_changeover']['state'] ?? '') === 'unavailable', 'missing catalog keeps changeover unavailable');
$noCatalogChangeover = $changeoverNoCatalog['resources']['mold_changeover'];
$check(array_key_exists('total_duration_sec', $noCatalogChangeover) && $noCatalogChangeover['total_duration_sec'] === null, 'unavailable changeover has no duration');

$changeoverSerialized = json_encode($changeoverReady, JSON_THROW_ON_ERROR);
$check(!str_contains($changeoverSerialized, 'scheduled') && !str_contains($changeoverSerialized, 'reserved'),
    'changeover evidence never claims a schedule or reservation');

// --- Pure compatibility assessment ---
$revision = [
    'min_clamp_ton_required' => '100',
    'min_shot_g_required' => '50',
    'mold_thickness_mm' => '200',
    'mold_width_mm' => '300',
    'mold_height_mm' => '250',
];
$machinePassing = [
    'clamping_force_ton' => '150',
    'shot_capacity_g' => '80',
    'min_mold_height_mm' => '150',
    'max_mold_height_mm' => '260',
    'tie_bar_spacing_mm' => '400x400',
    'platen_size_mm' => '500x500',
];
$passing = MoldMachineCompatibilityAssessmentService::assess($revision, $machinePassing);
$check($passing['status'] === 'unresolved', 'unrepresented engineering checks keep compatibility unresolved');
$check($passing['safety_certified'] === false, 'pure assessment never certifies safety');

$machineUndersized = $machinePassing;
$machineUndersized['clamping_force_ton'] = '50';
$incompatible = MoldMachineCompatibilityAssessmentService::assess($revision, $machineUndersized);
$check($incompatible['status'] === 'confirmed_incompatible', 'represented clamp contradiction is confirmed incompatible');

$context = new OrganizationMembershipContext(7, 42, 'ipm044a-probe');
$check($context->organizationId() === 42, 'probe uses opaque organization membership context');

// --- Source contracts ---
$read = static fn(string $path): string => (string)file_get_contents($root . '/' . $path);
$machinesMigration = $read('apps/Manufacturing/modules/Machines/migrations/003_machine_organization_ownership.sql');
$mapMigration = $read('apps/Manufacturing/modules/PartMachineMap/migrations/002_part_machine_map_organization_ownership.sql');
$machineService = $read('apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php');
$mapService = $read('apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php');
$compatService = $read('apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php');
$readinessService = $read('apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php');

$noBackfill = static fn(string $sql): bool => preg_match('/^\s*UPDATE\b/mi', $sql) !== 1
    && preg_match('/SET\s+organization_id/i', $sql) !== 1;
$check(str_contains($machinesMigration, 'organization_id INT NULL')
    && str_contains($machinesMigration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)')
    && $noBackfill($machinesMigration),
    'machine ownership migration is additive with no backfill');
$check(str_contains($mapMigration, 'organization_id INT NULL')
    && str_contains($mapMigration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)')
    && $noBackfill($mapMigration),
    'map ownership migration is additive with no backfill');

$check(str_contains($machineService, 'm.organization_id=?') && str_contains($machineService, 'machine_not_available_in_organization'),
    'machine read filters by persisted organization');
$check(!str_contains($machineService, 'IS NULL') && !str_contains($machineService, 'is_active=1'),
    'machine read has no NULL-owned fallback and no availability inference');
$check(str_contains($machineService, 'catch (\\Throwable)'), 'machine read fails closed on database errors');

$check(str_contains($mapService, 'p.organization_id=pmm.organization_id')
    && str_contains($mapService, 'm.organization_id=pmm.organization_id')
    && str_contains($mapService, 'pmm.organization_id=?')
    && str_contains($mapService, 'pmm.is_active=1'),
    'eligibility read requires Product, Machine, and map organization parity');
$check(str_contains($mapService, "SEMANTICS = 'product_machine_eligibility_only'"),
    'eligibility is labelled as eligibility only');

$check(str_contains($compatService, 'MoldMachineCompatibilityAssessmentService::assess')
    && !str_contains($compatService, 'FROM machines')
    && !str_contains($compatService, 'part_machine_map'),
    'compatibility evidence uses explicit snapshots and never reads machine catalogs');

$check(str_contains($readinessService, 'MachineEvidenceReadService::findForOrganization')
    && str_contains($readinessService, 'PartMachineEligibilityReadService::forProductMachine')
    && str_contains($readinessService, 'MoldMachineCompatibilityEvidenceService::assess'),
    'readiness packet consumes the three owner seams');
$check(!str_contains($readinessService, "'machine_compatibility' => ['state' => 'available'")
    && str_contains($readinessService, 'machine_availability'),
    'readiness packet never asserts machine availability');
$check(str_contains($readinessService, "'mold_changeover' => self::moldChangeoverEvidence")
    && str_contains($readinessService, "'semantics' => 'engineering_estimate_only'")
    && !str_contains($readinessService, "'mold_changeover' => ['state' => 'available'"),
    'changeover evidence is descriptive and never available');
$check(str_contains($compatService, "'revision_status'")
    && str_contains($compatService, "'mold_changeover_duration_sec'"),
    'compatibility evidence supplies revision lifecycle and changeover durations');

foreach (['en', 'ja', 'ne'] as $locale) {
    $localeSource = $read('apps/Manufacturing/modules/ProductionPlans/Resources/lang/' . $locale . '.php');
    $check(str_contains($localeSource, "'module.production_plans.readiness.state.compatibility_unresolved'")
        && str_contains($localeSource, "'module.production_plans.readiness.state.confirmed_incompatible'")
        && str_contains($localeSource, "'module.production_plans.readiness.state.machine_catalog_unavailable'")
        && str_contains($localeSource, "'module.production_plans.readiness.resource.mold_changeover'"),
        $locale . ' machine readiness labels are localized');
}

echo sprintf("IPM-044A machine evidence seam: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
