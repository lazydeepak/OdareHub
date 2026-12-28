<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the read-only
 * ProductionDisruptionImpactService (Pass 170): for an admitted plan,
 * same-machine and same-mold sibling impact, material shortfall
 * estimates against global-pool on-hand, explicit unknown people/
 * alternatives lanes, organization isolation, assignment-scope
 * filtering, and terminal-plan exclusion. The membership context object
 * stands in for the caller's resolver-produced evidence (the production
 * caller only invokes this inside its admitted branch).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: disruption impact authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionDisruptionImpactService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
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

$productsFixture = APP_ROOT . '/storage/disruption-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.assembly_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/migrations');
$migration->runMigrations('manufacturing.assembly_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations');
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.part_machine_map', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations');
$migration->runMigrations('manufacturing.injection_molding', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations');
\Plugins\MaterialManagement\Services\MaterialSchemaService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Disruption ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['disruption-' . $suffix . '@example.test', 'not-used', 'disrupt' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$actorId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorId, $orgA, 'active']);
$contextA = new \Apps\Platform\Services\OrganizationMembershipContext($actorId, $orgA, 'probe-fingerprint-a');
$contextB = new \Apps\Platform\Services\OrganizationMembershipContext($actorId, $orgB, 'probe-fingerprint-b');

$insertProduct = static function (?int $organizationId, string $label): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$label, $label . '-' . bin2hex(random_bytes(3)), $organizationId]);
    return (int)DB::conn()->insert_id;
};
$productA1 = $insertProduct($orgA, 'Disruption A1');
$productA2 = $insertProduct($orgA, 'Disruption A2');
$productB1 = $insertProduct($orgB, 'Disruption B1');

$insertMachine = static function (?int $organizationId, string $label): int {
    DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['DM-' . $label . '-' . bin2hex(random_bytes(2)), 'Disruption Machine ' . $label, $organizationId, 'Available']);
    return (int)DB::conn()->insert_id;
};
$machineA = $insertMachine($orgA, 'A');
$machineB = $insertMachine($orgB, 'B');

DB::query('INSERT INTO part_molds (product_id, mold_code, mold_name, organization_id) VALUES (?,?,?,?)', [$productA1, 'DM-MOLD-' . $suffix, 'Disruption Mold', $orgA]);
$moldId = (int)DB::conn()->insert_id;

DB::query('INSERT INTO materials (material_number, material_name, material_code, uom, unit, is_active) VALUES (?,?,?,?,?,1)', ['DM-MAT-' . $suffix, 'Disruption Resin', 'DM-MAT-' . $suffix, 'kg', 'kg']);
$materialId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO part_material_map (product_id, material_id, qty_per_part, sequence_no, is_active) VALUES (?,?,?,?,1)', [$productA1, $materialId, 2.0, 1]);
DB::query("INSERT INTO material_ledger (material_id, movement_type, qty_delta, reserved_delta, reference_type, notes, updated_by) VALUES (?, 'opening', 50, 0, 'probe_opening', 'opening', ?)", [$materialId, $actorId]);

$insertPlan = static function (int $orgId, int $machineId, int $productId, float $plannedQty, string $status, ?int $moldId = null): int {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id, mold_id) VALUES (?, ?, ?, ?, 1, ?, ?, ?)',
        [date('Y-m-d'), $machineId, $productId, $plannedQty, $status, $orgId, $moldId]
    );
    return (int)DB::conn()->insert_id;
};
$insertPosted = static function (int $planId, int $orgId, int $machineId, int $productId, float $goodQty): void {
    DB::query(
        "INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id, production_plan_id) VALUES (?, 'Day', ?, ?, ?, 0, ?, 'Posted', ?, ?)",
        [date('Y-m-d'), $machineId, $productId, $goodQty, $goodQty, $orgId, $planId]
    );
};

$target = $insertPlan($orgA, $machineA, $productA1, 50, 'Planned', $moldId);
$insertPosted($target, $orgA, $machineA, $productA1, 10);
$siblingMachine = $insertPlan($orgA, $machineA, $productA2, 20, 'Draft');
$insertPosted($siblingMachine, $orgA, $machineA, $productA2, 5);
$siblingMold = $insertPlan($orgA, $machineB, $productA1, 30, 'Planned', $moldId);
$foreignPlan = $insertPlan($orgB, $machineA, $productA1, 77, 'Planned', $moldId);
$completedPlan = $insertPlan($orgA, $machineA, $productA1, 60, 'Completed', $moldId);
$unpinnedPlan = $insertPlan($orgA, $machineA, $productA1, 5, 'Planned');

