<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for recorded personnel
 * assignments (Proposal B, Pass 209, Owner approval
 * OWNER-DEC-20261228T095030Z-01). Phase 1 (pre-migration schema):
 * people lane contract-absent unknown. Phase 2 (migration applied in
 * disposable DB): explicit org/machine/role assignments surface as
 * recorded counts with role breakdown; foreign-organization,
 * cancelled, and other-date assignments never leak into a plan lane.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: personnel assignment authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProductionDisruptionImpactService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionDisruptionImpactService.php';
require_once APP_ROOT . '/apps/SBAIO/Services/StaffingAvailabilityReadService.php';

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
DB::query("CREATE TABLE IF NOT EXISTS sbaio_staff (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(190) NOT NULL, employee_code VARCHAR(60) NULL, employment_status VARCHAR(40) NULL, status VARCHAR(40) NOT NULL DEFAULT 'active')");
// Pre-migration assignments schema (no link columns).
DB::query("CREATE TABLE IF NOT EXISTS sbaio_schedule_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NULL,
    schedule_date DATE NOT NULL,
    assignment_status VARCHAR(40) NOT NULL DEFAULT 'planned',
    UNIQUE KEY uniq_sbaio_schedule_assignment_staff_date (staff_id, schedule_date),
    KEY idx_sbaio_schedule_assignments_date (schedule_date)
)");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PA-' . $suffix, 'Personnel A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PB-' . $suffix, 'Personnel B']);
$orgB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['pers-a-' . $suffix . '@example.test', 'not-used', 'persa' . $suffix, 'Personnel User', 'Production Leader', 'app_user', 'editor']);
$actorA = ['id' => (int)DB::conn()->insert_id, 'email' => 'pers-a-' . $suffix . '@example.test', 'username' => 'persa' . $suffix, 'display_name' => 'Personnel User', 'role' => 'Production Leader', 'authority_role' => 'app_user'];
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorA['id'], $orgA, 'active']);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Personnel Part', 'PP1-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active) VALUES (?,?,?,1)', ['PM-' . $suffix, 'Personnel Machine', $orgA]);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?,?,?,?,?,50)', [$orgA, $productA, $machineA, date('Y-m-d'), 'Planned']);
$targetPlan = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?,?,?,?,?,20)', [$orgA, $productA, $machineA, date('Y-m-d', strtotime('+1 day')), 'Planned']);
$siblingPlan = (int)DB::conn()->insert_id;

DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status, status) VALUES (9201, 'Probe One', 'P1', 'active', 'active')");
DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status, status) VALUES (9202, 'Probe Two', 'P2', 'active', 'active')");
DB::query("INSERT INTO sbaio_schedule_assignments (staff_id, schedule_date, assignment_status) VALUES (9201, ?, 'planned'), (9202, ?, 'planned')", [date('Y-m-d'), date('Y-m-d')]);

$peopleFor = static function (array $result, int $planId): array {
    foreach ((array)($result['plans'] ?? []) as $planRow) {
        if (is_array($planRow) && (int)($planRow['id'] ?? 0) === $planId) {
            return (array)($planRow['downstream']['people'] ?? []);
        }
    }
    return [];
};

// Phase 1: link contract absent.
$result1 = ProductionDisruptionImpactService::forResource('machine', $machineA, $actorA, []);
$lane1 = $peopleFor($result1, $targetPlan);
$check(($lane1['state'] ?? '') === 'unknown' && ($lane1['reason'] ?? '') === 'personnel_link_contract_absent', 'pre-migration: people lane contract-absent unknown', json_encode($lane1));
$read1 = \SBAIO\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate($orgA, $machineA, date('Y-m-d'));
$check(($read1['state'] ?? '') === 'unavailable', 'pre-migration: read service unavailable (not none_recorded)');

// Phase 2: apply additive migration in disposable DB; link assignments explicitly.
DB::query((string)file_get_contents(APP_ROOT . '/apps/SBAIO/modules/Schedules/migrations/20261228_personnel_assignment_link.sql'));
DB::query('UPDATE sbaio_schedule_assignments SET organization_id = ?, machine_id = ?, assignment_role = ? WHERE staff_id = 9201', [$orgA, $machineA, 'operator']);
DB::query('UPDATE sbaio_schedule_assignments SET organization_id = ?, machine_id = ?, assignment_role = ? WHERE staff_id = 9202', [$orgA, $machineA, 'qc']);
DB::query("INSERT INTO sbaio_schedule_assignments (staff_id, organization_id, machine_id, assignment_role, schedule_date, assignment_status) VALUES (9201, ?, ?, 'helper', ?, 'cancelled')", [$orgB, $machineA, date('Y-m-d', strtotime('+1 day'))]);

$read2 = \SBAIO\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate($orgA, $machineA, date('Y-m-d'));
$check(($read2['state'] ?? '') === 'recorded' && (int)($read2['count'] ?? -1) === 2 && (int)($read2['roles']['operator'] ?? 0) === 1 && (int)($read2['roles']['qc'] ?? 0) === 1, 'read service returns recorded count with role breakdown', json_encode($read2));
$readForeign = \SBAIO\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate($orgB, $machineA, date('Y-m-d'));
$check(($readForeign['state'] ?? '') === 'none_recorded' && (int)($readForeign['count'] ?? -1) === 0, 'foreign-organization scope sees none_recorded (no leak)');

$result2 = ProductionDisruptionImpactService::forResource('machine', $machineA, $actorA, []);
$lane2 = $peopleFor($result2, $targetPlan);
$check(($lane2['state'] ?? '') === 'recorded' && (int)($lane2['count'] ?? -1) === 2, 'impact people lane recorded for target plan', json_encode($lane2));
$laneSibling = $peopleFor($result2, $siblingPlan);
$check(($laneSibling['state'] ?? '') === 'none_recorded', 'sibling plan on other date is none_recorded (cancelled foreign assignment excluded)', json_encode($laneSibling));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
