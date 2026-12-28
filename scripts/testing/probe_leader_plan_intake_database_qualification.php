<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for leader/operator production
 * plan intake through the existing /u/{username}/production workspace.
 *
 * The probe exercises the real ProductionOperationService admission and the
 * real ProductionPlanService -> InjectionMoldingPlanAdmissionService pinning
 * against persisted organization, Product, machine, mold and revision rows.
 * The Platform user-context contract is stubbed only to supply the assignment
 * shape; organization membership, revision reads and persistence are real.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: leader plan intake qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProductionOperationService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService;
use Apps\Catalog\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanFollowUpService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningRecommendationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanPolicies.php';
\Plugins\ProductionPlans\register_production_plan_entity();

$GLOBALS['leaderPlanContext'] = [];
$GLOBALS['leaderPlanModuleAllowed'] = true;
if (!function_exists('platform_user_context_contract')) {
    function platform_user_context_contract(): object
    {
        return new class () {
            public function resolveUserContext(?array $user): array
            {
                return $GLOBALS['leaderPlanContext'];
            }
        };
    }
}
if (!function_exists('platform_user_access_policy_contract')) {
    function platform_user_access_policy_contract(): object
    {
        return new class () {
            public function isAppEnabled(string $app): bool
            {
                return $app === 'manufacturing';
            }

            public function canAccessModule(?array $user, string $module): bool
            {
                return $module === 'production' && ($GLOBALS['leaderPlanModuleAllowed'] ?? true);
            }
        };
    }
}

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
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '',
    display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    authority_role VARCHAR(50) NULL,
    role_tier VARCHAR(50) NULL,
    account_status VARCHAR(30) NOT NULL DEFAULT 'active',
    twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
    twofa_secret VARCHAR(255) NULL,
    auth_session_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');

$productsFixture = APP_ROOT . '/storage/leader-intake-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.part_machine_map', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations');
$migration->runMigrations('manufacturing.injection_molding', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
$migration->runMigrations('manufacturing.bom', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Bom/migrations');
\Plugins\MaterialManagement\Services\MaterialSchemaService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Leader intake ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');

DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['leader-intake-' . $suffix . '@example.test', 'not-used', 'leader' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$leaderId = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())',
    [$leaderId, $orgA, 'active']
);

$_SESSION = [];
\App\Core\Auth::bootSession();
$_SESSION['user_id'] = $leaderId;
$leader = \App\Core\Auth::user();
$check(
    is_array($leader) && (int)($leader['id'] ?? 0) === $leaderId,
    'leader identity resolves through the existing authenticated session'
);

$membership = ProductOrganizationScope::resolve($orgA, static fn (): ?array => $leader);
$context = $membership['context'] ?? null;
$check(
    $context instanceof OrganizationMembershipContext && ($membership['allowed'] ?? false) === true,
    'leader organization membership resolves the admitted context'
);

$insertProduct = static function (?int $organizationId, string $label): int {
    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)',
        [$label, $label . '-' . bin2hex(random_bytes(3)), $organizationId]
    );
    return (int)DB::conn()->insert_id;
};
$productA = $insertProduct($orgA, 'Leader intake Product A');
$productA2 = $insertProduct($orgA, 'Leader intake Product A2');
$productB = $insertProduct($orgB, 'Leader intake Product B');
$productLegacy = $insertProduct(null, 'Leader intake Legacy Product');
$productInactive = $insertProduct($orgA, 'Leader intake Inactive Product');
DB::query('UPDATE products SET is_active=0 WHERE id=?', [$productInactive]);

$insertMachine = static function (?int $organizationId, string $label, bool $active = true): int {
    DB::query(
        'INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)',
        [$label . '-' . bin2hex(random_bytes(3)), $label, $organizationId, 'Available', $active ? 1 : 0]
    );
    return (int)DB::conn()->insert_id;
};
$machineA = $insertMachine($orgA, 'Leader intake Machine A');
$machineB = $insertMachine($orgB, 'Leader intake Machine B');
$machineLegacy = $insertMachine(null, 'Leader intake Legacy Machine');
$machineInactive = $insertMachine($orgA, 'Leader intake Inactive Machine', false);
$machineStale = $insertMachine($orgA, 'Leader intake Stale Machine');
$machineUnknown = $insertMachine($orgA, 'Leader intake Unknown Machine');
$machineDown = $insertMachine($orgA, 'Leader intake Down Machine');
$machineNoMap = $insertMachine($orgA, 'Leader intake No-Map Machine');
DB::query(
    'UPDATE machines
     SET clamping_force_ton=?, shot_capacity_g=?, tie_bar_spacing_mm=?,
         platen_size_mm=?, min_mold_height_mm=?, max_mold_height_mm=?
     WHERE id=?',
    ['200.00', '100.00', '500x500', '600x600', '100.00', '400.00', $machineA]
);
DB::query(
    'INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)',
    [$productA, $machineA, $orgA]
);

// Operational timestamps are written exactly as the runtime writes them
// (PHP application time), never from a possibly different database clock.
$observedNow = date('Y-m-d H:i:s');
$observedStale = date('Y-m-d H:i:s', time() - 172800);
$observedFuture = date('Y-m-d H:i:s', time() + 86400);
DB::query("UPDATE machines SET operational_state='running', operational_state_updated_at=?, operational_state_updated_by=? WHERE id=?", [$observedNow, $leaderId, $machineA]);
DB::query("UPDATE machines SET operational_state='idle', operational_state_updated_at=? WHERE id=?", [$observedStale, $machineStale]);
DB::query("UPDATE machines SET operational_state='unknown' WHERE id=?", [$machineUnknown]);
DB::query("UPDATE machines SET operational_state='down', operational_state_updated_at=? WHERE id=?", [$observedNow, $machineDown]);
DB::query("UPDATE machines SET operational_state='running', operational_state_updated_at=? WHERE id=?", [$observedNow, $machineNoMap]);
DB::query(
    'INSERT INTO machine_interventions (organization_id, machine_id, reason_code, intervention_state, prior_operational_state, opened_at, opened_by_user_id)
     VALUES (?,?,?,?,?,?,?)',
    [$orgA, $machineDown, 'breakdown', 'open', 'running', $observedNow, $leaderId]
);
DB::query(
    'UPDATE machines SET capacity_per_hour=? WHERE id=?',
    ['100.00', $machineA]
);

$insertMold = static function (int $productId, int $organizationId, string $code): int {
    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?,?,?,?,1,?)',
        [$organizationId, $productId, $code, 'Leader intake mold ' . $code, 'active']
    );
    return (int)DB::conn()->insert_id;
};
$insertRevision = static function (
    int $moldId,
    int $organizationId,
    int $revisionNo,
    string $status,
    int $releasedBy,
    array $overrides = []
): int {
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
            (mold_id, organization_id, revision_no, status, released_at, released_by_user_id,
             min_clamp_ton_required, min_shot_g_required, mold_width_mm, mold_height_mm,
             mold_thickness_mm, setup_duration_sec, mold_changeover_duration_sec)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [
            $moldId, $organizationId, $revisionNo, $status,
            $status === 'released' ? '2026-12-01 10:00:00' : null,
            $status === 'released' ? $releasedBy : null,
            $values['min_clamp_ton_required'], $values['min_shot_g_required'],
            $values['mold_width_mm'], $values['mold_height_mm'], $values['mold_thickness_mm'],
            $values['setup_duration_sec'], $values['mold_changeover_duration_sec'],
        ]
    );
    return (int)DB::conn()->insert_id;
};

$moldA1 = $insertMold($productA, $orgA, 'LEADER-MOLD-A1');
$moldA2 = $insertMold($productA2, $orgA, 'LEADER-MOLD-A2');
$revisionReleased = $insertRevision($moldA1, $orgA, 1, 'released', $leaderId);
$revisionDraft = $insertRevision($moldA1, $orgA, 2, 'draft', $leaderId);
$revisionA2 = $insertRevision($moldA2, $orgA, 1, 'released', $leaderId);
DB::query(
    'INSERT INTO materials (material_number, material_name, uom, is_active) VALUES (?,?,?,1)',
    ['M3A-MAT-' . $suffix, 'M3A Qualification Material', 'kg']
);
$materialIdM3A = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO part_material_map (product_id, material_id, qty_per_part, uom, scrap_pct, is_active)
     VALUES (?,?,?,?,?,1)',
    [$productA, $materialIdM3A, '0.0200', 'kg', '0.00']
);
$materialMappingM3A = (int)DB::conn()->insert_id;
$revisionMaterial = $insertRevision($moldA1, $orgA, 6, 'released', $leaderId, [
    'setup_duration_sec' => '30.50',
    'mold_changeover_duration_sec' => '20.25',
]);
DB::query(
    'UPDATE ipm_mold_revisions
     SET effective_cavity_count=2, cycle_time_sec=60.00, setup_duration_sec=3600.00,
         mold_changeover_duration_sec=1800.00,
         expected_process_loss_pct=2.5000, part_weight_g=20.0000,
         runner_sprue_weight_g=8.0000, material_mapping_id=?, material_loss_mode=\'combined\',
         material_regrind_ratio_pct=20.0000, effective_from=\'2026-01-01\'
     WHERE revision_id=?',
    [$materialMappingM3A, $revisionMaterial]
);