$impact = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::build($target, $contextA, []);
$check(($impact['state'] ?? '') === 'available', 'target: impact available for admitted plan');
$check(abs((float)($impact['plan']['remaining_qty'] ?? -1) - 40.0) < 0.001, 'target: remaining qty 40 (50 planned - 10 posted)', json_encode($impact['plan'] ?? null));

$machineSiblingIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($impact['machine']['siblings'] ?? []));
$check(($impact['machine']['state'] ?? '') === 'confirmed' && $machineSiblingIds === [$siblingMachine, $unpinnedPlan], 'machine: only same-org active siblings listed (foreign/completed excluded)', json_encode($machineSiblingIds));
$machineSibling = ($impact['machine']['siblings'] ?? [])[0] ?? [];
$check(abs((float)($machineSibling['remaining_qty'] ?? -1) - 15.0) < 0.001, 'machine: sibling remaining 15 (20 - 5 posted)', json_encode($machineSibling));

$moldSiblingIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($impact['mold']['siblings'] ?? []));
$check(($impact['mold']['state'] ?? '') === 'confirmed' && $moldSiblingIds === [$siblingMold], 'mold: only same-org active same-mold sibling listed', json_encode($moldSiblingIds));

$materialRows = (array)($impact['materials']['rows'] ?? []);
$materialRow = $materialRows[0] ?? [];
$check(($impact['materials']['state'] ?? '') === 'estimated' && count($materialRows) === 1, 'materials: one estimated row', json_encode($materialRow));
$check(abs((float)($materialRow['required_qty'] ?? -1) - 80.0) < 0.001 && abs((float)($materialRow['on_hand_qty'] ?? -1) - 50.0) < 0.001 && abs((float)($materialRow['shortfall_qty'] ?? -1) - 30.0) < 0.001, 'materials: required 80 vs on-hand 50 = shortfall 30', json_encode($materialRow));
$check(($impact['people']['state'] ?? '') === 'unknown' && ($impact['alternatives']['state'] ?? '') === 'unknown', 'people/alternatives explicitly unknown (no feasibility claim)');

$scoped = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::build($target, $contextA, ['part_ids' => [$productA1]]);
$scopedIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($scoped['machine']['siblings'] ?? []));
$check($scopedIds === [$unpinnedPlan], 'scope: part_ids restriction excludes other-part machine sibling', json_encode($scopedIds));

$wrongOrg = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::build($target, $contextB, []);
$check(($wrongOrg['state'] ?? '') === 'unavailable', 'isolation: foreign organization context unavailable (no disclosure)');

$unpinned = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::build($unpinnedPlan, $contextA, []);
$check(($unpinned['mold']['state'] ?? '') === 'not_pinned', 'unpinned plan: mold lane reports not_pinned', json_encode($unpinned['mold'] ?? null));

$byMachine = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMachine($machineA, $contextA, []);
$byMachineIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($byMachine['plans'] ?? []));
$check(($byMachine['state'] ?? '') === 'available', 'machine-centric: impact available for admitted machine');
$check($byMachineIds === [$target, $siblingMachine, $unpinnedPlan], 'machine-centric: affected plans are same-org active plans on the machine (foreign/completed/other-machine excluded)', json_encode($byMachineIds));
$check((int)(($byMachine['totals'] ?? [])['affected_count'] ?? -1) === 3 && abs((float)(($byMachine['totals'] ?? [])['remaining_qty'] ?? -1) - 60.0) < 0.001, 'machine-centric: totals count 3 / remaining 60', json_encode($byMachine['totals'] ?? null));
$targetRow = ($byMachine['plans'] ?? [])[0] ?? [];
$check(abs((float)($targetRow['pending_qc_qty'] ?? -1) - 10.0) < 0.001, 'machine-centric: target pending QC = posted good with no recorded checks (10)', json_encode($targetRow));
$wrongOrgMachine = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMachine($machineA, $contextB, []);
$check(($wrongOrgMachine['state'] ?? '') === 'unavailable', 'machine-centric: foreign organization context unavailable');
$scopedMachine = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMachine($machineA, $contextA, ['part_ids' => [$productA2]]);
$scopedMachineIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($scopedMachine['plans'] ?? []));
$check($scopedMachineIds === [$siblingMachine], 'machine-centric: part scope restricts affected plans', json_encode($scopedMachineIds));
$missingMachine = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMachine(999999, $contextA, []);
$check(($missingMachine['state'] ?? '') === 'unavailable', 'machine-centric: unknown machine unavailable');

