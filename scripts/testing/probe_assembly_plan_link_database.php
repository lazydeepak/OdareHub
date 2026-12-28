<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the assembly
 * production-plan link (Proposal A, Pass 208, Owner approval
 * OWNER-DEC-20261228T095030Z-01). Phase 1 (pre-migration schema):
 * assembly lane stays contract-absent unknown and linked capture
 * fails closed. Phase 2 (002 migration applied in disposable DB):
 * validated capture persists, mismatches are refused, and the impact
 * lane confirms linked quantities while unlinked plans stay
 * link-not-recorded. No product/date inference anywhere.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: assembly plan link authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

// Controlled assignment-context stubs for ProcessingOperationService scope.
$GLOBALS['probe_context'] = [];
final class AssemblyLinkProbeContext
{
    public function resolveUserContext(?array $user): array
    {
        return $GLOBALS['probe_context'] ?? [];
    }
}
final class AssemblyLinkProbePolicy
{
    public function isAppEnabled(string $app): bool
    {
        return strtolower($app) === 'manufacturing';
    }
    public function canAccessModule(?array $user, string $key): bool
    {
        return true;
    }
}
function platform_user_context_contract(): object
{
    return new AssemblyLinkProbeContext();
}
function platform_user_access_policy_contract(): object
{
    return new AssemblyLinkProbePolicy();
}

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProcessingOperationService;
use Apps\Manufacturing\Services\ProductionDisruptionImpactService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionDisruptionImpactService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/AssemblyPlanService.php';

use Apps\Manufacturing\Services\AssemblyPlanService;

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

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_no VARCHAR(90) NOT NULL DEFAULT '', machine_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
DB::query("CREATE TABLE IF NOT EXISTS production_plans (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, machine_id INT NULL, mold_id INT NULL, plan_date DATE NOT NULL, status VARCHAR(40) NOT NULL DEFAULT 'Planned', planned_qty DECIMAL(14,2) NOT NULL DEFAULT 0, runtime DECIMAL(14,2) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS production_entries (id INT AUTO_INCREMENT PRIMARY KEY, production_plan_id INT NULL, organization_id INT NULL, good_qty DECIMAL(14,2) NOT NULL DEFAULT 0, status VARCHAR(40) NOT NULL DEFAULT 'Draft')");
DB::query("CREATE TABLE IF NOT EXISTS qc_entries (id INT AUTO_INCREMENT PRIMARY KEY, production_plan_id INT NULL, checked_qty DECIMAL(14,2) NOT NULL DEFAULT 0, pass_qty DECIMAL(14,2) NOT NULL DEFAULT 0, fail_qty DECIMAL(14,2) NOT NULL DEFAULT 0, status VARCHAR(40) NOT NULL DEFAULT 'Open')");
// Pre-migration assembly schema (001 only).
DB::query((string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations/001_assembly_entries.sql'));

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['LA-' . $suffix, 'Link A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['link-a-' . $suffix . '@example.test', 'not-used', 'linka' . $suffix, 'Link User', 'Production Leader', 'app_user', 'editor']);
$actorA = ['id' => (int)DB::conn()->insert_id, 'email' => 'link-a-' . $suffix . '@example.test', 'username' => 'linka' . $suffix, 'display_name' => 'Link User', 'role' => 'Production Leader', 'authority_role' => 'app_user'];
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorA['id'], $orgA, 'active']);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Link Part A1', 'LPA1-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Link Part A2', 'LPA2-' . $suffix, $orgA]);
$productA2 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active) VALUES (?,?,?,1)', ['LM-' . $suffix, 'Link Machine', $orgA]);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?,?,?,?,?,50)', [$orgA, $productA, $machineA, date('Y-m-d'), 'Planned']);
$targetPlan = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?,?,?,?,?,20)', [$orgA, $productA2, $machineA, date('Y-m-d'), 'Planned']);
$siblingPlan = (int)DB::conn()->insert_id;

// Assembly demand bucket for progress capture (DemandEngine schema only;
// AssemblyPlanService::ensureSchema is deliberately not called yet so the
// pre-migration assembly-entries shape stays intact for phase 1).
\Apps\Manufacturing\Services\DemandEngineService::ensureSchema();
DB::query("INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, adjusted_qty, status) VALUES (?, ?, 'assembly', 30, 30, 'calculated')", [$productA, date('Y-m-d')]);
$demandId = (int)DB::conn()->insert_id;

DB::query(
    "INSERT INTO mfg_assembly_entries (assembly_plan_id, product_id, source_type, assembly_date, planned_qty, completed_qty, rejected_qty, status) VALUES (?, ?, 'work_demand', ?, 30, 5, 0, 'in_progress')",
    [$demandId, $productA, date('Y-m-d')]
);

