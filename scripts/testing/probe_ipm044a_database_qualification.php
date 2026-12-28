<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for IPM-044A machine evidence.
 *
 * Machine/Product-Machine ownership admission (slice 1) plus mold/revision
 * engineering compatibility and persisted production-plan readiness (slice 2).
 * Read-only: no backfill, ACL permission, runtime activation or migration edit.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-044A qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Plugins\InjectionMolding\Services\MoldMachineCompatibilityEvidenceService;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\Machines\Services\MachineEvidenceReadService;
use Plugins\PartMachineMap\Services\PartMachineEligibilityReadService;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService;
use Apps\Catalog\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User',
    role_tier VARCHAR(50) NULL, authority_role VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');

$productsFixture = APP_ROOT . '/storage/ipm044a-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (in_array(basename($file), ['007_products_processing_dispatch_mode.sql'], true)) {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);

$machinesDir = APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations';
$mapDir = APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations';
$machinesApplied = $migration->runMigrations('manufacturing.machines', 'qualification', $machinesDir);
$mapApplied = $migration->runMigrations('manufacturing.part_machine_map', 'qualification', $mapDir);
$check(
    in_array('003_machine_organization_ownership.sql', $machinesApplied, true),
    'machine organization-ownership migration is applied'
);
$check(
    in_array('002_part_machine_map_organization_ownership.sql', $mapApplied, true),
    'Product-Machine ownership migration is applied'
);
$check(
    $migration->runMigrations('manufacturing.machines', 'qualification', $machinesDir) === [],
    'machine migrations replay idempotently'
);
$check(
    $migration->runMigrations('manufacturing.part_machine_map', 'qualification', $mapDir) === [],
    'Product-Machine migrations replay idempotently'
);

// IPM-020 sequence: the canonical revision schema depends on the
// organization-owned mold schema installed by Products Migration 016.
$ipmDir = APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations';
$plansDir = APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations';
$entriesDir = APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations';
$ipmApplied = $migration->runMigrations('manufacturing.injection_molding', 'qualification', $ipmDir);
$plansApplied = $migration->runMigrations('manufacturing.production_plans', 'qualification', $plansDir);
$entriesApplied = $migration->runMigrations('manufacturing.production_entries', 'qualification', $entriesDir);
$check(
    in_array('001_create_ipm_mold_revisions.sql', $ipmApplied, true),
    'InjectionMolding revision schema is applied through the existing ledger'
);
$check(
    $migration->runMigrations('manufacturing.injection_molding', 'qualification', $ipmDir) === [],
    'InjectionMolding revision migrations replay idempotently'
);
$check(
    in_array('004_ipm036_revision_pin_snapshots.sql', $plansApplied, true),
    'ProductionPlans pinned-revision snapshot migration is applied'
);
$check(
    in_array('002_ipm037_plan_references_and_actuals.sql', $entriesApplied, true),
    'ProductionEntries plan-reference migration is applied'
);

$column = static function (string $table, string $name): ?array {
    return DB::fetchOne(
        'SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable
         FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1',
        [$table, $name]
    );
};
$check(is_array($column('machines', 'organization_id')), 'machines carry an organization-ownership column');
$check(is_array($column('part_machine_map', 'organization_id')), 'part_machine_map carries an organization-ownership column');
$check(is_array($column('part_molds', 'organization_id')), 'part_molds carry an organization-ownership column');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['044A-A-' . $suffix, 'IPM044A Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['044A-B-' . $suffix, 'IPM044A Org B']);
$orgB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, role) VALUES (?,?,?)', ['ipm044a-' . $suffix . '@example.test', 'not-used', 'QC Leader']);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
$user = static fn (): array => ['id' => $userId];
$membership = ProductOrganizationScope::resolve($orgA, $user);
$context = $membership['context'] ?? null;
$check(
    $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
    && ($membership['allowed'] ?? false) === true,
    'organization membership resolves the admitted IPM-044A context'
);