$byMaterial = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMaterial($materialId, [$orgA], true, []);
$byMaterialIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($byMaterial['plans'] ?? []));
$check(($byMaterial['state'] ?? '') === 'available', 'material-centric: impact available for admitted material');
$check($byMaterialIds === [$target, $siblingMold, $unpinnedPlan], 'material-centric: affected plans are same-org active consumers (foreign/completed/other-product excluded)', json_encode($byMaterialIds));
$matTotals = (array)($byMaterial['totals'] ?? []);
$check((int)($matTotals['affected_count'] ?? -1) === 3 && abs((float)($matTotals['required_qty'] ?? -1) - 150.0) < 0.001 && abs((float)($matTotals['on_hand_qty'] ?? -1) - 50.0) < 0.001 && abs((float)($matTotals['shortfall_qty'] ?? -1) - 100.0) < 0.001, 'material-centric: totals required 150 vs on-hand 50 = shortfall 100', json_encode($matTotals));
$foreignMaterial = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMaterial($materialId, [$orgB], true, []);
$check((array)($foreignMaterial['plans'] ?? []) === [], 'material-centric: foreign organization sees no affected plans');
$scopedMaterial = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMaterial($materialId, [$orgA], true, ['part_ids' => [$productA2]]);
$check((array)($scopedMaterial['plans'] ?? []) === [], 'material-centric: part scope restricts affected plans');
$missingMaterial = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMaterial(999999, [$orgA], true, []);
$check(($missingMaterial['state'] ?? '') === 'unavailable', 'material-centric: unknown material unavailable');

DB::query("INSERT INTO ipm_mold_revisions (mold_id, organization_id, revision_no, status, mold_changeover_duration_sec) VALUES (?, ?, 1, 'draft', 1800)", [$moldId, $orgA]);
$moldRevisionId = (int)DB::conn()->insert_id;
DB::query('UPDATE production_plans SET mold_revision_id = ? WHERE id = ?', [$moldRevisionId, $target]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?, ?, ?, 1)', [$productA1, $machineA, $orgA]);
$productLegacy = $insertProduct(null, 'Disruption Legacy');
DB::query('INSERT INTO part_molds (product_id, mold_code, mold_name, organization_id) VALUES (?,?,?,NULL)', [$productLegacy, 'DM-LEGACY-' . $suffix, 'Legacy Mold']);
$legacyMoldId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id, mold_id) VALUES (?, ?, ?, 9, 1, ?, NULL, ?)', [date('Y-m-d'), $machineA, $productLegacy, 'Planned', $legacyMoldId]);
$legacyPlanId = (int)DB::conn()->insert_id;

$byMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold($moldId, $contextA, []);
$byMoldIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($byMold['plans'] ?? []));
$check(($byMold['state'] ?? '') === 'available', 'mold-centric: impact available for admitted mold');
$check($byMoldIds === [$target, $siblingMold], 'mold-centric: affected plans are same-org active pinned plans (foreign/completed excluded)', json_encode($byMoldIds));
$moldTarget = ($byMold['plans'] ?? [])[0] ?? [];
$moldSibling = ($byMold['plans'] ?? [])[1] ?? [];
$check(abs((float)($moldTarget['changeover_sec'] ?? -1) - 1800.0) < 0.001 && ($moldSibling['changeover_sec'] ?? null) === null, 'mold-centric: changeover known from pinned revision, unknown without revision', json_encode([$moldTarget['changeover_sec'] ?? null, $moldSibling['changeover_sec'] ?? null]));
$moldTotals = (array)($byMold['totals'] ?? []);
$check((int)($moldTotals['changeover_known_count'] ?? -1) === 1 && (int)($moldTotals['changeover_unknown_count'] ?? -1) === 1 && abs((float)($moldTotals['changeover_total_sec'] ?? -1) - 1800.0) < 0.001, 'mold-centric: changeover totals known1/unknown1/1800s', json_encode($moldTotals));
DB::query('UPDATE machines SET clamping_force_ton = 100, shot_capacity_g = 500, tie_bar_spacing_mm = ?, platen_size_mm = ?, min_mold_height_mm = 100, max_mold_height_mm = 500, capacity_per_hour = 10 WHERE id = ?', ['400x400', '400x400', $machineA]);
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active, clamping_force_ton, shot_capacity_g, tie_bar_spacing_mm, platen_size_mm, min_mold_height_mm, max_mold_height_mm) VALUES (?,?,?,?,1,20,500,?,?,100,500)', ['DM-A2-' . $suffix, 'Disruption Machine A2', $orgA, 'Available', '400x400', '400x400']);
$machineA2 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active, clamping_force_ton, shot_capacity_g, tie_bar_spacing_mm, platen_size_mm, min_mold_height_mm, max_mold_height_mm, capacity_per_hour) VALUES (?,?,?,?,1,100,500,?,?,100,500,10)', ['DM-A3-' . $suffix, 'Disruption Machine A3', $orgA, 'Available', '400x400', '400x400']);
$machineA3 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?, ?, ?, 1)', [$productA1, $machineA3, $orgA]);
DB::query('UPDATE ipm_mold_revisions SET min_clamp_ton_required = 50, min_shot_g_required = 100, mold_width_mm = 200, mold_height_mm = 200, mold_thickness_mm = 300 WHERE revision_id = ?', [$moldRevisionId]);
$insertIntervention = static function (int $machineId, string $reason, string $state, string $openedAt, ?string $closedAt) use ($orgA, $actorId): void {
    DB::query(
        'INSERT INTO machine_interventions (machine_id, organization_id, reason_code, intervention_state, opened_at, opened_by_user_id, closed_at, closed_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$machineId, $orgA, $reason, $state, $openedAt, $actorId, $closedAt, $closedAt === null ? null : $actorId]
    );
};
$insertIntervention($machineA, 'breakdown', 'closed', date('Y-m-d 08:00:00', strtotime('-1 day')), date('Y-m-d 09:00:00'));
$insertIntervention($machineA, 'maintenance', 'closed', date('Y-m-d 08:00:00', strtotime('-10 days')), date('Y-m-d 08:00:00', strtotime('-9 days')));
$insertIntervention($machineA, 'maintenance', 'open', date('Y-m-d 07:00:00'), null);
$insertIntervention($machineA2, 'breakdown', 'closed', date('Y-m-d 08:00:00', strtotime('-1 day')), date('Y-m-d 00:00:00'));
$insertIntervention($machineA, 'calibration', 'closed', date('Y-m-d 08:00:00', strtotime('-1 day')), date('Y-m-d 00:00:00'));
DB::query('UPDATE production_plans SET runtime = 8 WHERE id = ?', [$target]);
$byMoldAssessed = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold($moldId, $contextA, []);
$altMachines = (array)(($byMoldAssessed['alternatives'] ?? [])['machines'] ?? []);
$altById = [];
foreach ($altMachines as $altMachine) {
    if (is_array($altMachine)) {
        $altById[(int)($altMachine['machine_id'] ?? 0)] = $altMachine;
    }
}
$check(($byMoldAssessed['alternatives']['state'] ?? '') === 'assessed' && (int)(($byMoldAssessed['alternatives'] ?? [])['revision_id'] ?? 0) === $moldRevisionId, 'mold-fit: alternatives assessed against pinned revision', json_encode($byMoldAssessed['alternatives'] ?? null));
$check(($altById[$machineA]['classification'] ?? '') === 'compatible_represented' && ($altById[$machineA]['eligible'] ?? false) === true, 'mold-fit: adequate machine classified compatible (represented checks) and product-eligible', json_encode($altById[$machineA] ?? null));
$check(($altById[$machineA2]['classification'] ?? '') === 'incompatible' && in_array('machine_clamp_below_requirement', (array)(($altById[$machineA2] ?? [])['reasons'] ?? []), true), 'mold-fit: undersized clamp classified incompatible with reason', json_encode($altById[$machineA2] ?? null));
$wrongOrgMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold($moldId, $contextB, []);
$check(($wrongOrgMold['state'] ?? '') === 'unavailable', 'mold-centric: foreign organization context unavailable');
$scopedMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold($moldId, $contextA, ['part_ids' => [$productA2]]);
$check((array)($scopedMold['plans'] ?? []) === [], 'mold-centric: part scope restricts affected plans');
$legacyMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold($legacyMoldId, null, []);
$legacyIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($legacyMold['plans'] ?? []));
$check(($legacyMold['state'] ?? '') === 'available' && $legacyIds === [$legacyPlanId] && (($legacyMold['alternatives'] ?? [])['state'] ?? '') === 'unknown', 'mold-centric: legacy lane available with alternatives unknown', json_encode([$legacyIds, $legacyMold['alternatives'] ?? null]));
$missingMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMold(999999, $contextA, []);
$check(($missingMold['state'] ?? '') === 'unavailable', 'mold-centric: unknown mold unavailable');