$assignmentScope = static function (array $machineIds, array $partIds): void {
    $GLOBALS['leaderPlanContext'] = [
        'active_assigned_apps' => ['manufacturing'],
        'access_profiles' => ['production_coordination'],
        'app_roles' => [],
        'duty_codes' => ['prod_plan_execute'],
        'authority_role' => 'app_user',
        'account_class' => 'app_user',
        'scope' => ['machine_ids' => $machineIds, 'part_ids' => $partIds],
    ];
};
$assignmentScope([$machineA], [$productA]);

// IPM-045: availability is operational evidence only.
$availability = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization(
    $machineA,
    $context,
    date('Y-m-d'),
    date('Y-m-d H:i:s', strtotime('+8 hours'))
);
$check(
    ($availability['state'] ?? '') === 'available'
    && ($availability['semantics'] ?? '') === 'operational_evidence_only'
    && ($availability['safety_certified'] ?? true) === false,
    'observed running machine is available as operational evidence only'
);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineStale, $context)['reason'] ?? '') === 'operational_state_stale',
    'stale operational state stays unresolved'
);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineUnknown, $context)['reason'] ?? '') === 'operational_state_unrecorded',
    'unrecorded operational state stays unresolved'
);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineDown, $context)['state'] ?? '') === 'unavailable',
    'down machine with an open intervention is unavailable'
);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineB, $context)['state'] ?? '') === 'unavailable',
    'cross-organization machine availability is unavailable without disclosure'
);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineLegacy, $context)['state'] ?? '') === 'unavailable',
    'NULL-owned machine availability is unavailable'
);
$noWindow = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context, date('Y-m-d'), null);
$check(
    ($noWindow['window']['state'] ?? '') === 'unresolved'
    && ($noWindow['window']['reason'] ?? '') === 'runtime_not_recorded',
    'missing runtime leaves the plan window explicitly unresolved'
);

// Failed intervention reads fail closed instead of implying no intervention.
DB::query('RENAME TABLE machine_interventions TO machine_interventions_probe_hold');
$interventionFailure = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context);
DB::query('RENAME TABLE machine_interventions_probe_hold TO machine_interventions');
$check(
    ($interventionFailure['state'] ?? '') === 'unresolved'
    && ($interventionFailure['reason'] ?? '') === 'intervention_evidence_unavailable',
    'a failed intervention read never establishes availability'
);

// Exact organization parity excludes NULL-owned and foreign interventions.
DB::query(
    'INSERT INTO machine_interventions (organization_id, machine_id, reason_code, intervention_state, opened_at, opened_by_user_id)
     VALUES (NULL,?,?,?,NOW(),?)',
    [$machineA, 'legacy', 'open', $leaderId]
);
DB::query(
    'INSERT INTO machine_interventions (organization_id, machine_id, reason_code, intervention_state, opened_at, opened_by_user_id)
     VALUES (?,?,?,?,NOW(),?)',
    [$orgB, $machineA, 'foreign', 'open', $leaderId]
);
$parity = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context);
$check(
    ($parity['state'] ?? '') === 'available'
    && array_key_exists('open_intervention', $parity)
    && $parity['open_intervention'] === null,
    'NULL-owned and foreign interventions are excluded by exact organization parity'
);
DB::query('DELETE FROM machine_interventions WHERE machine_id=? AND organization_id IS NULL', [$machineA]);
DB::query('DELETE FROM machine_interventions WHERE machine_id=? AND organization_id=?', [$machineA, $orgB]);

// Observation validity and approved affirmative states.
DB::query("UPDATE machines SET operational_state='running', operational_state_updated_at=? WHERE id=?", [$observedFuture, $machineA]);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context)['reason'] ?? '') === 'operational_state_observation_in_future',
    'future observation cannot establish availability'
);
DB::query("UPDATE machines SET operational_state='running', operational_state_updated_at=NULL WHERE id=?", [$machineA]);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context)['reason'] ?? '') === 'operational_state_observation_invalid',
    'missing observation timestamp cannot establish availability'
);
DB::query("UPDATE machines SET operational_state='broken', operational_state_updated_at=? WHERE id=?", [$observedNow, $machineA]);
$check(
    (\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context)['reason'] ?? '') === 'operational_state_unrecognized',
    'unrecognized operational state cannot establish availability'
);
$affirmativeStates = true;
foreach (['running', 'idle', 'setup'] as $affirmativeState) {
    DB::query('UPDATE machines SET operational_state=?, operational_state_updated_at=? WHERE id=?', [$affirmativeState, $observedNow, $machineA]);
    if ((\Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineA, $context)['state'] ?? '') !== 'available') {
        $affirmativeStates = false;
    }
}
$check($affirmativeStates, 'only the approved fresh states establish availability');

// An admitted open intervention stays blocking when state is unknown.
DB::query("UPDATE machines SET operational_state='unknown' WHERE id=?", [$machineDown]);
$unknownWithIntervention = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($machineDown, $context);
$check(
    ($unknownWithIntervention['state'] ?? '') === 'unavailable'
    && ($unknownWithIntervention['reason'] ?? '') === 'open_machine_intervention'
    && is_array($unknownWithIntervention['open_intervention'] ?? null),
    'admitted open intervention remains blocking when operational state is unknown'
);
DB::query("UPDATE machines SET operational_state='down' WHERE id=?", [$machineDown]);

$planCount = static fn (): int => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0);
$planInput = static fn (array $overrides = []): array => array_merge([
    'plan_date' => date('Y-m-d'),
    'machine_id' => $machineA,
    'product_id' => $productA,
    'planned_qty' => '25.00',
    'notes' => 'governed leader intake',
    'added_by' => 'leader-probe',
    'mold_id' => $moldA1,
    'mold_revision_id' => $revisionReleased,
], $overrides);
$expectRejected = static function (array $input, string $expected, string $label) use ($planCount, $leader, $check): void {
    $before = $planCount();
    $message = '';
    try {
        ProductionOperationService::createOperatorPlan($input, $leader);
    } catch (Throwable $e) {
        $message = $e->getMessage();
    }
    $check($message !== '' && str_contains($message, $expected), $label, $message);
    $check($planCount() === $before, $label . ' leaves no partial plan');
};

// AC1/AC5: authorized leader creates a valid scoped, revision-pinned plan.
$pinnedPlanId = ProductionOperationService::createOperatorPlan($planInput(), $leader);
$pinnedPlan = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$pinnedPlanId]);
$check(is_array($pinnedPlan), 'authorized leader creation persists the plan');
$check(
    (int)($pinnedPlan['organization_id'] ?? 0) === $orgA,
    'persisted plan carries the admitted organization'
);
$check(
    (int)($pinnedPlan['mold_id'] ?? 0) === $moldA1
    && (int)($pinnedPlan['mold_revision_id'] ?? 0) === $revisionReleased
    && (int)($pinnedPlan['mold_revision_no'] ?? 0) === 1,
    'persisted plan carries the exact mold and revision identity'
);
$check(
    (string)($pinnedPlan['ipm_contract_version'] ?? '') === 'ipm-036-v1',
    'persisted plan carries the canonical snapshot contract'
);
$engineering = json_decode((string)($pinnedPlan['ipm_engineering_snapshot'] ?? ''), true);
$check(
    is_array($engineering)
    && (int)($engineering['identity']['organization_id'] ?? 0) === $orgA
    && (int)($engineering['identity']['product_id'] ?? 0) === $productA
    && (int)($engineering['identity']['mold_id'] ?? 0) === $moldA1
    && (int)($engineering['identity']['mold_revision_id'] ?? 0) === $revisionReleased,
    'engineering snapshot preserves the canonical immutable identity'
);
$check(
    json_decode((string)($pinnedPlan['ipm_assumptions_snapshot'] ?? ''), true) !== null
    && json_decode((string)($pinnedPlan['ipm_calculation_snapshot'] ?? ''), true) !== null,
    'assumption and calculation snapshots persist'
);