$product = static function (int $organizationId, string $label) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$label, $label . '-' . $suffix, $organizationId]);
    return (int)DB::conn()->insert_id;
};
$productA = $product($orgA, 'IPM044A Product A');
$productA2 = $product($orgA, 'IPM044A Product A2');
$productB = $product($orgB, 'IPM044A Product B');

$machine = static function (?int $organizationId, string $label, bool $active = true) use ($suffix): int {
    DB::query(
        'INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)',
        [$label . '-' . $suffix, $label, $organizationId, 'Available', $active ? 1 : 0]
    );
    return (int)DB::conn()->insert_id;
};
$machineA = $machine($orgA, 'Machine A');
$machineA2 = $machine($orgA, 'Machine A2');
$machineA3 = $machine($orgA, 'Machine A3');
$machineA4 = $machine($orgA, 'Machine A4');
$machineA5 = $machine($orgA, 'Machine A5');
$machineB = $machine($orgB, 'Machine B');
$machineLegacy = $machine(null, 'Machine Legacy');

// Engineering specifications stay explicit machine evidence; they do not
// establish availability, eligibility or safety certification.
DB::query(
    'UPDATE machines
     SET clamping_force_ton=?, shot_capacity_g=?, tie_bar_spacing_mm=?,
         platen_size_mm=?, min_mold_height_mm=?, max_mold_height_mm=?
     WHERE id=?',
    ['200.00', '100.00', '500x500', '600x600', '100.00', '400.00', $machineA]
);

DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineA, $orgA]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,0)', [$productA, $machineA2, $orgA]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineB, $orgB]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,NULL,1)', [$productA, $machineA3]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineA4, $orgB]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineA5, $orgA]);

// Machine evidence admission.
$check(
    MachineEvidenceReadService::findForOrganization($machineA, $context)['state'] === 'available',
    'an organization-owned machine is admitted'
);
$legacy = MachineEvidenceReadService::findForOrganization($machineLegacy, $context);
$check(
    $legacy['state'] !== 'available' && $legacy['reason'] === 'machine_not_available_in_organization',
    'a legacy NULL-owned machine is excluded identically to missing evidence'
);
$crossMachine = MachineEvidenceReadService::findForOrganization($machineB, $context);
$check(
    $crossMachine['state'] !== 'available' && $crossMachine['reason'] === 'machine_not_available_in_organization',
    'a cross-organization machine is excluded'
);
$check(
    MachineEvidenceReadService::findForOrganization($machineA, null)['reason'] === 'organization_context_unavailable',
    'machine evidence fails closed without an organization context'
);
$missingMachine = MachineEvidenceReadService::findForOrganization(99999999, $context);
$check(
    $missingMachine['state'] !== 'available' && $missingMachine['reason'] === $legacy['reason'],
    'missing machine and legacy NULL-owned machine are indistinguishable'
);

// Product-Machine eligibility admission.
$check(
    PartMachineEligibilityReadService::forProductMachine($productA, $machineA, $context)['state'] === 'eligible',
    'an active same-organization Product-Machine map is eligible'
);
$inactive = PartMachineEligibilityReadService::forProductMachine($productA, $machineA2, $context);
$check(
    $inactive['state'] === 'not_eligible' && $inactive['reason'] === 'no_active_eligibility_in_organization',
    'an inactive map is not eligible'
);
$crossMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineB, $context);
$check(
    $crossMap['state'] === 'not_eligible',
    'a cross-organization map is not eligible'
);
$productMismatch = PartMachineEligibilityReadService::forProductMachine($productB, $machineA, $context);
$check(
    $productMismatch['state'] === 'not_eligible',
    'a Product from another organization does not match an in-organization machine'
);
$check(
    PartMachineEligibilityReadService::forProductMachine($productA, $machineA, null)['reason'] === 'organization_context_unavailable',
    'eligibility fails closed without an organization context'
);
$nullOwnedMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineA3, $context);
$check(
    $nullOwnedMap['state'] === 'not_eligible',
    'a NULL-owned eligibility map with valid endpoints is not eligible'
);
$foreignOwnedMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineA4, $context);
$check(
    $foreignOwnedMap['state'] === 'not_eligible',
    'a foreign-owned eligibility map with same-organization endpoints is not eligible'
);