$altA = $altById[$machineA] ?? [];
$check(($altA['availability']['state'] ?? '') === 'unavailable' && (($altA['availability']['open_intervention'] ?? [])['reason_code'] ?? '') === 'maintenance', 'mold-fit: open intervention reported as unavailable with reason (never inferred available)', json_encode($altA['availability'] ?? null));
$check((int)(($altA['workload'] ?? [])['active_count'] ?? -1) === 3 && abs((float)(($altA['workload'] ?? [])['remaining_qty'] ?? -1) - 60.0) < 0.001 && (int)(($altA['workload'] ?? [])['overlap_count'] ?? -1) === 3, 'mold-fit: candidate workload 3 active plans / 60 remaining / 3 overlapping the affected window', json_encode($altA['workload'] ?? null));
$check((int)(($altById[$machineA2]['workload'] ?? [])['active_count'] ?? -1) === 0, 'mold-fit: unloaded candidate workload zero', json_encode($altById[$machineA2]['workload'] ?? null));

$altAWorkload = (array)($altA['workload'] ?? []);
$altAPlanIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($altAWorkload['plans'] ?? []));
$check($altAPlanIds === [$target, $siblingMachine, $unpinnedPlan], 'scheduling: candidate workload lists overlapping plans in date/id order', json_encode($altAPlanIds));
$check(abs((float)($altAWorkload['overlap_est_hours'] ?? -1) - 6.0) < 0.001 && (int)($altAWorkload['duration_known_count'] ?? -1) === 3 && (int)($altAWorkload['duration_unknown_count'] ?? -1) === 0, 'scheduling: overlap estimated hours 6.0 from catalog capacity (40+15+5 qty at 10/h)', json_encode($altAWorkload['overlap_est_hours'] ?? null));
$altA2Workload = (array)($altById[$machineA2]['workload'] ?? []);
$check(($altA2Workload['plans'] ?? null) === [] && (float)($altA2Workload['overlap_est_hours'] ?? -1) === 0.0, 'scheduling: unloaded candidate has no overlapping plans or estimated hours', json_encode($altA2Workload));

$altOrder = array_map(static fn ($m): int => (int)($m['machine_id'] ?? 0), $altMachines);
$check($altOrder === [$machineA3, $machineA, $machineA2], 'ordering: compatible unloaded candidate first, compatible loaded second, incompatible last', json_encode($altOrder));
$check((int)(($altById[$machineA3] ?? [])['rank'] ?? -1) === 1 && (int)(($altById[$machineA] ?? [])['rank'] ?? -1) === 2 && (int)(($altById[$machineA2] ?? [])['rank'] ?? -1) === 3, 'ordering: ranks assigned 1..3 in presentation order', json_encode(array_map(static fn ($m): int => (int)($m['rank'] ?? -1), $altMachines)));

$altAInterventions = (array)(($altById[$machineA] ?? [])['interventions'] ?? []);
$altAInterventionReasons = array_map(static fn ($r): string => (string)($r['reason_code'] ?? ''), (array)($altAInterventions['overlapping'] ?? []));
$check(($altAInterventions['state'] ?? '') === 'confirmed_overlap' && count((array)($altAInterventions['overlapping'] ?? [])) === 2 && in_array('breakdown', $altAInterventionReasons, true) && in_array('maintenance', $altAInterventionReasons, true), 'interventions: closed-overlap + open-ended overlap confirmed, past intervention excluded', json_encode($altAInterventions));
$check(($altById[$machineA2]['interventions']['state'] ?? '') === 'none_recorded', 'interventions: closure exactly at window start does not overlap (half-open boundary)', json_encode($altById[$machineA2]['interventions'] ?? null));

DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['disruption-b-' . $suffix . '@example.test', 'not-used', 'disruptb' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$actorBId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorBId, $orgB, 'active']);

