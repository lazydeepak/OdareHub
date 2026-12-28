<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the plant
 * performance summary (Pass 223). Exercises the real
 * ProductionOperationService::operatorFocus aggregates: posted-good
 * and scrap rate from Posted entries, first-pass yield from QC,
 * intervention downtime by reason, open interventions, in-progress
 * plans — all under assignment + membership admission with foreign
 * organization rows excluded.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: plant performance authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

$GLOBALS['probe_context'] = [];
final class PlantPerfProbeContext
{
    public function resolveUserContext(?array $user): array
    {
        return $GLOBALS['probe_context'] ?? [];
    }
}
final class PlantPerfProbePolicy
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
    return new PlantPerfProbeContext();
}
function platform_user_access_policy_contract(): object
{
    return new PlantPerfProbePolicy();
}

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProductionOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';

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

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, requires_assembly TINYINT(1) NULL, requires_ipm_qc TINYINT(1) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_no VARCHAR(90) NOT NULL DEFAULT '', machine_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, section VARCHAR(90) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS production_plans (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, machine_id INT NULL, mold_id INT NULL, mold_revision_id INT NULL, mold_revision_no INT NULL, ipm_contract_version VARCHAR(60) NULL, ipm_engineering_snapshot TEXT NULL, ipm_assumptions_snapshot TEXT NULL, ipm_calculation_snapshot TEXT NULL, plan_date DATE NOT NULL, status VARCHAR(40) NOT NULL DEFAULT 'Planned', planned_qty DECIMAL(14,2) NOT NULL DEFAULT 0, runtime DECIMAL(14,2) NULL, approval_status VARCHAR(40) NULL, locked_at DATETIME NULL, notes TEXT NULL, coverage_pct DECIMAL(8,2) NULL, shortage_qty DECIMAL(14,2) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS production_entries (id INT AUTO_INCREMENT PRIMARY KEY, production_plan_id INT NULL, organization_id INT NULL, product_id INT NULL, machine_id INT NULL, production_date DATE NULL, shift VARCHAR(20) NULL, produced_qty DECIMAL(14,2) NOT NULL DEFAULT 0, rejected_qty DECIMAL(14,2) NOT NULL DEFAULT 0, good_qty DECIMAL(14,2) NOT NULL DEFAULT 0, setup_minutes DECIMAL(14,2) NULL, changeover_minutes DECIMAL(14,2) NULL, downtime_minutes DECIMAL(14,2) NULL, status VARCHAR(40) NOT NULL DEFAULT 'Draft')");
DB::query("CREATE TABLE IF NOT EXISTS qc_entries (id INT AUTO_INCREMENT PRIMARY KEY, production_plan_id INT NULL, production_entry_id INT NULL, product_id INT NOT NULL, checked_qty DECIMAL(14,2) NOT NULL DEFAULT 0, pass_qty DECIMAL(14,2) NOT NULL DEFAULT 0, fail_qty DECIMAL(14,2) NOT NULL DEFAULT 0, status VARCHAR(40) NOT NULL DEFAULT 'Open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
DB::query("CREATE TABLE IF NOT EXISTS daily_orders (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, qty DECIMAL(14,2) NOT NULL DEFAULT 0, coverage_pct DECIMAL(8,2) NULL, coverage_status VARCHAR(40) NULL, usable_stock_qty DECIMAL(14,2) NULL, shortage_qty DECIMAL(14,2) NULL, planned_supply_qty DECIMAL(14,2) NULL, status VARCHAR(40) NULL, order_date DATE NULL, required_date DATE NULL, customer_name VARCHAR(190) NULL)");
DB::query("CREATE TABLE IF NOT EXISTS machine_interventions (id INT AUTO_INCREMENT PRIMARY KEY, machine_id INT NOT NULL, organization_id INT NOT NULL, reason_code VARCHAR(40) NOT NULL, intervention_state ENUM('open','closed') NOT NULL DEFAULT 'open', prior_operational_state VARCHAR(40) NULL, note VARCHAR(255) NULL, opened_at DATETIME NOT NULL, opened_by_user_id INT NOT NULL, closed_at DATETIME NULL, closed_by_user_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PPA-' . $suffix, 'Perf A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PPB-' . $suffix, 'Perf B']);
$orgB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['perf-leader-' . $suffix . '@example.test', 'not-used', 'perfleader' . $suffix, 'Perf Leader', 'Production Leader', 'app_user', 'editor']);
$leaderId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$leaderId, $orgA, 'active']);
$leader = ['id' => $leaderId, 'email' => 'perf-leader-' . $suffix . '@example.test', 'username' => 'perfleader' . $suffix, 'display_name' => 'Perf Leader', 'role' => 'Production Leader', 'authority_role' => 'app_user'];

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Perf Part', 'PPP-' . $suffix, $orgA]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Foreign Part', 'PFP-' . $suffix, $orgB]);
$foreignProductId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active) VALUES (?,?,?,1)', ['PM-' . $suffix, 'Perf Machine', $orgA]);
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
// Posted production today: produced 100, good 95, rejected 5, losses 10+5+7.
DB::query("INSERT INTO production_entries (organization_id, product_id, machine_id, production_date, shift, produced_qty, rejected_qty, good_qty, setup_minutes, changeover_minutes, downtime_minutes, status) VALUES (?, ?, ?, ?, 'Day', 100, 5, 95, 10, 5, 7, 'Posted')", [$orgA, $productId, $machineId, $today]);
// Draft entry today must not count.
DB::query("INSERT INTO production_entries (organization_id, product_id, machine_id, production_date, shift, produced_qty, rejected_qty, good_qty, setup_minutes, changeover_minutes, downtime_minutes, status) VALUES (?, ?, ?, ?, 'Day', 50, 50, 0, 99, 0, 0, 'Draft')", [$orgA, $productId, $machineId, $today]);
// Foreign-org posted entry must not count.
DB::query("INSERT INTO production_entries (organization_id, product_id, machine_id, production_date, shift, produced_qty, rejected_qty, good_qty, setup_minutes, changeover_minutes, downtime_minutes, status) VALUES (?, ?, ?, ?, 'Day', 1000, 0, 1000, 0, 0, 0, 'Posted')", [$orgB, $foreignProductId, $machineId, $today]);
// QC today: pass 90 fail 10. Explicit midday created_at keeps DATE(created_at)
// aligned with the PHP app date regardless of DB/PHP timezone divergence.
DB::query("INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty, status, created_at) VALUES (?, 100, 90, 10, 'Open', ?)", [$productId, $today . ' 12:00:00']);
DB::query("INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty, status, created_at) VALUES (?, 1000, 1000, 0, 'Open', ?)", [$foreignProductId, $today . ' 12:00:00']);
// Interventions: closed breakdown 60m + mold_change 30m today; one open.
DB::query("INSERT INTO machine_interventions (machine_id, organization_id, reason_code, intervention_state, opened_at, opened_by_user_id, closed_at, closed_by_user_id) VALUES (?, ?, 'breakdown', 'closed', ?, ?, ?, ?)", [$machineId, $orgA, $today . ' 10:00:00', $leaderId, $today . ' 11:00:00', $leaderId]);
DB::query("INSERT INTO machine_interventions (machine_id, organization_id, reason_code, intervention_state, opened_at, opened_by_user_id, closed_at, closed_by_user_id) VALUES (?, ?, 'mold_change', 'closed', ?, ?, ?, ?)", [$machineId, $orgA, $today . ' 11:00:00', $leaderId, $today . ' 11:30:00', $leaderId]);
DB::query("INSERT INTO machine_interventions (machine_id, organization_id, reason_code, intervention_state, opened_at, opened_by_user_id) VALUES (?, ?, 'breakdown', 'open', ?, ?)", [$machineId, $orgA, $today . ' 11:45:00', $leaderId]);
// Plans: one in-progress own-org, one foreign in-progress.
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'InProgress', 100)", [$orgA, $productId, $machineId, $today]);
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'InProgress', 100)", [$orgB, $foreignProductId, $machineId, $today]);