// --- Slice 2: mold/revision engineering compatibility ----------------------
$mold = static function (int $productId, int $organizationId, string $code) use ($suffix): int {
    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, ?, 1, ?)',
        [$organizationId, $productId, $code . '-' . $suffix, 'IPM044A mold ' . $code, 'active']
    );
    return (int)DB::conn()->insert_id;
};
$revision = static function (int $moldId, int $organizationId, int $revisionNo, string $status, array $overrides = []): int {
    $values = array_merge([
        'min_clamp_ton_required' => '100.00',
        'min_shot_g_required' => '50.00',
        'mold_width_mm' => '300.00',
        'mold_height_mm' => '300.00',
        'mold_thickness_mm' => '200.00',
        'setup_duration_sec' => '30.50',
        'mold_changeover_duration_sec' => '20.25',
    ], $overrides);
    DB::query(
        'INSERT INTO ipm_mold_revisions
            (mold_id, organization_id, revision_no, status, released_at,
             min_clamp_ton_required, min_shot_g_required,
             mold_width_mm, mold_height_mm, mold_thickness_mm,
             setup_duration_sec, mold_changeover_duration_sec)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $moldId, $organizationId, $revisionNo, $status,
            $status === 'released' ? '2026-12-01 10:00:00' : null,
            $values['min_clamp_ton_required'],
            $values['min_shot_g_required'],
            $values['mold_width_mm'],
            $values['mold_height_mm'],
            $values['mold_thickness_mm'],
            $values['setup_duration_sec'],
            $values['mold_changeover_duration_sec'],
        ]
    );
    return (int)DB::conn()->insert_id;
};

$moldA1 = $mold($productA, $orgA, '044A-MOLD-A1');
$moldA2 = $mold($productA2, $orgA, '044A-MOLD-A2');
$moldB = $mold($productB, $orgB, '044A-MOLD-B');
$revisionReleased = $revision($moldA1, $orgA, 1, 'released');
$revisionIncompatible = $revision($moldA1, $orgA, 2, 'released', ['min_clamp_ton_required' => '500.00']);
$revisionMissing = $revision($moldA1, $orgA, 3, 'released', [
    'min_clamp_ton_required' => null,
    'min_shot_g_required' => null,
    'mold_width_mm' => null,
    'mold_height_mm' => null,
    'mold_thickness_mm' => null,
]);
$revisionUnreleased = $revision($moldA1, $orgA, 4, 'draft');
$revisionOversized = $revision($moldA1, $orgA, 5, 'released', ['mold_thickness_mm' => '900.00']);
$revisionA2 = $revision($moldA2, $orgA, 1, 'released', [
    'min_clamp_ton_required' => '500.00',
    'setup_duration_sec' => '111.00',
    'mold_changeover_duration_sec' => '222.00',
]);
$revisionB = $revision($moldB, $orgB, 1, 'released');

$machineSnapshotA = MachineEvidenceReadService::findForOrganization($machineA, $context);
$machineRowA = is_array($machineSnapshotA['machine'] ?? null) ? $machineSnapshotA['machine'] : null;
$check(
    $machineSnapshotA['state'] === 'available' && $machineRowA !== null
    && (int)$machineRowA['organization_id'] === $orgA,
    'compatibility consumes only an organization-admitted machine snapshot'
);

$compatible = MoldMachineCompatibilityEvidenceService::assess($revisionReleased, $moldA1, $context, $machineRowA);
$check(
    $compatible['state'] === 'compatibility_unresolved'
    && $compatible['reason'] === 'unrepresented_engineering_checks_remain',
    'released revision with sufficient represented evidence stays unresolved, not certified'
);
$check(
    $compatible['check_count'] === 8
    && count($compatible['reasons']) === 4
    && $compatible['revision_status'] === 'released'
    && $compatible['safety_certified'] === false,
    'compatibility reports represented and unrepresented checks without safety certification'
);
$check(
    $compatible['setup_duration_sec'] === '30.50'
    && $compatible['mold_changeover_duration_sec'] === '20.25',
    'compatibility preserves descriptive revision durations'
);

