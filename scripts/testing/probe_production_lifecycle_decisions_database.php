<?php
declare(strict_types=1);

/**
 * Governed disposable-database acceptance verification for the
 * production lifecycle decisions (Pass 249): L-1A short-close reason
 * guard, L-2A hold-then-cancel preserving posted ledger history,
 * L-3A Hold/Resume authorization and recording block, L-4B
 * overproduction allowed, stale-status denial, and concurrency
 * (second completion/cancel after state moved is denied).
 * Exercises ProductionOperationService::applyOperatorMutation through
 * the same context contracts as the operator surface.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: lifecycle authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

$GLOBALS['probe_context'] = [];
final class LifecycleProbeContext
{
    public function resolveUserContext(?array $user): array
    {
        return $GLOBALS['probe_context'] ?? [];
    }
}
final class LifecycleProbePolicy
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
    return new LifecycleProbeContext();
}
function platform_user_access_policy_contract(): object
{
    return new LifecycleProbePolicy();
}

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\' => '/plugins/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProductionOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanPolicies.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
\Plugins\ProductionPlans\register_production_plan_entity();
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
\Plugins\Ledger\LedgerMaintenance::ensureSchema();
\App\Core\AuditLogService::ensureSchema();

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_no VARCHAR(90) NOT NULL DEFAULT '', machine_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, section VARCHAR(90) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS production_plans (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, machine_id INT NULL, mold_id INT NULL, mold_revision_id INT NULL, plan_date DATE NOT NULL, status VARCHAR(40) NOT NULL DEFAULT 'Planned', approval_status VARCHAR(40) NULL, planned_qty DECIMAL(14,2) NOT NULL DEFAULT 0, locked_at DATETIME NULL, notes TEXT NULL, status_reason VARCHAR(500) NULL, status_note TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
DB::query("CREATE TABLE IF NOT EXISTS production_entries (id INT AUTO_INCREMENT PRIMARY KEY, production_plan_id INT NULL, organization_id INT NULL, product_id INT NULL, machine_id INT NULL, production_date DATE NULL, shift VARCHAR(20) NULL, produced_qty DECIMAL(14,2) NOT NULL DEFAULT 0, rejected_qty DECIMAL(14,2) NOT NULL DEFAULT 0, good_qty DECIMAL(14,2) NOT NULL DEFAULT 0, setup_minutes DECIMAL(14,2) NULL, changeover_minutes DECIMAL(14,2) NULL, downtime_minutes DECIMAL(14,2) NULL, status VARCHAR(40) NOT NULL DEFAULT 'Draft', submission_identity VARCHAR(120) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS daily_orders (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, qty DECIMAL(14,2) NOT NULL DEFAULT 0, coverage_pct DECIMAL(8,2) NULL, coverage_status VARCHAR(40) NULL, usable_stock_qty DECIMAL(14,2) NULL, shortage_qty DECIMAL(14,2) NULL, planned_supply_qty DECIMAL(14,2) NULL, status VARCHAR(40) NULL, order_date DATE NULL, required_date DATE NULL, customer_name VARCHAR(190) NULL)");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['LCA-' . $suffix, 'Lifecycle A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['lc-leader-' . $suffix . '@example.test', 'not-used', 'lcleader' . $suffix, 'Lifecycle Leader', 'Production Leader', 'app_user', 'editor']);
$leaderId = (int)DB::conn()->insert_id;
DB::query("CREATE TABLE IF NOT EXISTS user_dashboard_assignments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, dashboard_type VARCHAR(40) NOT NULL, default_app VARCHAR(80) NULL, default_landing_page VARCHAR(190) NULL, assigned_apps TEXT NULL, access_profiles TEXT NULL, permissions TEXT NULL, dashboard_mode VARCHAR(40) NULL, default_app_mode VARCHAR(40) NULL, landing_mode VARCHAR(40) NULL, access_profiles_mode VARCHAR(40) NULL, account_class VARCHAR(80) NULL, updated_by VARCHAR(190) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("INSERT INTO user_dashboard_assignments (user_id, dashboard_type, default_app, assigned_apps, access_profiles, permissions, account_class) VALUES (?, 'production_leader', 'manufacturing', 'manufacturing', 'production_operations', '', 'app_user')", [$leaderId]);
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$leaderId, $orgA, 'active']);
$leader = ['id' => $leaderId, 'email' => 'lc-leader-' . $suffix . '@example.test', 'username' => 'lcleader' . $suffix, 'display_name' => 'Lifecycle Leader', 'role' => 'Production Leader', 'authority_role' => 'app_user'];
$_SESSION['user_id'] = $leaderId;
$_SESSION['user'] = $leader;

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Lifecycle Part', 'LCP-' . $suffix, $orgA]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active) VALUES (?,?,?,1)', ['LCM-' . $suffix, 'Lifecycle Machine', $orgA]);
$machineId = (int)DB::conn()->insert_id;

$GLOBALS['probe_context'] = [
    'active_assigned_apps' => ['manufacturing'],
    'access_profiles' => ['production_operations'],
    'app_roles' => ['production_leader'],
    'duty_codes' => [],
    'authority_role' => 'app_user',
    'account_class' => 'app_user',
    'dashboard_type' => 'production_leader',
    'scope' => ['machine_ids' => [$machineId], 'part_ids' => [$productId]],
];

$today = date('Y-m-d');
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'InProgress', 10)", [$orgA, $productId, $machineId, $today]);
$planId = (int)DB::conn()->insert_id;
DB::query("INSERT INTO production_entries (production_plan_id, organization_id, product_id, machine_id, production_date, produced_qty, rejected_qty, good_qty, status) VALUES (?, ?, ?, ?, ?, 4, 0, 4, 'Draft')", [$planId, $orgA, $productId, $machineId, $today]);
$entryId = (int)DB::conn()->insert_id;
\Plugins\Ledger\Services\LedgerMutationService::post($productId, 'PRODUCTION_IN', 4.0, 'PE-' . $entryId, 'ProductionEntries', $entryId, 'lifecycle fixture');

$throws = static function (callable $fn): bool {
    try {
        $fn();
        return false;
    } catch (\Throwable) {
        return true;
    }
};

// L-1A: short-close without reason denied; with reason completes.
$check($throws(static fn () => ProductionOperationService::applyOperatorMutation($planId, 'Completed', $leader)), 'L-1A short-close without reason denied');
$statusAfterDenial = DB::fetchOne('SELECT status FROM production_plans WHERE id=?', [$planId]) ?: [];
$check(($statusAfterDenial['status'] ?? '') === 'InProgress', 'L-1A denied completion leaves plan InProgress');
$check(ProductionOperationService::applyOperatorMutation($planId, 'Completed', $leader, 'machine failure short close') === true, 'L-1A short-close with reason completes');
$completedRow = DB::fetchOne('SELECT status, status_reason FROM production_plans WHERE id=?', [$planId]) ?: [];
$check(($completedRow['status'] ?? '') === 'Completed' && ($completedRow['status_reason'] ?? '') === 'machine failure short close', 'L-1A completion reason persisted', json_encode($completedRow));
// Stale/concurrent: second completion denied (state moved).
$check($throws(static fn () => ProductionOperationService::applyOperatorMutation($planId, 'Completed', $leader, 'again')), 'concurrent second completion denied');

// L-3A/L-2A arc on a second plan with posted output.
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'InProgress', 10)", [$orgA, $productId, $machineId, $today]);
$plan2Id = (int)DB::conn()->insert_id;
DB::query("INSERT INTO production_entries (production_plan_id, organization_id, product_id, machine_id, production_date, produced_qty, rejected_qty, good_qty, status) VALUES (?, ?, ?, ?, ?, 3, 0, 3, 'Draft')", [$plan2Id, $orgA, $productId, $machineId, $today]);
$entry2Id = (int)DB::conn()->insert_id;
\Plugins\Ledger\Services\LedgerMutationService::post($productId, 'PRODUCTION_IN', 3.0, 'PE-' . $entry2Id, 'ProductionEntries', $entry2Id, 'lifecycle fixture 2');

$check($throws(static fn () => ProductionOperationService::applyOperatorMutation($plan2Id, 'Cancelled', $leader, 'try cancel in progress')), 'L-2A direct cancel from InProgress denied (hold required)');
$check($throws(static fn () => ProductionOperationService::applyOperatorMutation($plan2Id, 'Hold', $leader)), 'L-3A hold without reason denied');
$check(ProductionOperationService::applyOperatorMutation($plan2Id, 'Hold', $leader, 'machine failure') === true, 'L-3A hold with reason applies');
$holdRow = DB::fetchOne('SELECT status, status_reason FROM production_plans WHERE id=?', [$plan2Id]) ?: [];
$check(($holdRow['status'] ?? '') === 'Hold' && ($holdRow['status_reason'] ?? '') === 'machine failure', 'L-3A hold state + reason persisted', json_encode($holdRow));
$check($throws(static fn () => ProductionOperationService::applyOperatorMutation($plan2Id, 'Completed', $leader, 'x')), 'completion from Hold denied (resume first)');
$check(ProductionOperationService::applyOperatorMutation($plan2Id, 'Resume', $leader) === true, 'L-3A resume returns plan to InProgress');
$check(ProductionOperationService::applyOperatorMutation($plan2Id, 'Hold', $leader, 'line stopped') === true, 'L-3A second hold applies');
$ledgerBefore = DB::fetchOne("SELECT COUNT(*) AS c, COALESCE(SUM(qty_delta),0) AS bal, COALESCE(SUM(balance_after),0) AS lastb FROM stock_ledger_entries WHERE product_id=?", [$productId]) ?: [];
$check(ProductionOperationService::applyOperatorMutation($plan2Id, 'Cancelled', $leader, 'customer order cancelled') === true, 'L-2A hold-then-cancel applies');
$cancelledRow = DB::fetchOne('SELECT status, status_reason FROM production_plans WHERE id=?', [$plan2Id]) ?: [];
$ledgerAfter = DB::fetchOne("SELECT COUNT(*) AS c, COALESCE(SUM(qty_delta),0) AS bal FROM stock_ledger_entries WHERE product_id=?", [$productId]) ?: [];
$entryAfter = DB::fetchOne('SELECT COUNT(*) AS c FROM production_entries WHERE production_plan_id=?', [$plan2Id]) ?: [];
$check(($cancelledRow['status'] ?? '') === 'Cancelled' && ($cancelledRow['status_reason'] ?? '') === 'customer order cancelled', 'L-2A cancellation + reason persisted', json_encode($cancelledRow));
$check((int)($ledgerAfter['c'] ?? -1) === (int)($ledgerBefore['c'] ?? -2) && abs((float)($ledgerAfter['bal'] ?? -1) - (float)($ledgerBefore['bal'] ?? -2)) < 0.001 && (int)($entryAfter['c'] ?? -1) === 1, 'L-2A posted entries and ledger history preserved across cancel', json_encode([$ledgerBefore, $ledgerAfter, $entryAfter]));

// L-4B: cumulative overproduction (14 > planned 10 across entries 4+3+... on plan 1: add entry to reach over) completes without reason.
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'InProgress', 10)", [$orgA, $productId, $machineId, $today]);
$plan3Id = (int)DB::conn()->insert_id;
DB::query("INSERT INTO production_entries (production_plan_id, organization_id, product_id, machine_id, production_date, produced_qty, rejected_qty, good_qty, status) VALUES (?, ?, ?, ?, ?, 14, 0, 14, 'Draft')", [$plan3Id, $orgA, $productId, $machineId, $today]);
$check(ProductionOperationService::applyOperatorMutation($plan3Id, 'Completed', $leader) === true, 'L-4B overproduction (14 > planned 10) completes without reason');

// Assembly progress plan-link capture (Pass 249): validated at write
// time via the existing service contract, immutable once recorded.
$migration->runMigrations('manufacturing.assembly_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations');
require_once APP_ROOT . '/apps/Manufacturing/Services/DemandEngineService.php';
\Apps\Manufacturing\Services\DemandEngineService::ensureSchema();
require_once APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/AssemblyPlanService.php';
DB::query("INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, status) VALUES (?, ?, 'assembly', 10, 'approved')", [$productId, $today]);
$demandId = (int)DB::conn()->insert_id;
\Apps\Manufacturing\Services\ProcessingOperationService::updateAssemblyProgress([
    'assembly_plan_id' => $demandId,
    'completed_qty' => 6,
    'production_plan_id' => $plan3Id,
], $leader);
$linkedEntry = DB::fetchOne('SELECT production_plan_id, completed_qty FROM mfg_assembly_entries WHERE assembly_plan_id = ? ORDER BY id DESC LIMIT 1', [$demandId]) ?: [];
$check((int)($linkedEntry['production_plan_id'] ?? -1) === $plan3Id && abs((float)($linkedEntry['completed_qty'] ?? -1) - 6.0) < 0.001, 'assembly progress captures validated production-plan link (Pass 249)', json_encode($linkedEntry));
$check($throws(static function () use ($demandId, $planId, $leader): void {
    \Apps\Manufacturing\Services\ProcessingOperationService::updateAssemblyProgress([
        'assembly_plan_id' => $demandId,
        'completed_qty' => 7,
        'production_plan_id' => $planId,
    ], $leader);
}), 'assembly plan link is immutable once recorded (Pass 249)');
$check($throws(static function () use ($demandId, $leader): void {
    \Apps\Manufacturing\Services\ProcessingOperationService::updateAssemblyProgress([
        'assembly_plan_id' => $demandId,
        'completed_qty' => 7,
        'production_plan_id' => 999999,
    ], $leader);
}), 'assembly link to missing plan denied (Pass 249)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