DB::query(
    "INSERT INTO qc_entries (production_plan_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status) VALUES (?, ?, 'Final', 4, 3, 1, 'Open')",
    [$target, $productA1]
);
DB::query(
    "INSERT INTO qc_entries (production_plan_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status) VALUES (?, ?, 'Final', 2, 2, 0, 'Closed')",
    [$siblingMachine, $productA2]
);
DB::query(
    "INSERT INTO dispatch_entries (dispatch_date, production_plan_id, product_id, dispatchable_qty, destination, dispatch_status) VALUES (?, ?, ?, 7, 'Probe Yard', 'Ready')",
    [date('Y-m-d'), $target, $productA1]
);
DB::query(
    "INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, status) VALUES (?, ?, 'Probe Customer', ?, 10, 40, 'Low', 6, 'Open')",
    [date('Y-m-d', strtotime('-2 days')), date('Y-m-d', strtotime('-1 day')), $productA1]
);
DB::query(
    "INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, status) VALUES (?, ?, 'Probe Customer', ?, 10, 100, 'Full', 0, 'Open')",
    [date('Y-m-d', strtotime('-2 days')), date('Y-m-d', strtotime('-1 day')), $productA1]
);
DB::query(
    "INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, status) VALUES (?, ?, 'Probe Customer', ?, 10, 70, 'Low', 3, 'Open')",
    [date('Y-m-d', strtotime('-2 days')), date('Y-m-d', strtotime('-1 day')), $productA2]
);

DB::query(
    "INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, status) VALUES (?, ?, 'assembly', 12, 'calculated')",
    [$productA1, date('Y-m-d')]
);
$assemblyDemandId = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO mfg_assembly_entries (assembly_plan_id, product_id, source_type, source_id, assembly_date, planned_qty, completed_qty, rejected_qty, status) VALUES (?, ?, 'work_demand', NULL, ?, 12, 5, 0, 'in_progress')",
    [$assemblyDemandId, $productA1, date('Y-m-d')]
);

$unifiedMachine = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forResource('machine', $machineA, ['id' => $actorId], []);
$unifiedMachineIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($unifiedMachine['plans'] ?? []));
$check(($unifiedMachine['state'] ?? '') === 'available' && $unifiedMachineIds === [$target, $siblingMachine, $unpinnedPlan], 'unified machine: deduped affected plans across resources', json_encode($unifiedMachineIds));
$check(abs((float)(($unifiedMachine['totals'] ?? [])['remaining_qty'] ?? -1) - 60.0) < 0.001 && abs((float)(($unifiedMachine['totals'] ?? [])['pending_qc_qty'] ?? -1) - 9.0) < 0.001, 'unified machine: totals remaining 60 / pending QC 9 (target checked 4/10, sibling checked 2/5) without double-counting', json_encode($unifiedMachine['totals'] ?? null));
$check(count((array)($unifiedMachine['machines'] ?? [])) === 1 && count((array)($unifiedMachine['molds'] ?? [])) === 1, 'unified machine: connected machine + mold identified', json_encode([($unifiedMachine['machines'] ?? [])[0]['machine_name'] ?? null, ($unifiedMachine['molds'] ?? [])[0]['mold_code'] ?? null]));
$unifiedExposure = (array)(($unifiedMachine['materials'] ?? [])[0] ?? []);
$check((int)($unifiedExposure['material_id'] ?? 0) === $materialId && abs((float)($unifiedExposure['required_qty'] ?? -1) - 90.0) < 0.001 && abs((float)($unifiedExposure['shortfall_qty'] ?? -1) - 40.0) < 0.001, 'unified machine: material exposure required 90 (mapped-product plans only) vs on-hand 50 = shortfall 40', json_encode($unifiedExposure));

$unifiedMaterial = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forResource('material', $materialId, ['id' => $actorId], []);
$unifiedMaterialIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($unifiedMaterial['plans'] ?? []));
$check($unifiedMaterialIds === [$target, $siblingMold, $unpinnedPlan], 'unified material: affected plans deduped', json_encode($unifiedMaterialIds));
$check(count((array)($unifiedMaterial['machines'] ?? [])) === 2, 'unified material: both involved machines identified', json_encode(array_map(static fn ($m): int => (int)($m['machine_id'] ?? 0), (array)($unifiedMaterial['machines'] ?? []))));

$unifiedMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forResource('mold', $moldId, ['id' => $actorId], []);
$check((array)($unifiedMold['plans'] ?? []) !== [] && (($unifiedMold['alternatives'] ?? [])['state'] ?? '') === 'assessed', 'unified mold: affected plans with assessed alternatives carried through');