$incompatible = MoldMachineCompatibilityEvidenceService::assess($revisionIncompatible, $moldA1, $context, $machineRowA);
$check(
    $incompatible['state'] === 'confirmed_incompatible'
    && $incompatible['reason'] === 'represented_engineering_contradiction'
    && in_array('machine_clamp_below_requirement', $incompatible['reasons'], true),
    'represented clamp contradiction is confirmed incompatible'
);
$check(
    $incompatible['safety_certified'] === false,
    'incompatibility never certifies safety or release'
);
$oversized = MoldMachineCompatibilityEvidenceService::assess($revisionOversized, $moldA1, $context, $machineRowA);
$check(
    $oversized['state'] === 'confirmed_incompatible'
    && in_array('mold_thickness_outside_machine_window', $oversized['reasons'], true),
    'mold thickness outside the machine window is represented incompatibility'
);

$missing = MoldMachineCompatibilityEvidenceService::assess($revisionMissing, $moldA1, $context, $machineRowA);
$check(
    $missing['state'] === 'compatibility_unresolved'
    && in_array('min_clamp_ton_required_missing', $missing['reasons'], true)
    && in_array('mold_height_window_incomplete', $missing['reasons'], true)
    && in_array('mold_footprint_dimensions_incomplete', $missing['reasons'], true),
    'missing engineering dimensions remain explicitly unresolved'
);

$noSnapshot = MoldMachineCompatibilityEvidenceService::assess($revisionReleased, $moldA1, $context, null);
$check(
    $noSnapshot['state'] === 'compatibility_unresolved'
    && $noSnapshot['reason'] === 'machine_engineering_snapshot_not_supplied'
    && $noSnapshot['check_count'] === 0,
    'compatibility without an admitted machine snapshot performs no checks'
);

$unreleased = MoldMachineCompatibilityEvidenceService::assess($revisionUnreleased, $moldA1, $context, $machineRowA);
$check(
    $unreleased['revision_status'] === 'draft',
    'unreleased revision lifecycle is reported without being treated as released'
);

$crossRevision = MoldMachineCompatibilityEvidenceService::assess($revisionB, $moldB, $context, $machineRowA);
$check(
    $crossRevision['state'] === 'unavailable'
    && $crossRevision['reason'] === 'revision_evidence_unavailable',
    'cross-organization mold/revision evidence is unavailable without disclosure'
);

$mismatchedPair = MoldMachineCompatibilityEvidenceService::assess($revisionA2, $moldA1, $context, $machineRowA);
$check(
    $mismatchedPair['state'] === 'unavailable'
    && $mismatchedPair['reason'] === 'revision_evidence_unavailable',
    'same-organization revision from another mold is unavailable without disclosure'
);

$productIdentity = MoldRevisionReadService::findByRevisionId($revisionA2, $moldA2, $context);
$check(
    is_array($productIdentity)
    && (int)$productIdentity['product_id'] === $productA2
    && (int)$productIdentity['product_id'] !== $productA,
    'organization agreement does not establish Product identity agreement'
);
$ownMoldEvidence = MoldMachineCompatibilityEvidenceService::assess($revisionA2, $moldA2, $context, $machineRowA);
$check(
    $ownMoldEvidence['state'] === 'confirmed_incompatible',
    "another Product's mold keeps its own represented evidence when read for itself"
);

$machineSnapshotA5 = MachineEvidenceReadService::findForOrganization($machineA5, $context);
$missingMachineDims = MoldMachineCompatibilityEvidenceService::assess(
    $revisionReleased,
    $moldA1,
    $context,
    is_array($machineSnapshotA5['machine'] ?? null) ? $machineSnapshotA5['machine'] : null
);
$check(
    $missingMachineDims['state'] === 'compatibility_unresolved'
    && in_array('clamping_force_ton_missing', $missingMachineDims['reasons'], true)
    && in_array('mold_footprint_dimensions_incomplete', $missingMachineDims['reasons'], true),
    'missing machine engineering dimensions remain explicitly unresolved'
);