$readiness = ProductionPlanReadinessProjectionService::build($pinnedPlanId, $context);
$check(($readiness['state'] ?? '') === 'available', 'readiness admits the persisted pinned plan');
$check(
    ($readiness['engineering']['state'] ?? '') === 'complete'
    && ($readiness['engineering']['snapshot_identity_state'] ?? '') === 'consistent'
    && ($readiness['engineering']['live_identity_state'] ?? '') === 'verified',
    'readiness verifies snapshot and live revision identity independently'
);
$check(
    ($readiness['resources']['machine_compatibility']['state'] ?? '') === 'compatibility_unresolved'
    && ($readiness['resources']['machine_compatibility']['semantics'] ?? '') === 'engineering_evidence_only',
    'machine compatibility stays engineering evidence only'
);
$check(
    ($readiness['resources']['mold_changeover']['state'] ?? '') === 'engineering_evidence_only'
    && ($readiness['resources']['mold_changeover']['total_duration_sec'] ?? '') === '50.75'
    && ($readiness['resources']['mold_changeover']['semantics'] ?? '') === 'engineering_estimate_only',
    'changeover remains a descriptive engineering estimate'
);
$check(
    ($readiness['release']['state'] ?? '') === 'not_authorized',
    'leader intake never establishes production release authority'
);
$check(
    ($readiness['resources']['machine_availability']['state'] ?? '') === 'available'
    && ($readiness['resources']['machine_availability']['semantics'] ?? '') === 'operational_evidence_only'
    && ($readiness['resources']['machine_availability']['safety_certified'] ?? true) === false,
    'readiness composes availability as operational evidence only'
);
$check(
    ($readiness['resources']['machine_availability']['window']['state'] ?? '') === 'unresolved',
    'readiness reports the missing runtime window explicitly'
);
DB::query('UPDATE production_plans SET runtime=? WHERE id=?', ['8.00', $pinnedPlanId]);
$windowedReadiness = ProductionPlanReadinessProjectionService::build($pinnedPlanId, $context);
$check(
    ($windowedReadiness['resources']['machine_availability']['window']['state'] ?? '') === 'recorded',
    'recorded runtime resolves the plan window'
);
$windowedWindow = (array)($windowedReadiness['resources']['machine_availability']['window'] ?? []);
$check(
    ($windowedWindow['runtime_hours'] ?? '') === '8.00' && ($windowedWindow['runtime_unit'] ?? '') === 'hours',
    'plan runtime stays in its existing hours unit'
);
$check(
    ($windowedWindow['timezone'] ?? '') === date_default_timezone_get()
    && ($windowedWindow['end_semantics'] ?? '') === 'descriptive_estimate_only',
    'window is descriptive and labeled with the application timezone'
);
$check(
    ($windowedWindow['end'] ?? '') === date('Y-m-d H:i:s', strtotime(date('Y-m-d') . ' 00:00:00') + 8 * 3600),
    'runtime hours convert consistently from the plan date'
);
$check(
    ($windowedReadiness['release']['state'] ?? '') === 'not_authorized',
    'availability evidence does not establish release authority'
);

$assignmentScope([$machineDown], [$productA]);
$planDownMachine = ProductionOperationService::createOperatorPlan($planInput(['machine_id' => $machineDown]), $leader);
$assignmentScope([$machineA], [$productA]);
$downReadiness = ProductionPlanReadinessProjectionService::build($planDownMachine, $context);
$downAvailability = (array)($downReadiness['resources']['machine_availability'] ?? []);
$check(
    ($downAvailability['state'] ?? '') === 'unavailable'
    && ($downAvailability['reason'] ?? '') === 'machine_unavailable_down'
    && ($downAvailability['semantics'] ?? '') === 'operational_evidence_only'
    && ($downReadiness['resources']['machine_compatibility']['state'] ?? '') === 'not_eligible',
    'operational availability survives a not-eligible compatibility result'
);

$assignmentScope([$machineNoMap], [$productA]);
$planAvailableNotEligible = ProductionOperationService::createOperatorPlan($planInput(['machine_id' => $machineNoMap]), $leader);
$assignmentScope([$machineA], [$productA]);
$availableNotEligible = ProductionPlanReadinessProjectionService::build($planAvailableNotEligible, $context);
$availableAvailability = (array)($availableNotEligible['resources']['machine_availability'] ?? []);
$check(
    ($availableAvailability['state'] ?? '') === 'available'
    && ($availableAvailability['reason'] ?? '') === 'operational_state_observed'
    && ($availableNotEligible['resources']['machine_compatibility']['state'] ?? '') === 'not_eligible',
    'availability evidence is preserved when eligibility is denied'
);

$focus = ProductionOperationService::operatorFocus(date('Y-m-d'), $leader);
$queueIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($focus['queue_rows'] ?? []));
$check(
    in_array($pinnedPlanId, $queueIds, true),
    'created plan is discoverable through the authorized scope-filtered workspace'
);
$focusMolds = [];
$focusRevisions = [];
foreach ((array)($focus['products'] ?? []) as $focusProduct) {
    $focusMolds = array_merge($focusMolds, (array)($focusProduct['mold_options'] ?? []));
    $focusRevisions = array_merge($focusRevisions, (array)($focusProduct['revision_options'] ?? []));
}
$check(
    count($focusRevisions) >= 1 && count($focusMolds) >= 1,
    'workspace offers organization-scoped mold and released-revision choices'
);

// AC2: unauthorized, read-only and out-of-assignment users cannot create.
$GLOBALS['leaderPlanContext']['access_profiles'] = ['readonly_observer'];
$expectRejected($planInput(), 'operator.production.error.unauthorized', 'read-only profile cannot create a plan');
$GLOBALS['leaderPlanContext']['access_profiles'] = ['production_coordination'];
$assignmentScope([999999], [999999]);
$expectRejected($planInput(), 'operator.production.error.record_denied', 'out-of-assignment machine and Product are denied');
$GLOBALS['leaderPlanModuleAllowed'] = false;
$expectRejected($planInput(), 'operator.production.error.unauthorized', 'missing Production module authority is denied');
$GLOBALS['leaderPlanModuleAllowed'] = true;
$assignmentScope([$machineA], [$productA]);

// AC3: foreign-organization, NULL-owned, inactive and forged selections.
$assignmentScope([$machineB], [$productB]);
$expectRejected($planInput(['machine_id' => $machineB, 'product_id' => $productB]), 'operator.production.error.organization_denied', 'foreign-organization machine and Product are denied');
$assignmentScope([$machineLegacy], [$productA]);
$expectRejected($planInput(['machine_id' => $machineLegacy]), 'operator.production.error.organization_denied', 'NULL-owned machine is denied');
$assignmentScope([$machineA], [$productLegacy]);
$expectRejected($planInput(['product_id' => $productLegacy]), 'operator.production.error.organization_denied', 'NULL-owned Product is denied');
$assignmentScope([$machineInactive], [$productA]);
$expectRejected($planInput(['machine_id' => $machineInactive]), 'operator.production.error.record_missing', 'inactive machine is denied');
$assignmentScope([$machineA], [$productInactive]);
$expectRejected($planInput(['product_id' => $productInactive]), 'operator.production.error.record_missing', 'inactive Product is denied');
$assignmentScope([$machineA], [$productA]);
$forgedPlanId = ProductionOperationService::createOperatorPlan($planInput([
    'organization_id' => $orgB,
    'mold_id' => $moldA1,
    'mold_revision_id' => $revisionReleased,
]), $leader);
$forgedPlan = DB::fetchOne('SELECT organization_id FROM production_plans WHERE id=? LIMIT 1', [$forgedPlanId]);
$check(
    (int)($forgedPlan['organization_id'] ?? 0) === $orgA,
    'submitted organization identity cannot override the admitted organization'
);

// AC4: draft, missing and mismatched mold revisions.
$expectRejected($planInput(['mold_revision_id' => $revisionDraft]), 'operator.production.error.revision_admission_failed', 'draft revision is rejected');
$expectRejected($planInput(['mold_revision_id' => null]), 'operator.production.error.revision_incomplete', 'missing revision is rejected');
$expectRejected($planInput(['mold_id' => null]), 'operator.production.error.revision_incomplete', 'missing mold is rejected');
$expectRejected($planInput(['mold_id' => $moldA1, 'mold_revision_id' => $revisionA2]), 'operator.production.error.revision_admission_failed', 'mismatched mold and revision are rejected');
$expectRejected($planInput(['mold_id' => $moldA2, 'mold_revision_id' => $revisionA2]), 'operator.production.error.revision_admission_failed', "another Product's revision is rejected");

// Selector admission: only active, organization-owned, in-scope records.
$assignmentScope(
    [$machineA, $machineLegacy, $machineInactive, $machineB],
    [$productA, $productA2, $productB, $productLegacy, $productInactive]
);
$selectorFocus = ProductionOperationService::operatorFocus(date('Y-m-d'), $leader);
$selectorProductIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($selectorFocus['products'] ?? []));
$selectorMachineIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($selectorFocus['machines'] ?? []));
$check(
    in_array($productA, $selectorProductIds, true)
    && !in_array($productB, $selectorProductIds, true)
    && !in_array($productLegacy, $selectorProductIds, true)
    && !in_array($productInactive, $selectorProductIds, true),
    'Product selector admits only active organization-owned records'
);
$check(
    in_array($machineA, $selectorMachineIds, true)
    && !in_array($machineLegacy, $selectorMachineIds, true)
    && !in_array($machineInactive, $selectorMachineIds, true)
    && !in_array($machineB, $selectorMachineIds, true),
    'machine selector admits only active records of an admitted Product organization'
);
$assignmentScope([$machineA], [$productA]);