$foreignUnified = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forResource('machine', $machineA, ['id' => $actorBId], []);
$check(($foreignUnified['state'] ?? '') === 'unavailable', 'unified machine: foreign-organization actor denied');
$scopedUnified = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forResource('machine', $machineA, ['id' => $actorId], ['part_ids' => [$productA2]]);
$scopedUnifiedIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($scopedUnified['plans'] ?? []));
$check($scopedUnifiedIds === [$siblingMachine], 'unified machine: part scope restricts affected plans', json_encode($scopedUnifiedIds));

$combined = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forCombined([
    ['type' => 'machine', 'id' => $machineA],
    ['type' => 'material', 'id' => $materialId],
], ['id' => $actorId], []);
$combinedIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($combined['plans'] ?? []));
$combinedById = [];
foreach ((array)($combined['plans'] ?? []) as $combinedRow) {
    if (is_array($combinedRow)) {
        $combinedById[(int)($combinedRow['id'] ?? 0)] = $combinedRow;
    }
}
$check(($combined['state'] ?? '') === 'available' && $combinedIds === [$target, $siblingMachine, $siblingMold, $unpinnedPlan], 'combined machine+material: union of affected plans deduped', json_encode($combinedIds));
$check(abs((float)(($combined['totals'] ?? [])['remaining_qty'] ?? -1) - 90.0) < 0.001 && abs((float)(($combined['totals'] ?? [])['pending_qc_qty'] ?? -1) - 9.0) < 0.001, 'combined: totals counted once (90 remaining / 9 pending QC, no double-count)', json_encode($combined['totals'] ?? null));
$check(count((array)($combinedById[$target]['disrupted_by'] ?? [])) === 2 && count((array)($combinedById[$siblingMachine]['disrupted_by'] ?? [])) === 1, 'combined: overlapping plan attributed to both disruptions, single-source plan to one', json_encode($combinedById[$target]['disrupted_by'] ?? null));
$check(count((array)($combined['selections'] ?? [])) === 2, 'combined: per-selection breakdown preserved');

$combinedMold = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forCombined([
    ['type' => 'mold', 'id' => $moldId],
    ['type' => 'material', 'id' => $materialId],
    ['type' => 'mold', 'id' => $moldId],
], ['id' => $actorId], []);
$combinedMoldIds = array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($combinedMold['plans'] ?? []));
$check($combinedMoldIds === [$target, $siblingMold, $unpinnedPlan] && count((array)($combinedMold['selections'] ?? [])) === 2, 'combined mold+material: duplicate selection collapsed, plans deduped', json_encode([$combinedMoldIds, count((array)($combinedMold['selections'] ?? []))]));
$check((($combinedMold['alternatives'] ?? [])['state'] ?? '') === 'assessed', 'combined mold+material: assessed alternatives carried through');

$combinedForeign = \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forCombined([
    ['type' => 'machine', 'id' => $machineA],
], ['id' => $actorBId], []);
$check(($combinedForeign['state'] ?? '') === 'unavailable', 'combined: foreign-organization actor denied closed');

$targetWindow = (array)($combinedById[$target]['window'] ?? []);
$targetWindowReasons = array_map(static fn ($r): string => (string)($r['reason_code'] ?? ''), (array)($targetWindow['interventions'] ?? []));
$check(($targetWindow['interventions_state'] ?? '') === 'confirmed_overlap' && in_array('breakdown', $targetWindowReasons, true) && in_array('maintenance', $targetWindowReasons, true) && !in_array('calibration', $targetWindowReasons, true), 'window: target overlaps closed+open interventions, boundary closure at window start excluded', json_encode($targetWindow));
$check(($targetWindow['end'] ?? '') === date('Y-m-d 08:00:00') && abs((float)($targetWindow['runtime_hours'] ?? -1) - 8.0) < 0.001, 'window: recorded runtime 8h sets window end (descriptive)', json_encode($targetWindow['end'] ?? null));
$unifiedMoldById = [];
foreach ((array)($unifiedMold['plans'] ?? []) as $unifiedMoldRow) {
    if (is_array($unifiedMoldRow)) {
        $unifiedMoldById[(int)($unifiedMoldRow['id'] ?? 0)] = $unifiedMoldRow;
    }
}
$check((($unifiedMoldById[$siblingMold]['window']['interventions_state'] ?? '') === 'unknown'), 'window: foreign-machine plan window stays unknown (no context leak)', json_encode($unifiedMoldById[$siblingMold]['window'] ?? null));