// --- Slice 2: persisted production-plan readiness ---------------------------
$planSnapshot = static fn (array $identity): string => json_encode([
    'identity' => $identity,
    'release' => ['released_at' => '2026-12-01 10:00:00', 'released_by_user_id' => null],
], JSON_THROW_ON_ERROR);
$plan = static function (
    int $organizationId,
    int $productId,
    int $machineId,
    int $moldId,
    int $revisionId,
    int $revisionNo,
    ?array $snapshotIdentity = null,
    string $contract = 'ipm-036-v1'
) use ($planSnapshot): int {
    $identity = $snapshotIdentity ?? [
        'organization_id' => $organizationId,
        'product_id' => $productId,
        'mold_id' => $moldId,
        'mold_revision_id' => $revisionId,
        'revision_no' => $revisionNo,
    ];
    DB::query(
        'INSERT INTO production_plans
            (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id,
             mold_revision_no, ipm_contract_version, ipm_engineering_snapshot,
             ipm_assumptions_snapshot, ipm_calculation_snapshot, planned_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            '2026-12-22', $machineId, $productId, $organizationId, $revisionId, $moldId,
            $revisionNo, $contract, $planSnapshot($identity),
            '{"yield_pct":"98.00"}',
            '{"contract_version":"ipm-035-v1","material_requirement":{"status":"unresolved","reason":"material_master_and_inventory_authority_not_integrated"}}',
            '100.00', 'InProgress',
        ]
    );
    return (int)DB::conn()->insert_id;
};
$entry = static function (int $planId, int $organizationId, int $productId, int $machineId): int {
    DB::query(
        'INSERT INTO production_entries
            (production_plan_id, organization_id, production_date, shift, machine_id, product_id,
             produced_qty, rejected_qty, good_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$planId, $organizationId, '2026-12-22', 'Day', $machineId, $productId, '12.00', '2.00', '10.00', 'Posted']
    );
    return (int)DB::conn()->insert_id;
};

$planAdmitted = $plan($orgA, $productA, $machineA, $moldA1, $revisionReleased, 1);
$entry($planAdmitted, $orgA, $productA, $machineA);
$planIncompatible = $plan($orgA, $productA, $machineA, $moldA1, $revisionIncompatible, 2);
$planNotEligible = $plan($orgA, $productA, $machineA2, $moldA1, $revisionReleased, 1);
$planMachineUnavailable = $plan($orgA, $productA, $machineLegacy, $moldA1, $revisionReleased, 1);
$planUnreleased = $plan($orgA, $productA, $machineA, $moldA1, $revisionUnreleased, 4);
$planProductMismatch = $plan($orgA, $productA, $machineA, $moldA2, $revisionA2, 1);
$planRevisionMismatch = $plan($orgA, $productA, $machineA, $moldA1, $revisionA2, 1);
$planCrossOrganization = $plan($orgB, $productB, $machineB, $moldB, $revisionB, 1);
$planSnapshotMismatch = $plan($orgA, $productA, $machineA, $moldA1, $revisionReleased, 1, [
    'organization_id' => $orgA,
    'product_id' => $productA2,
    'mold_id' => $moldA1,
    'mold_revision_id' => $revisionReleased,
    'revision_no' => 1,
]);