// Malformed mold/revision input never falls back to ordinary creation.
$expectRejected(
    $planInput(['mold_id' => ['forged'], 'mold_revision_id' => null]),
    'operator.production.error.revision_incomplete',
    'non-scalar mold selection is rejected'
);
$expectRejected(
    $planInput(['mold_id' => 'not-an-id', 'mold_revision_id' => null]),
    'operator.production.error.revision_incomplete',
    'malformed mold identifier is rejected'
);
$expectRejected(
    $planInput(['mold_id' => 0, 'mold_revision_id' => 0]),
    'operator.production.error.revision_incomplete',
    'zero mold and revision identifiers are rejected'
);
$expectRejected(
    $planInput(['mold_id' => null, 'mold_revision_id' => ['forged']]),
    'operator.production.error.revision_incomplete',
    'non-scalar revision selection is rejected'
);
$expectRejected(
    $planInput(['mold_id' => null, 'mold_revision_id' => null, 'ipm_assumptions' => ['yield_pct' => 98]]),
    'operator.production.error.revision_incomplete',
    'assumptions without a pinned revision are rejected'
);
$expectRejected(
    $planInput(['mold_id' => '   ', 'mold_revision_id' => null]),
    'operator.production.error.revision_incomplete',
    'whitespace mold selection is rejected'
);
$expectRejected(
    $planInput(['mold_id' => null, 'mold_revision_id' => '  ']),
    'operator.production.error.revision_incomplete',
    'whitespace revision selection is rejected'
);

// AC6: ordinary planning behavior is preserved and explicitly unpinned.
$ordinaryPlanId = ProductionOperationService::createOperatorPlan([
    'plan_date' => date('Y-m-d'),
    'machine_id' => $machineA,
    'product_id' => $productA,
    'planned_qty' => '5.00',
    'notes' => 'ordinary plan',
    'added_by' => 'leader-probe',
    'mold_id' => null,
    'mold_revision_id' => null,
], $leader);
$ordinaryPlan = DB::fetchOne('SELECT organization_id, mold_revision_id FROM production_plans WHERE id=? LIMIT 1', [$ordinaryPlanId]);
$check(
    (int)($ordinaryPlan['mold_revision_id'] ?? 0) === 0,
    'ordinary planning remains available without a pinned revision'
);
$ordinaryReadiness = ProductionPlanReadinessProjectionService::build($ordinaryPlanId, $context);
$check(
    ($ordinaryReadiness['state'] ?? '') === 'unavailable'
    && ($ordinaryReadiness['reason'] ?? '') === 'plan_not_available',
    'ordinary plan remains explicitly outside organization-scoped readiness (documented policy boundary)'
);
$secondPinned = ProductionOperationService::createOperatorPlan($planInput(), $leader);
$check(
    $secondPinned > 0 && $secondPinned !== $pinnedPlanId,
    'pinned intake keeps working after ordinary planning'
);

// Foreign-organization disclosure and status authorization. Both
// organizations' genuine records are assigned, so only organization
// admission can explain the exclusion.


$assignmentScope([$machineA, $machineB], [$productA, $productB]);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status)
     VALUES (?,?,?,?,?,?)',
    [date('Y-m-d'), $machineB, $productB, $orgB, '7.00', 'Planned']
);
$assignmentScope([$machineA, $machineB], [$productA, $productB]);
$foreignPlanId = (int)DB::conn()->insert_id;
$discoveryFocus = ProductionOperationService::operatorFocus(date('Y-m-d'), $leader);
$discoveryIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($discoveryFocus['queue_rows'] ?? []));
$check(
    !in_array($foreignPlanId, $discoveryIds, true),
    'foreign-organization plan is not disclosed in the workspace queue'
);
$check(
    in_array($ordinaryPlanId, $discoveryIds, true),
    'NULL-owned ordinary plan remains visible in the workspace queue'
);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status)
     VALUES (?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productInactive, $orgA, '3.00', 'Planned']
);
$inactiveOwnedPlanId = (int)DB::conn()->insert_id;
$assignmentScope([$machineA], [$productA, $productInactive]);
$inactiveOwnedFocus = ProductionOperationService::operatorFocus(date('Y-m-d'), $leader);
$inactiveOwnedIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($inactiveOwnedFocus['queue_rows'] ?? []));
$selectorProductIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($inactiveOwnedFocus['products'] ?? []));
$check(
    in_array($inactiveOwnedPlanId, $inactiveOwnedIds, true),
    'positively owned plan remains visible when its Product is outside the active selector list'
);
$check(
    !in_array($productInactive, $selectorProductIds, true),
    'the inactive Product stays out of the selector list'
);
$inactiveOwnedStatus = ProductionOperationService::authorizeOperatorMutation('production_status', $inactiveOwnedPlanId, 'InProgress', $leader);
$check(
    $inactiveOwnedStatus['allowed'] === true,
    'positively owned plan status action is admitted by membership'
);
$assignmentScope([$machineA, $machineB], [$productA, $productB]);
$foreignStatus = ProductionOperationService::authorizeOperatorMutation('production_status', $foreignPlanId, 'InProgress', $leader);
$check(
    $foreignStatus['allowed'] === false && $foreignStatus['reason'] === 'operator_production_record_denied',
    'foreign-organization plan status action is denied'
);
$pinnedStatus = ProductionOperationService::authorizeOperatorMutation('production_status', $pinnedPlanId, 'InProgress', $leader);
$check($pinnedStatus['allowed'] === true, 'admitted pinned plan status action remains allowed');
$ordinaryStatus = ProductionOperationService::authorizeOperatorMutation('production_status', $ordinaryPlanId, 'InProgress', $leader);
$check($ordinaryStatus['allowed'] === true, 'NULL-owned ordinary plan status action is preserved');
$foreignApplyRejected = false;
try {
    ProductionOperationService::applyOperatorMutation($foreignPlanId, 'InProgress', $leader);
} catch (Throwable) {
    $foreignApplyRejected = true;
}
$check($foreignApplyRejected, 'foreign-organization status mutation cannot be applied');
$foreignPlanAfter = DB::fetchOne('SELECT status FROM production_plans WHERE id=? LIMIT 1', [$foreignPlanId]);
$check(
    (string)($foreignPlanAfter['status'] ?? '') === 'Planned',
    'rejected foreign-organization mutation persists no status change'
);
$assignmentScope([$machineA], [$productA]);

// Leader follow-up queue: same assignment and organization admission.
\Plugins\Workflow\Services\WorkflowGovernance::ensureSchema();
DB::query(
    'UPDATE production_plans SET approval_status=? WHERE id IN (?,?,?)',
    ['Pending Approval', $pinnedPlanId, $ordinaryPlanId, $foreignPlanId]
);
$followUp = \Plugins\ProductionPlans\Services\ProductionPlanFollowUpService::forUser($leader, 20);
$followUpIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($followUp['rows'] ?? []));
$check(
    in_array($pinnedPlanId, $followUpIds, true) && in_array($ordinaryPlanId, $followUpIds, true),
    'follow-up queue includes admitted pinned and NULL-owned ordinary plans'
);
$check(
    !in_array($foreignPlanId, $followUpIds, true),
    'follow-up queue excludes foreign-organization plans'
);
$boundedFollowUp = \Plugins\ProductionPlans\Services\ProductionPlanFollowUpService::forUser($leader, 1);
$check(
    count((array)($boundedFollowUp['rows'] ?? [])) === 1,
    'follow-up queue honors its bound'
);
$GLOBALS['leaderPlanContext']['scope'] = ['machine_ids' => [-1], 'part_ids' => [-1]];
$deniedFollowUp = \Plugins\ProductionPlans\Services\ProductionPlanFollowUpService::forUser($leader, 20);
$check(
    ($deniedFollowUp['rows'] ?? []) === [],
    'follow-up queue fails closed for a denied assignment scope'
);
$assignmentScope([$machineA], [$productA]);

// Retrieval completeness: an eligible plan beyond the former pre-fetch.
for ($i = 0; $i < 65; $i++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, approval_status)
         VALUES (?,?,?,?,?,?,?)',
        ['2020-01-01', $machineA, $productA, $orgA, '1.00', 'Completed', 'Approved']
    );
}
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, approval_status)
     VALUES (?,?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, '2.00', 'Planned', 'Pending Approval']
);
$buriedPlanId = (int)DB::conn()->insert_id;
$completeFollowUp = \Plugins\ProductionPlans\Services\ProductionPlanFollowUpService::forUser($leader, 20);
$completeIds = array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($completeFollowUp['rows'] ?? []));
$check(
    in_array($buriedPlanId, $completeIds, true) && ($completeFollowUp['scanned'] ?? 0) > 60,
    'eligible follow-up plan is discoverable beyond the former retrieval limit',
    json_encode(['ids' => $completeIds, 'scanned' => $completeFollowUp['scanned'] ?? null, 'target' => $buriedPlanId], JSON_UNESCAPED_SLASHES)
);
$boundedFollowUp = \Plugins\ProductionPlans\Services\ProductionPlanFollowUpService::forUser($leader, 20, 10);
$check(
    ($boundedFollowUp['complete'] ?? true) === false
    && ($boundedFollowUp['reason'] ?? '') === 'scan_limit_reached',
    'bounded scan discloses when completeness is not established'
);