$targetDownstream = (array)($combinedById[$target]['downstream'] ?? []);
$targetDispatch = (array)($targetDownstream['dispatch'] ?? []);
$targetOrders = (array)($targetDownstream['orders'] ?? []);
$check(abs((float)($combinedById[$target]['checked_qty'] ?? -1) - 4.0) < 0.001 && abs((float)($combinedById[$target]['fail_qty'] ?? -1) - 1.0) < 0.001 && abs((float)($combinedById[$target]['pending_qc_qty'] ?? -1) - 6.0) < 0.001, 'downstream: target QC checked 4 / fail 1 / pending 6 from posted 10 (reconciled, not summed)', json_encode($combinedById[$target] ?? null));
$check((int)($targetDispatch['count'] ?? -1) === 1 && abs((float)($targetDispatch['qty'] ?? -1) - 7.0) < 0.001, 'downstream: target recorded dispatch commitment 1 x 7 via production_plan_id', json_encode($targetDispatch));
$check((int)($targetOrders['count'] ?? -1) === 1 && abs((float)($targetOrders['shortage_qty'] ?? -1) - 6.0) < 0.001 && ($targetOrders['earliest_required'] ?? '') === date('Y-m-d', strtotime('-1 day')), 'downstream: target product open-order exposure 1 x shortage 6 (zero-shortage and closed rows excluded)', json_encode($targetOrders));
$assemblyFixture = DB::fetchOne('SELECT COUNT(*) AS n, COALESCE(SUM(completed_qty), 0) AS completed_qty FROM mfg_assembly_entries WHERE product_id = ? AND assembly_date = ?', [$productA1, date('Y-m-d')]);
$check((int)($assemblyFixture['n'] ?? 0) === 1 && abs((float)($assemblyFixture['completed_qty'] ?? -1) - 5.0) < 0.001, 'assembly fixture: demand-bucket entry exists for product A1 today (completed 5)', json_encode($assemblyFixture));
$check((($targetDownstream['assembly'] ?? [])['state'] ?? '') === 'unknown' && (($targetDownstream['assembly'] ?? [])['reason'] ?? '') === 'no_production_plan_link', 'downstream: assembly lane explicitly unknown with reason (no plan-level link contract)', json_encode($targetDownstream['assembly'] ?? null));
$check((($combinedById[$unpinnedPlan]['downstream']['assembly']['state'] ?? '') === 'unknown'), 'assembly: second same-product same-day plan also unknown (product/date never attributed to a plan)', json_encode($combinedById[$unpinnedPlan]['downstream']['assembly'] ?? null));
$siblingDownstream = (array)($combinedById[$siblingMachine]['downstream'] ?? []);
$siblingOrders = (array)($siblingDownstream['orders'] ?? []);
$siblingDispatch = (array)($siblingDownstream['dispatch'] ?? []);
$check((int)($siblingOrders['count'] ?? -1) === 1 && abs((float)($siblingOrders['shortage_qty'] ?? -1) - 3.0) < 0.001 && (int)($siblingDispatch['count'] ?? -1) === 0 && abs((float)($siblingDispatch['qty'] ?? -1)) < 0.001, 'downstream: sibling product exposure 1 x shortage 3 with no recorded dispatch', json_encode([$siblingOrders, $siblingDispatch]));
$check(abs((float)($combinedById[$siblingMachine]['checked_qty'] ?? -1) - 2.0) < 0.001 && abs((float)($combinedById[$siblingMachine]['pending_qc_qty'] ?? -1) - 3.0) < 0.001, 'downstream: sibling QC checked 2 (closed entry) / pending 3 of posted 5', json_encode($combinedById[$siblingMachine] ?? null));
$check((int)($combinedById[$target]['pending_qc_entries'] ?? -1) === 1 && (int)($combinedById[$siblingMachine]['pending_qc_entries'] ?? -1) === 0 && (int)($combinedById[$siblingMold]['pending_qc_entries'] ?? -1) === 0, 'downstream: pending QC entries count Open/Recheck only (target 1 open, sibling closed entry 0, no-entry plan 0)', json_encode([($combinedById[$target]['pending_qc_entries'] ?? null), ($combinedById[$siblingMachine]['pending_qc_entries'] ?? null), ($combinedById[$siblingMold]['pending_qc_entries'] ?? null)]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