$admitted = ProductionPlanReadinessProjectionService::build($planAdmitted, $context);
$check(
    $admitted['state'] === 'available' && $admitted['plan']['identity_state'] === 'complete',
    'a persisted organization-owned plan produces a complete readiness packet'
);
$check(
    $admitted['engineering']['state'] === 'complete'
    && $admitted['engineering']['snapshot_identity_state'] === 'consistent'
    && $admitted['engineering']['live_identity_state'] === 'verified',
    'pinned snapshot and live revision identity are independently verified'
);
$check(
    $admitted['execution']['state'] === 'posted'
    && $admitted['execution']['posted_entry_count'] === 1
    && $admitted['execution']['posted_good_qty'] === '10.00'
    && $admitted['execution']['remaining_target_qty'] === '90.0000',
    'posted execution is summarized against the persisted plan target'
);
$admittedMachine = $admitted['resources']['machine_compatibility'];
$check(
    $admittedMachine['state'] === 'compatibility_unresolved'
    && $admittedMachine['semantics'] === 'engineering_evidence_only'
    && $admittedMachine['safety_certified'] === false,
    'readiness composes compatibility as engineering evidence only'
);
$check(
    $admitted['resources']['machine_availability']['state'] === 'unresolved'
    && $admitted['resources']['machine_availability']['reason'] === 'operational_state_unrecorded'
    && $admitted['resources']['machine_availability']['semantics'] === 'operational_evidence_only',
    'machine availability remains explicitly unresolved without operational state'
);
$admittedChangeover = $admitted['resources']['mold_changeover'];
$check(
    $admittedChangeover['state'] === 'engineering_evidence_only'
    && $admittedChangeover['semantics'] === 'engineering_estimate_only'
    && $admittedChangeover['setup_duration_sec'] === '30.5'
    && $admittedChangeover['mold_changeover_duration_sec'] === '20.25'
    && $admittedChangeover['total_duration_sec'] === '50.75',
    'changeover stays a descriptive engineering estimate with exact arithmetic'
);
$check(
    $admitted['release']['state'] === 'not_authorized'
    && $admitted['release']['reason'] === 'production_release_authority_not_established',
    'readiness never establishes production release authority'
);

$incompatibleReadiness = ProductionPlanReadinessProjectionService::build($planIncompatible, $context);
$check(
    $incompatibleReadiness['resources']['machine_compatibility']['state'] === 'confirmed_incompatible'
    && $incompatibleReadiness['resources']['machine_compatibility']['semantics'] === 'engineering_evidence_only',
    'persisted represented contradiction is reported as incompatibility, not availability'
);
$check(
    $incompatibleReadiness['resources']['mold_changeover']['state'] === 'engineering_evidence_only',
    'changeover remains descriptive for an incompatible machine'
);

$notEligibleReadiness = ProductionPlanReadinessProjectionService::build($planNotEligible, $context);
$check(
    $notEligibleReadiness['resources']['machine_compatibility']['state'] === 'not_eligible'
    && $notEligibleReadiness['resources']['machine_compatibility']['semantics'] === 'catalog_or_eligibility_only',
    'inactive Product-Machine eligibility is distinct from engineering compatibility'
);

$unavailableMachineReadiness = ProductionPlanReadinessProjectionService::build($planMachineUnavailable, $context);
$check(
    $unavailableMachineReadiness['resources']['machine_compatibility']['state'] === 'machine_catalog_unavailable'
    && $unavailableMachineReadiness['resources']['machine_compatibility']['reason'] === 'machine_not_available_in_organization',
    'a NULL-owned machine is unavailable in the persisted readiness chain'
);

$unreleasedReadiness = ProductionPlanReadinessProjectionService::build($planUnreleased, $context);
$check(
    $unreleasedReadiness['resources']['mold_changeover']['state'] === 'revision_not_released'
    && $unreleasedReadiness['resources']['mold_changeover']['reason'] === 'released_revision_required',
    'an unreleased pinned revision cannot supply changeover readiness'
);
$check(
    $unreleasedReadiness['resources']['machine_compatibility']['state'] === 'compatibility_unresolved',
    'draft lifecycle stays separate from engineering compatibility assessment'
);