// M2: demand/stock/supply comparison on the existing authorities.
$comparisonNow = date('Y-m-d H:i:s');
$insertOrder = static function (int $productId, string $qty, string $requiredDate, string $usableStock, string $shortage, string $status, string $customer) use ($comparisonNow): void {
    DB::query(
        'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, coverage_last_recalculated_at, status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), $requiredDate, $customer, $productId, $qty, '80.00', 'Low', $shortage, $usableStock, $comparisonNow, $status]
    );
};
$insertOrder($productA, '10.00', date('Y-m-d', strtotime('-1 day')), '40.00', '5.00', 'Open', 'Customer A1');
$insertOrder($productA, '7.50', date('Y-m-d', strtotime('+2 days')), '40.00', '5.00', 'Open', 'Customer A2');
$insertOrder($productA, '100.00', date('Y-m-d', strtotime('-5 days')), '40.00', '5.00', 'Closed', 'Customer A Closed');
$insertOrder($productB, '99.00', date('Y-m-d', strtotime('-1 day')), '999.00', '99.00', 'Open', 'Customer B');
// Period boundaries: first day, last day, later and undated demand.
$insertOrder($productA, '1.00', date('Y-m-d', strtotime('+30 days')), '40.00', '0.00', 'Open', 'Window Last Day');
$insertOrder($productA, '2.00', date('Y-m-d', strtotime('+31 days')), '40.00', '0.00', 'Open', 'Later Day');
DB::query(
    'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, coverage_last_recalculated_at, status)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), null, 'Undated Customer', $productA, '3.00', '0.00', 'Low', '0.00', '40.00', null, 'Open']
);
// Never-recalculated coverage evidence: manual row without a recalculation stamp.
DB::query(
    'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)',
    ['Leader intake Uncalculated Product', 'LP-UNCALC-' . $suffix, $orgA]
);
$productUncalculated = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, status)
     VALUES (?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), date('Y-m-d'), 'Uncalculated Customer', $productUncalculated, '6.00', '55.00', 'Low', '6.00', '12.00', 'Open']
);
// Foreign-machine planned intention against an admitted Product must be excluded.
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status)
     VALUES (?,?,?,?,?,?)',
    [date('Y-m-d'), $machineB, $productA, $orgA, '500.00', 'Planned']
);

DB::query(
    'INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, adjusted_qty, approved_qty, status)
     VALUES (?,?,?,?,?,?,?)',
    [$productA, date('Y-m-d'), 'production', '20.00', '18.00', '15.00', 'approved']
);
DB::query(
    'INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, adjusted_qty, approved_qty, status)
     VALUES (?,?,?,?,?,?,?)',
    [$productA, date('Y-m-d'), 'assembly', '10.00', null, null, 'calculated']
);
DB::query(
    'INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, adjusted_qty, approved_qty, status)
     VALUES (?,?,?,?,?,?,?)',
    [$productB, date('Y-m-d'), 'production', '77.00', null, null, 'calculated']
);
DB::query(
    'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)',
    ['Leader intake Conflict Product', 'LP-CONFLICT-' . $suffix, $orgA]
);
$productConflict = (int)DB::conn()->insert_id;
$insertOrder($productConflict, '1.00', date('Y-m-d'), '30.00', '0.00', 'Open', 'Conflict 1');
$insertOrder($productConflict, '2.00', date('Y-m-d'), '31.00', '0.00', 'Open', 'Conflict 2');
DB::query(
    'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)',
    ['Leader intake Historical Product', 'LP-HIST-' . $suffix, $orgA]
);
$productHistorical = (int)DB::conn()->insert_id;
$insertOrder($productHistorical, '4.00', date('Y-m-d', strtotime('-3 days')), '25.00', '4.00', 'Closed', 'Historical only');