$focus = ProductionOperationService::operatorFocus($today, $leader);
$summary = (array)($focus['summary'] ?? []);
$performance = (array)($focus['plant_performance'] ?? []);
$check(($focus['authorized'] ?? false) === true, 'focus authorized for scoped leader', json_encode([$focus['authorized'] ?? null]));
$check(abs((float)($summary['posted_good_today'] ?? -1) - 95.0) < 0.001, 'posted good today counts Posted only (95, draft/foreign excluded)', (string)($summary['posted_good_today'] ?? null));
$check(abs((float)($summary['scrap_rate_pct'] ?? -1) - 5.0) < 0.001, 'scrap rate 5% from Posted produced/rejected', (string)($summary['scrap_rate_pct'] ?? null));
$check(abs((float)($summary['first_pass_yield_pct'] ?? -1) - 90.0) < 0.001, 'first-pass yield 90% from today QC pass/(pass+fail)', (string)($summary['first_pass_yield_pct'] ?? null));
$check(abs((float)($summary['downtime_minutes_today'] ?? -1) - 112.0) < 0.001, 'loss minutes = entry losses 22 + intervention downtime 90', (string)($summary['downtime_minutes_today'] ?? null));
$check(abs((float)($performance['downtime_by_reason']['breakdown'] ?? -1) - 60.0) < 0.001 && abs((float)($performance['downtime_by_reason']['mold_change'] ?? -1) - 30.0) < 0.001, 'downtime by reason breakdown', json_encode($performance['downtime_by_reason'] ?? null));
$check((int)($summary['open_interventions'] ?? -1) === 1, 'open intervention count scoped to member orgs', (string)($summary['open_interventions'] ?? null));
$check((int)($summary['plans_in_progress'] ?? -1) === 1, 'in-progress plans scoped (foreign excluded)', json_encode($performance));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