$laneFor = static function (array $result, int $planId): array {
    foreach ((array)($result['plans'] ?? []) as $planRow) {
        if (is_array($planRow) && (int)($planRow['id'] ?? 0) === $planId) {
            return (array)($planRow['downstream']['assembly'] ?? []);
        }
    }
    return [];
};

// Phase 1: contract absent.
$result1 = ProductionDisruptionImpactService::forResource('machine', $machineA, $actorA, []);
$lane1 = $laneFor($result1, $targetPlan);
$check(($lane1['state'] ?? '') === 'unknown' && ($lane1['reason'] ?? '') === 'no_production_plan_link', 'pre-migration: assembly lane contract-absent unknown despite product/date entry', json_encode($lane1));

AssemblyPlanService::ensureSchema();
$threw = false;
try {
    AssemblyPlanService::addExecutionEntry([
        'assembly_plan_id' => $demandId, 'product_id' => $productA, 'assembly_date' => date('Y-m-d'),
        'planned_qty' => 10, 'completed_qty' => 0, 'production_plan_id' => $targetPlan,
    ]);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'pre-migration: linked capture fails closed (schema unavailable)');

// Phase 2: apply the additive migration in the disposable DB.
DB::query((string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations/002_assembly_plan_link.sql'));

$linkedId = AssemblyPlanService::addExecutionEntry([
    'assembly_plan_id' => $demandId, 'product_id' => $productA, 'assembly_date' => date('Y-m-d'),
    'planned_qty' => 10, 'completed_qty' => 4, 'rejected_qty' => 1, 'status' => 'in_progress',
    'production_plan_id' => $targetPlan,
]);
$linkedRow = DB::fetchOne('SELECT production_plan_id FROM mfg_assembly_entries WHERE id = ?', [$linkedId]);
$check(is_array($linkedRow) && (int)$linkedRow['production_plan_id'] === $targetPlan, 'linked capture persists production_plan_id');

$threw = false;
try {
    AssemblyPlanService::addExecutionEntry([
        'assembly_plan_id' => $demandId, 'product_id' => $productA2, 'assembly_date' => date('Y-m-d'),
        'planned_qty' => 10, 'production_plan_id' => $targetPlan,
    ]);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'product-mismatched link refused');

$result2 = ProductionDisruptionImpactService::forResource('machine', $machineA, $actorA, []);
$lane2 = $laneFor($result2, $targetPlan);
$check(($lane2['state'] ?? '') === 'confirmed' && (int)($lane2['entries'] ?? 0) === 1 && abs((float)($lane2['completed_qty'] ?? -1) - 4.0) < 0.001 && abs((float)($lane2['rejected_qty'] ?? -1) - 1.0) < 0.001, 'impact lane confirms linked assembly quantities', json_encode($lane2));
$laneSibling = $laneFor($result2, $siblingPlan);
$check(($laneSibling['state'] ?? '') === 'unknown' && ($laneSibling['reason'] ?? '') === 'no_production_plan_link_recorded', 'unlinked sibling plan stays link-not-recorded unknown', json_encode($laneSibling));

// Progress capture through ProcessingOperationService (stubbed assignment scope).
$GLOBALS['probe_context'] = [
    'active_assigned_apps' => ['manufacturing'],
    'access_profiles' => ['production_operations'],
    'app_roles' => [],
    'duty_codes' => [],
    'authority_role' => 'app_user',
    'account_class' => 'app_user',
    'scope' => ['part_ids' => [$productA, $productA2]],
];
$siblingPlanRow = DB::fetchOne('SELECT product_id FROM production_plans WHERE id = ?', [$siblingPlan]);
ProcessingOperationService::updateAssemblyProgress([
    'assembly_plan_id' => $demandId, 'completed_qty' => 6, 'production_plan_id' => $targetPlan,
], $actorA);
$progressRow = DB::fetchOne('SELECT production_plan_id, completed_qty FROM mfg_assembly_entries WHERE assembly_plan_id = ? ORDER BY id DESC LIMIT 1', [$demandId]);
$check(is_array($progressRow) && (int)$progressRow['production_plan_id'] === $targetPlan, 'assembly progress captures the explicit plan link when provided', json_encode($progressRow));

$threw = false;
try {
    ProcessingOperationService::updateAssemblyProgress([
        'assembly_plan_id' => $demandId, 'completed_qty' => 7, 'production_plan_id' => $siblingPlan,
    ], $actorA);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'changing a recorded assembly plan link is refused (immutable)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