$beforeComparisonCounts = [
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'entries' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_entries')['c'] ?? 0),
];
$assignmentScope([$machineA, $machineB], [$productA, $productB, $productConflict, $productHistorical, $productUncalculated]);
$comparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser($leader);
$comparisonByProduct = [];
foreach ((array)($comparison['rows'] ?? []) as $comparisonRow) {
    $comparisonByProduct[(int)($comparisonRow['product_id'] ?? 0)] = $comparisonRow;
}
$productComparison = $comparisonByProduct[$productA] ?? [];
$check(
    ($comparison['state'] ?? '') === 'available' && isset($comparisonByProduct[$productA]),
    'comparison is available for the admitted-member Product'
);
$check(
    !isset($comparisonByProduct[$productB]),
    'foreign-organization Product is excluded despite assignment'
);
$check(
    ($productComparison['open_order_demand']['value'] ?? '') === '23.50'
    && ($productComparison['open_order_demand']['record_count'] ?? 0) === 5,
    'open customer demand sums distinct open orders and excludes closed orders'
);
$check(
    ($productComparison['stock_observation']['value'] ?? '') === '40.00'
    && ($productComparison['stock_observation']['state'] ?? '') === 'recorded',
    'repeated stock snapshots are observed once, never summed'
);
$check(
    ($productComparison['shortage_observation']['value'] ?? '') === '10.00',
    'per-order shortage sums open orders only and excludes closed orders'
);
$check(
    ($productComparison['demand_buckets']['overdue']['value'] ?? '') === '10.00'
    && ($productComparison['demand_buckets']['in_window']['value'] ?? '') === '8.50',
    'demand is separated into overdue, planning-window and later buckets'
);
$check(
    array_key_exists('value', (array)($productComparison['part_demand']['qc'] ?? [])) && $productComparison['part_demand']['qc']['value'] === null,
    'missing QC demand is null evidence, not a verified zero'
);
$expectedPlannedCount = (int)(DB::fetchOne(
    "SELECT COUNT(*) AS c FROM production_plans pp INNER JOIN machines m ON m.id = pp.machine_id AND m.organization_id = pp.organization_id WHERE pp.product_id=? AND pp.organization_id=? AND pp.machine_id IN (?,?) AND LOWER(pp.status) NOT IN ('cancelled','completed','closed')",
    [$productA, $orgA, $machineA, $machineB]
)['c'] ?? 0);
$check(
    ($productComparison['planned_supply_intention']['record_count'] ?? -1) === $expectedPlannedCount,
    'planned intentions respect machine assignment scope and organization parity'
);
$check(
    ($productComparison['part_demand']['production']['value'] ?? '') === '15.00',
    'part demand uses the approved quantity'
);
$check(
    ($productComparison['part_demand']['assembly']['value'] ?? '') === '10.00',
    'part demand falls back to the system quantity when unadjusted'
);
$check(
    ($productComparison['part_demand']['qc']['state'] ?? '') === 'none',
    'missing QC part demand stays none, not a fabricated nonzero'
);
$check(
    (int)($productComparison['planned_supply_intention']['record_count'] ?? 0) >= 1,
    'planned supply intention is recorded separately from demand'
);
$check(
    (int)($productComparison['posted_actual']['record_count'] ?? 0) >= 0,
    'posted actual is presented as distinct evidence'
);
$check(
    ($productComparison['urgency']['state'] ?? '') === 'overdue',
    'earliest open required date drives descriptive urgency'
);
$check(
    ($comparison['complete'] ?? false) === true,
    'comparison scan establishes completeness within bounds'
);
$boundedComparison = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser($leader, null, null, 20, 1);
$check(
    ($boundedComparison['complete'] ?? true) === false
    && ($boundedComparison['reason'] ?? '') === 'scan_limit_reached',
    'bounded comparison scan discloses incomplete results'
);
$afterComparisonCounts = [
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'entries' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_entries')['c'] ?? 0),
];
$check(
    ($comparisonByProduct[$productConflict]['stock_observation']['state'] ?? '') === 'conflicted'
    && array_key_exists('value', (array)$comparisonByProduct[$productConflict]['stock_observation']) && $comparisonByProduct[$productConflict]['stock_observation']['value'] === null
    && count((array)($comparisonByProduct[$productConflict]['stock_observation']['values'] ?? [])) === 2,
    'conflicting stock observations are reported, never resolved to a fabricated value'
);
$check(
    ($productComparison['demand_buckets']['in_window']['value'] ?? '') === '8.50'
    && ($productComparison['demand_buckets']['later']['value'] ?? '') === '2.00'
    && ($productComparison['demand_buckets']['undated']['value'] ?? '') === '3.00'
    && ($productComparison['open_order_demand']['value'] ?? '') === '23.50',
    'demand buckets respect exact window boundaries and undated rows'
);
$check(
    ($comparisonByProduct[$productUncalculated]['coverage_observation']['reason'] ?? '') === 'coverage_never_calculated'
    && array_key_exists('value', (array)$comparisonByProduct[$productUncalculated]['coverage_observation']) && $comparisonByProduct[$productUncalculated]['coverage_observation']['value'] === null
    && ($comparisonByProduct[$productUncalculated]['stock_observation']['reason'] ?? '') === 'observation_timestamp_missing',
    'never-calculated coverage and untimestamped stock remain unavailable'
);
$expectedPosted = (string)(DB::fetchOne(
    "SELECT COALESCE(SUM(pe.good_qty),0) AS v FROM production_entries pe INNER JOIN machines m ON m.id = pe.machine_id AND m.organization_id = pe.organization_id WHERE pe.product_id=? AND pe.organization_id=? AND pe.machine_id IN (?,?) AND pe.production_date BETWEEN ? AND ? AND pe.status='Posted'",
    [$productA, $orgA, $machineA, $machineB, date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))]
)['v'] ?? '0');
$check(
    number_format((float)($productComparison['posted_actual']['value'] ?? '0'), 2, '.', '') === number_format((float)$expectedPosted, 2, '.', ''),
    'posted actual equals the exact admitted Posted sum for the Product'
);
$check(
    ($comparisonByProduct[$productHistorical]['stock_observation']['reason'] ?? '') === 'only_closed_order_evidence'
    && ($comparisonByProduct[$productHistorical]['open_order_demand']['state'] ?? '') === 'none',
    'closed-only history does not establish current stock or demand'
);
// M3A: revision-pinned material estimate through the established calculator.
$materialPlanId = ProductionOperationService::createOperatorPlan($planInput([
    'mold_id' => $moldA1,
    'mold_revision_id' => $revisionMaterial,
    'planned_qty' => '25.00',
]), $leader);
$materialPlan = DB::fetchOne('SELECT ipm_calculation_snapshot FROM production_plans WHERE id=? LIMIT 1', [$materialPlanId]);
$materialSnapshot = json_decode((string)($materialPlan['ipm_calculation_snapshot'] ?? ''), true);
$materialRequirement = is_array($materialSnapshot['material_requirement'] ?? null) ? $materialSnapshot['material_requirement'] : [];
$check(
    ($materialRequirement['status'] ?? '') === 'calculated'
    && ($materialRequirement['reason'] ?? '') === 'revision_pinned_material_estimate',
    'pinned admission stores a calculated material estimate'
);
$check(
    ($materialRequirement['gross_material'] ?? '') === '0.5330'
    && ($materialRequirement['unit'] ?? '') === 'kg',
    'material estimate matches the established calculator arithmetic',
    json_encode($materialRequirement, JSON_UNESCAPED_SLASHES)
);
$materialReadiness = ProductionPlanReadinessProjectionService::build($materialPlanId, $context);
$materialLane = (array)($materialReadiness['resources']['material_requirements'] ?? []);
$check(
    ($materialLane['state'] ?? '') === 'historical_evidence'
    && ($materialLane['estimate']['gross_material'] ?? '') === '0.5330'
    && ($materialLane['semantics'] ?? '') === 'material_estimate_only',
    'readiness exposes the pinned estimate descriptively'
);
$check(
    ($materialReadiness['release']['state'] ?? '') === 'not_authorized',
    'material estimate never establishes release authority'
);
$liveLane = (array)($materialReadiness['resources']['material_live_estimate'] ?? []);
$check(
    ($liveLane['state'] ?? '') === 'available'
    && ($liveLane['semantics'] ?? '') === 'live_material_estimate_only'
    && ($liveLane['calculation']['gross_material'] ?? '') === '0.5330'
    && ($liveLane['mapping']['rate'] ?? '') === '0.0200'
    && ($liveLane['mapping']['unit'] ?? '') === 'kg'
    && ($liveLane['reference_date'] ?? '') === '2026-01-01',
    'live estimate is separately labeled with mapping, rate, unit and reference date',
    json_encode($liveLane, JSON_UNESCAPED_SLASHES)
);
DB::query('UPDATE production_plans SET planned_qty=? WHERE id=?', ['50.00', $materialPlanId]);
$changedReadiness = ProductionPlanReadinessProjectionService::build($materialPlanId, $context);
$check(
    ($changedReadiness['resources']['material_requirements']['estimate']['gross_material'] ?? '') === '0.5330'
    && ($changedReadiness['resources']['material_requirements']['estimate']['target_good_parts'] ?? '') === '25.0000',
    'historical estimate never rewrites after the plan quantity changes'
);
$check(
    ($changedReadiness['resources']['material_live_estimate']['calculation']['gross_material'] ?? '') === '1.0250',
    'live estimate recomputes for the current planned quantity'
);
$unmappedLive = (array)($readiness['resources']['material_live_estimate'] ?? []);
$check(
    ($unmappedLive['state'] ?? '') === 'unavailable'
    || ($unmappedLive['state'] ?? '') === 'unresolved',
    'pinned plan without a material mapping keeps the live lane unavailable'
);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id, mold_revision_no, planned_qty, status)
     VALUES (?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, $revisionA2, $moldA2, 1, '10.00', 'Planned']
);
$mismatchPlanId = (int)DB::conn()->insert_id;
$mismatchReadiness = ProductionPlanReadinessProjectionService::build($mismatchPlanId, $context);
$mismatchLive = (array)($mismatchReadiness['resources']['material_live_estimate'] ?? []);
$check(
    ($mismatchLive['state'] ?? '') === 'unavailable',
    'live estimate is unavailable for a mismatched pinned identity'
);
// M4A: capacity lane from the pinned IPM-035 calculation.
$capacityLane = (array)($materialReadiness['resources']['production_capacity'] ?? []);
$check(
    ($capacityLane['state'] ?? '') === 'calculated'
    && ($capacityLane['theoretical_output_per_hour'] ?? null) == 120.0
    && ($capacityLane['required_cycles'] ?? null) === 13
    && ($capacityLane['running_hours'] ?? null) == 0.2167
    && ($capacityLane['setup_hours'] ?? null) == 1.0
    && ($capacityLane['changeover_hours'] ?? null) == 0.5
    && ($capacityLane['total_hours'] ?? null) == 1.7167,
    'capacity lane matches exact cycle and duration arithmetic',
    json_encode($capacityLane, JSON_UNESCAPED_SLASHES)
);
$check(
    array_key_exists('state', (array)$capacityLane['margin']) && $capacityLane['margin']['state'] === null
    && ($capacityLane['catalog_capacity_per_hour'] ?? '') === '100.00'
    && ($capacityLane['semantics'] ?? '') === 'engineering_capacity_only',
    'margin stays null without a recorded assumption; catalog capacity stays separate evidence'
);
$capacityPlanArray = [
    'id' => 991, 'organization_id' => $orgA, 'product_id' => $productA, 'mold_id' => $moldA1,
    'mold_revision_id' => $revisionMaterial, 'mold_revision_no' => 6, 'planned_qty' => '25.00',
    'plan_date' => date('Y-m-d'), 'status' => 'Planned',
];
$capacityRevision = [
    'cycle_time_sec' => '60.00', 'effective_cavity_count' => 2,
    'setup_duration_sec' => '3600.00', 'mold_changeover_duration_sec' => '1800.00',
];
foreach ([['1.00', 'deficit'], ['5.00', 'surplus']] as [$availableHours, $expectedMargin]) {
    $scenarioCalc = \Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator::calculate(
        $capacityRevision,
        '25',
        ['available_machine_hours' => $availableHours],
        null
    );
    $scenario = ProductionPlanReadinessProjectionService::buildProjection(
        $capacityPlanArray,
        [],
        null,
        null,
        ['production_requirement' => $scenarioCalc],
        [],
        []
    );
    $scenarioLane = (array)($scenario['resources']['production_capacity'] ?? []);
    $check(
        ($scenarioLane['margin']['state'] ?? '') === $expectedMargin,
        'recorded available-hours scenario reports ' . $expectedMargin . ' margin only'
    );
}
$assignmentScope([$machineDown], [$productA]);
$planDownCapacity = ProductionOperationService::createOperatorPlan($planInput([
    'machine_id' => $machineDown, 'mold_id' => $moldA1, 'mold_revision_id' => $revisionMaterial,
]), $leader);
$assignmentScope([$machineA], [$productA]);
$downCapacityReadiness = ProductionPlanReadinessProjectionService::build($planDownCapacity, $context);
$check(
    ($downCapacityReadiness['resources']['production_capacity']['state'] ?? '') === 'calculated'
    && ($downCapacityReadiness['resources']['machine_availability']['state'] ?? '') === 'unavailable'
    && ($downCapacityReadiness['resources']['machine_compatibility']['state'] ?? '') === 'not_eligible',
    'engineering capacity stays independent of operational state and eligibility'
);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id, mold_revision_no, planned_qty, status)
     VALUES (?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, $revisionDraft, $moldA1, 2, '10.00', 'Planned']
);
$draftPlanId = (int)DB::conn()->insert_id;
$draftReadiness = ProductionPlanReadinessProjectionService::build($draftPlanId, $context);
$check(
    ($draftReadiness['resources']['material_live_estimate']['reason'] ?? '') === 'revision_not_released',
    'live material estimate requires a genuinely released revision'
);
$check(
    str_contains($editViewSource ?? '', 'production_capacity') || str_contains((string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/production_plans/edit.php'), 'production_capacity'),
    'edit view renders the production capacity block'
);

$editViewSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/production_plans/edit.php');
$check(
    str_contains($editViewSource, 'material_live_estimate') && str_contains($editViewSource, 'material_historical_title'),
    'edit view renders both historical and live material blocks'
);
$operatorViewSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/operator/production.php');
$check(
    str_contains($operatorViewSource, 'briefProductRow') && str_contains($operatorViewSource, 'mold_options') && str_contains($operatorViewSource, 'revision_options'),
    'operator create briefing scopes mold and revision options to the selected product (primary contract, supersedes legacy grouped selects)'
);
$plansIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/production_plans/index.php');
$check(
    str_contains($plansIndexSource, 'comparison.empty') && str_contains($plansIndexSource, 'recommendations.empty'),
    'plans workspace renders explicit empty states instead of vanishing panels'
);
$machineLeaderSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/Views/leader.php');
$check(
    str_contains($machineLeaderSource, '/apps/manufacturing/production-plans/approval-action'),
    'production workboard exposes the authorized submit action inline'
);
$qcLeaderSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/leader.php');
$check(
    str_contains($qcLeaderSource, '/apps/manufacturing/qc-entries/approval-action'),
    'qc workboard exposes approve and reject actions inline'
);
$check(
    preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', $machineLeaderSource) !== 1,
    'production workboard table headers are localized'
);
$check(
    !str_contains($machineLeaderSource, '| Done ') && !str_contains($machineLeaderSource, '| Balance '),
    'production workboard progress meta labels are localized'
);
$check(
    substr_count($machineLeaderSource, 'production-plans/edit?id=') >= 3,
    'workboard sections link rows directly to their plans'
);
$check(
    str_contains($plansIndexSource, "'InProgress'") && !str_contains($plansIndexSource, "'In Progress', 'Completed'"),
    'plans status filter uses stored status values'
);
$entriesIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views/index.php');
$check(
    !str_contains($entriesIndexSource, '<th>Last Activity</th>') && !str_contains($entriesIndexSource, '>Part 360</a>'),
    'production entries index labels are localized'
);
$qcIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/index.php');
$check(
    str_contains($qcIndexSource, "['Draft', 'Open', 'Closed', 'Recheck']"),
    'qc entries status filter enumerates stored statuses'
);
$dailyIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Views/index.php');
$check(
    str_contains($dailyIndexSource, "['Open', 'Closed', 'Completed', 'Cancelled']"),
    'daily orders status filter enumerates stored statuses'
);
$assemblyDetailSource3 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/detail.php');
$dispatchEditSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/edit.php');
$qcEditSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/edit.php');
$reportViewsClean = true;
foreach ([
    APP_ROOT . '/apps/Manufacturing/modules/Ledger/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/Machines/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/Products/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/Coverage/Views/report.php',
] as $reportViewPath) {
    if (preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', (string)file_get_contents($reportViewPath)) === 1) {
        $reportViewsClean = false;
    }
}
$check($reportViewsClean, 'module report table headers are localized');
$materialReportClean = preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Views/report.php')) !== 1
    && preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Views/report.php')) !== 1;
$check($materialReportClean, 'material and QC plan report headers are localized');
$part360Source = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Products/Views/part_360.php');
$check(
    preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', $part360Source) !== 1,
    'part 360 table headers are localized'
);
$materialViewsClean = true;
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Views/materials/*.php') ?: [] as $materialViewPath) {
    if (preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', (string)file_get_contents($materialViewPath)) === 1) {
        $materialViewsClean = false;
        break;
    }
}
$check($materialViewsClean, 'material workspace table headers are localized');
$reportCountClean = true;
foreach ([
    APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/report.php',
] as $countReportView) {
    if (preg_match('/<th[^>]*>Count<\/th>/', (string)file_get_contents($countReportView)) === 1) {
        $reportCountClean = false;
    }
}
$check($reportCountClean, 'assembly/dispatch/QC report Count headers are localized');
$check(
    !str_contains($assemblyDetailSource3, '<th>Reason / Note</th>')
    && !str_contains($dispatchEditSource, '>Activity Timeline</h3>')
    && !str_contains($qcEditSource, '<th>Changes</th>'),
    'assembly and entry timeline headers are localized'
);
$assemblyIndexSource2 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/index.php');
$assemblyDetailSource2 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/detail.php');
$entriesEditSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$reportViewsClean = true;
foreach ([
    APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/report.php',
    APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/report.php',
] as $reportView) {
    $reportSource = (string)file_get_contents($reportView);
    if (preg_match('/<th>[A-Z][A-Za-z ]+<\/th>/', $reportSource) === 1) {
        $reportViewsClean = false;
    }
}
$check($reportViewsClean, 'leader report table headers are localized');
$check(
    !str_contains($assemblyIndexSource2, '<th>Plan Date</th>')
    && !str_contains($assemblyDetailSource2, '<th>When</th>')
    && !str_contains($entriesEditSource, '>Activity Timeline</h3>'),
    'assembly and production-entry timeline headers are localized'
);
$assemblyDetailSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/detail.php');
$qcPlansIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Views/index.php');
$check(
    !str_contains($assemblyDetailSource, '>Part 360</a>') && !str_contains($qcPlansIndexSource, '>Part 360</a>'),
    'assembly and QC plan views localize the product-360 action'
);
$assemblyIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/index.php');
$dispatchIndexSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/index.php');
$check(
    !str_contains($assemblyIndexSource, '>Date</label>') && !str_contains($assemblyIndexSource, '>All</option>'),
    'assembly plans filter labels are localized'
);
$check(
    str_contains($dispatchIndexSource, "['Draft', 'Ready', 'Partial', 'Hold', 'Blocked', 'Dispatched', 'Cancelled']")
    && !str_contains($dispatchIndexSource, '<th>Last Activity</th>'),
    'dispatch status filter enumerates stored statuses and headers are localized'
);
$check(
    !str_contains($machineLeaderSource, '/ops/approval-inbox')
    && !str_contains($qcLeaderSource, '/ops/approval-inbox'),
    'leader workboards carry no inaccessible approval-inbox links'
);
$dispatchLeaderSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/leader.php');
$roleDashboardSource = (string)file_get_contents(APP_ROOT . '/plugins/Base/Views/ops/role_dashboard.php');
$hostSurfaceLinkSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Services/HostSurfaceContributionService.php');
$check(
    !str_contains($qcLeaderSource, 'href="/daily-orders')
    && !str_contains($dispatchLeaderSource, 'href="/qc-entries')
    && !str_contains($roleDashboardSource, "'url' => '/manufacturing/")
    && !str_contains($hostSurfaceLinkSource, "'url' => '/manufacturing/"),
    'leader surfaces link to canonical routes without legacy aliases'
);
$hostSurfaceSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Services/HostSurfaceContributionService.php');
$check(
    substr_count($hostSurfaceSource, "'mini_action'") >= 8,
    'leader dashboard cards carry canonical drill-down actions'
);
$assemblyRoutesSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/routes.php');
$qcPlanRoutesSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/routes.php');
$check(
    !str_contains($assemblyRoutesSource, "requireAppAccess('manufacturing')")
    && !str_contains($qcPlanRoutesSource, "requireAppAccess('manufacturing')"),
    'assembly approve and QC plan routes use module route access'
);

// M4B1: current-quantity capacity and workforce requirement.
$liveCapacity = (array)($changedReadiness['resources']['production_capacity_live'] ?? []);
$liveCalc = (array)($liveCapacity['calculation'] ?? []);
$check(
    ($liveCapacity['state'] ?? '') === 'available'
    && ($liveCalc['required_cycles'] ?? null) === 25
    && ($liveCalc['total_hours'] ?? null) == 1.9167
    && ($liveCalc['target_good_parts'] ?? null) == 50.0,
    'live capacity recomputes cycles and machine hours for the current quantity',
    json_encode($liveCapacity, JSON_UNESCAPED_SLASHES)
);
$historicalCapacity = (array)($changedReadiness['resources']['production_capacity'] ?? []);
$check(
    ($historicalCapacity['required_cycles'] ?? null) === 13
    && ($historicalCapacity['total_hours'] ?? null) == 1.7167,
    'historical capacity stays pinned to the recorded target'
);
$check(
    ($liveCapacity['labor']['state'] ?? '') === 'unavailable'
    && array_key_exists('required_operator_hours', (array)($liveCapacity['labor'] ?? [])) && $liveCapacity['labor']['required_operator_hours'] === null,
    'workforce requirement stays unavailable without a recorded staffing assumption'
);
$workforceRevision = \Plugins\InjectionMolding\Services\MoldRevisionReadService::findByRevisionId($revisionMaterial, $moldA1, $context);
$workforceAssumptions = ['operators_per_machine' => 2, 'shift_duration_hours' => 8, 'available_machine_hours' => 5];
$workforceCalc = \Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator::calculate($workforceRevision ?? [], '25', $workforceAssumptions, null);
$workforcePinned = \Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService::buildPinnedFields(
    $workforceRevision ?? [],
    $context,
    $workforceAssumptions,
    $workforceCalc
);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id, mold_revision_no, ipm_revision_released_at, ipm_revision_released_by_user_id, ipm_contract_version, ipm_engineering_snapshot, ipm_assumptions_snapshot, ipm_calculation_snapshot, planned_qty, status)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, $workforcePinned['mold_revision_id'], $workforcePinned['mold_id'], $workforcePinned['mold_revision_no'], $workforcePinned['ipm_revision_released_at'], $workforcePinned['ipm_revision_released_by_user_id'], $workforcePinned['ipm_contract_version'], $workforcePinned['ipm_engineering_snapshot'], $workforcePinned['ipm_assumptions_snapshot'], $workforcePinned['ipm_calculation_snapshot'], '50.00', 'Planned']
);
$workforcePlanId = (int)DB::conn()->insert_id;
$workforceReadiness = ProductionPlanReadinessProjectionService::build($workforcePlanId, $context);
$check(
    ($workforceReadiness['resources']['production_capacity']['labor']['required_operator_hours'] ?? null) == 3.4334,
    'historical operator-hours use the recorded two-operator assumption'
);
$check(
    ($workforceReadiness['resources']['production_capacity_live']['labor']['required_operator_hours'] ?? null) == 3.8334
    && ($workforceReadiness['resources']['production_capacity_live']['calculation']['required_cycles'] ?? null) === 25,
    'live operator-hours recompute for the current quantity at two operators'
);
$check(
    ($workforceReadiness['resources']['production_capacity_live']['labor']['availability'] ?? '') === 'unavailable',
    'workforce requirement never asserts workforce availability'
);
$check(
    ($mismatchReadiness['resources']['production_capacity_live']['state'] ?? '') === 'unavailable',
    'live capacity fails closed for a mismatched pinned identity'
);
$check(
    ($productComparison['shortage_observation']['state'] ?? '') === 'incomplete'
    && ($productComparison['shortage_observation']['uncalculated_count'] ?? 0) === 1,
    'mixed recalculation coverage keeps shortage incomplete, never silently complete'
);
$check(
    ($comparisonByProduct[$productUncalculated]['shortage_observation']['state'] ?? '') === 'unavailable'
    && array_key_exists('value', (array)$comparisonByProduct[$productUncalculated]['shortage_observation'])
    && $comparisonByProduct[$productUncalculated]['shortage_observation']['value'] === null,
    'never-calculated shortage is unavailable, not a fabricated zero'
);
$check(
    $afterComparisonCounts === $beforeComparisonCounts,
    'comparison performs no business-record mutations'
);
$assignmentScope([$machineA], [$productA]);

// M5A: explainable recommendations from existing evidence lanes.
$revisionIncompatibleM5 = $insertRevision($moldA1, $orgA, 7, 'released', $leaderId, ['min_clamp_ton_required' => '500.00']);
$planIncompatibleM5 = ProductionOperationService::createOperatorPlan($planInput([
    'mold_id' => $moldA1, 'mold_revision_id' => $revisionIncompatibleM5,
]), $leader);
$deficitAssumptions = ['operators_per_machine' => 2, 'shift_duration_hours' => 8, 'available_machine_hours' => 1.0];
$deficitCalc = \Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator::calculate($workforceRevision ?? [], '25', $deficitAssumptions, null);
$deficitPinned = \Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService::buildPinnedFields(
    $workforceRevision ?? [],
    $context,
    $deficitAssumptions,
    $deficitCalc
);
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id, mold_revision_no, ipm_revision_released_at, ipm_revision_released_by_user_id, ipm_contract_version, ipm_engineering_snapshot, ipm_assumptions_snapshot, ipm_calculation_snapshot, planned_qty, status)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, $deficitPinned['mold_revision_id'], $deficitPinned['mold_id'], $deficitPinned['mold_revision_no'], $deficitPinned['ipm_revision_released_at'], $deficitPinned['ipm_revision_released_by_user_id'], $deficitPinned['ipm_contract_version'], $deficitPinned['ipm_engineering_snapshot'], $deficitPinned['ipm_assumptions_snapshot'], $deficitPinned['ipm_calculation_snapshot'], '50.00', 'Planned']
);
$planDeficitM5 = (int)DB::conn()->insert_id;
$assignmentScope([$machineA, $machineDown], [$productA]);
$beforeRecommendationCounts = [
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
];
$recommendations = \Plugins\ProductionPlans\Services\ProductionPlanningRecommendationService::forUser($leader);
$recommendationKinds = array_map(static fn (array $row): string => (string)($row['kind'] ?? ''), (array)($recommendations['rows'] ?? []));
$recommendationsByPlan = [];
foreach ((array)($recommendations['rows'] ?? []) as $recommendationRow) {
    $recommendationsByPlan[(int)($recommendationRow['plan_id'] ?? 0)][] = $recommendationRow;
}
$check(
    ($recommendations['state'] ?? '') === 'available',
    'recommendations are available for the admitted leader'
);
$check(
    in_array('overdue_demand', $recommendationKinds, true),
    'overdue recorded demand produces an evidence-linked recommendation'
);
$check(
    in_array('recorded_shortage', $recommendationKinds, true),
    'recorded shortage on open orders produces a recommendation'
);
$check(
    count(array_filter((array)($recommendations['rows'] ?? []), static fn (array $row): bool => (int)($row['product_id'] ?? 0) === $productB)) === 0,
    'foreign-organization Product produces no recommendation'
);
$downKinds = array_map(static fn (array $row): string => (string)$row['kind'], $recommendationsByPlan[$planDownCapacity] ?? []);
$check(
    in_array('machine_disruption', $downKinds, true),
    'down machine with open intervention produces a disruption recommendation'
);
$incompatibleKinds = array_map(static fn (array $row): string => (string)$row['kind'], $recommendationsByPlan[$planIncompatibleM5] ?? []);
$check(
    in_array('machine_incompatibility', $incompatibleKinds, true),
    'represented incompatibility produces a critical recommendation'
);
$deficitKinds = array_map(static fn (array $row): string => (string)$row['kind'], $recommendationsByPlan[$planDeficitM5] ?? []);
$check(
    in_array('capacity_deficit', $deficitKinds, true),
    'live margin deficit under a recorded assumption produces a recommendation'
);
$check(
    in_array('missing_evidence', $recommendationKinds, true),
    'unknown evidence produces investigation recommendations, not critical conclusions'
);
$afterRecommendationCounts = [
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
];
$check(
    in_array('unsupported_demand', $recommendationKinds, true),
    'timely intentions below recorded demand produce an unsupported-demand recommendation'
);
$check(
    in_array('replanning_review', $recommendationKinds, true),
    'intentions scheduled after the required date produce a replanning review'
);
$timelyOverdue = (array)($productComparison['timely_intentions']['overdue'] ?? []);
$lateOverdue = (array)($productComparison['late_intentions']['overdue'] ?? []);
$check(
    ($timelyOverdue['cutoff'] ?? '') === date('Y-m-d', strtotime('-1 day'))
    && ($lateOverdue['state'] ?? '') === 'recorded',
    'timely and late intentions are separated by the required-date cutoff'
);
$terminalPlanBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0);
$plannedBeforeTerminal = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser($leader);
$plannedBeforeTerminalValue = '';
foreach ((array)($plannedBeforeTerminal['rows'] ?? []) as $candidateRow) {
    if ((int)($candidateRow['product_id'] ?? 0) === $productA) {
        $plannedBeforeTerminalValue = (string)($candidateRow['planned_supply_intention']['value'] ?? '');
        break;
    }
}
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status)
     VALUES (?,?,?,?,?,?)',
    [date('Y-m-d'), $machineA, $productA, $orgA, '999.00', 'Completed']
);
$terminalPlanId = (int)DB::conn()->insert_id;
$afterTerminal = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser($leader);
$afterTerminalRow = [];
foreach ((array)($afterTerminal['rows'] ?? []) as $candidateRow) {
    if ((int)($candidateRow['product_id'] ?? 0) === $productA) {
        $afterTerminalRow = $candidateRow;
        break;
    }
}
$check(($afterTerminalRow['planned_supply_intention']['value'] ?? '') === $plannedBeforeTerminalValue,
    'terminal completed plans do not count as timely intentions');
$check($terminalPlanBefore + 1 === (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'terminal fixture persisted only by the probe setup');
$check($afterRecommendationCounts === $beforeRecommendationCounts,
    'recommendation reads perform no business-record mutations');
$assignmentScope([$machineA], [$productA]);

if (is_dir($productsFixture)) {
    foreach (glob($productsFixture . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($productsFixture);
}

echo sprintf("Leader plan intake qualification: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