$productMismatchReadiness = ProductionPlanReadinessProjectionService::build($planProductMismatch, $context);
$check(
    $productMismatchReadiness['state'] === 'available'
    && $productMismatchReadiness['plan']['product_id'] === $productA
    && $productMismatchReadiness['plan']['mold_id'] === $moldA2,
    "readiness preserves the plan's persisted Product and mold identity"
);
$check(
    $productMismatchReadiness['engineering']['live_identity_state'] === 'inconsistent',
    "another same-organization Product's mold is inconsistent live identity"
);
$check(
    ($productMismatchReadiness['plan']['mold_code'] ?? null) === '',
    "readiness does not attach another Product's mold metadata"
);
$check(
    $productMismatchReadiness['resources']['machine_compatibility']['state'] === 'compatibility_unresolved'
    && $productMismatchReadiness['resources']['machine_compatibility']['reason'] === 'pinned_revision_identity_mismatch',
    "another Product's mold cannot contribute an incompatibility conclusion",
    json_encode([
        'state' => $productMismatchReadiness['resources']['machine_compatibility']['state'] ?? null,
        'reason' => $productMismatchReadiness['resources']['machine_compatibility']['reason'] ?? null,
    ], JSON_THROW_ON_ERROR)
);
$wrongProductChangeover = $productMismatchReadiness['resources']['mold_changeover'];
$check(
    $wrongProductChangeover['state'] === 'unavailable'
    && $wrongProductChangeover['setup_duration_sec'] === null
    && $wrongProductChangeover['mold_changeover_duration_sec'] === null
    && $wrongProductChangeover['total_duration_sec'] === null,
    "another Product's mold cannot contribute changeover durations",
    json_encode([
        'state' => $wrongProductChangeover['state'] ?? null,
        'setup' => $wrongProductChangeover['setup_duration_sec'] ?? null,
        'changeover' => $wrongProductChangeover['mold_changeover_duration_sec'] ?? null,
        'total' => $wrongProductChangeover['total_duration_sec'] ?? null,
    ], JSON_THROW_ON_ERROR)
);
$check(
    $productMismatchReadiness['release']['state'] === 'not_authorized',
    'Product/mold disagreement never yields release authority'
);

$revisionMismatchReadiness = ProductionPlanReadinessProjectionService::build($planRevisionMismatch, $context);
$check(
    $revisionMismatchReadiness['engineering']['live_identity_state'] === 'unavailable',
    'a pinned revision from another mold is unavailable live identity'
);
$check(
    $revisionMismatchReadiness['resources']['machine_compatibility']['state'] === 'compatibility_unresolved'
    && $revisionMismatchReadiness['resources']['machine_compatibility']['reason'] === 'pinned_revision_identity_mismatch',
    'a pinned revision from another mold cannot contribute compatibility evidence',
    json_encode([
        'state' => $revisionMismatchReadiness['resources']['machine_compatibility']['state'] ?? null,
        'reason' => $revisionMismatchReadiness['resources']['machine_compatibility']['reason'] ?? null,
    ], JSON_THROW_ON_ERROR)
);
$check(
    $revisionMismatchReadiness['resources']['mold_changeover']['state'] === 'unavailable'
    && $revisionMismatchReadiness['resources']['mold_changeover']['total_duration_sec'] === null,
    'a pinned revision from another mold cannot contribute changeover durations'
);

$crossReadiness = ProductionPlanReadinessProjectionService::build($planCrossOrganization, $context);
$check(
    $crossReadiness['state'] === 'unavailable' && $crossReadiness['reason'] === 'plan_not_available',
    'a plan from another organization is unavailable without disclosure'
);
$check(
    ProductionPlanReadinessProjectionService::build($planAdmitted, null)['reason'] === 'organization_context_unavailable',
    'readiness fails closed without an organization context'
);

$snapshotMismatchReadiness = ProductionPlanReadinessProjectionService::build($planSnapshotMismatch, $context);
$check(
    $snapshotMismatchReadiness['engineering']['state'] === 'inconsistent'
    && $snapshotMismatchReadiness['engineering']['reason'] === 'snapshot_identity_mismatch'
    && $snapshotMismatchReadiness['engineering']['snapshot_identity_state'] === 'inconsistent',
    'a same-organization snapshot identity contradiction is inconsistent'
);
$check($snapshotMismatchReadiness['engineering']['live_identity_state'] === 'verified',
    'live identity stays independently verified from the contradictory snapshot');

if (is_dir($productsFixture)) {
    foreach (glob($productsFixture . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($productsFixture);
}

echo sprintf("IPM-044A qualification: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
