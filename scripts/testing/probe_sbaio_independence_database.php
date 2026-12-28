<?php
declare(strict_types=1);

/**
 * Governed disposable-database independence qualification (Pass 224).
 * With SBAIO HR tables dropped (SBAIO absent at the data layer),
 * Manufacturing production focus still authorizes and renders with
 * staffing evidence unavailable, and the Work Entry staff loader
 * degrades to []. File-level absence is covered by is_file guards /
 * catchable require Errors audited structurally in this probe.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: independence authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

$GLOBALS['probe_context'] = [];
final class IndependenceProbeContext
{
    public function resolveUserContext(?array $user): array
    {
        return $GLOBALS['probe_context'] ?? [];
    }
}
final class IndependenceProbePolicy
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
    return new IndependenceProbeContext();
}
function platform_user_access_policy_contract(): object
{
    return new IndependenceProbePolicy();
}

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProductionOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Shell/Composers/WorkEntryComposer.php';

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
// SBAIO HR tables intentionally NOT created (absence simulation).

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['IND-' . $suffix, 'Independence Org']);
$orgId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['ind-leader-' . $suffix . '@example.test', 'not-used', 'indleader' . $suffix, 'Ind Leader', 'Production Leader', 'app_user', 'editor']);
$leaderId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$leaderId, $orgId, 'active']);
$leader = ['id' => $leaderId, 'email' => 'ind-leader-' . $suffix . '@example.test', 'username' => 'indleader' . $suffix, 'display_name' => 'Ind Leader', 'role' => 'Production Leader', 'authority_role' => 'app_user'];

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Ind Part', 'IP-' . $suffix, $orgId]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active) VALUES (?,?,?,1)', ['IM-' . $suffix, 'Ind Machine', $orgId]);
$machineId = (int)DB::conn()->insert_id;
DB::query("INSERT INTO production_plans (organization_id, product_id, machine_id, plan_date, status, planned_qty) VALUES (?, ?, ?, ?, 'Planned', 10)", [$orgId, $productId, $machineId, date('Y-m-d')]);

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

// HR app establishment (Pass 226): manifest validates and the HR-owned
// contract class exists independently of the SBAIO shim.
$hrManifest = \App\Services\AppManifestService::loadFromFile(APP_ROOT . '/apps/Hr/manifest.json');
$check(($hrManifest['id'] ?? '') === 'hr' && ($hrManifest['dependencies'] ?? null) === [] && in_array('hr.view', (array)($hrManifest['permissions'] ?? []), true), 'HR app manifest validates as independent app', json_encode([$hrManifest['id'] ?? null, $hrManifest['dependencies'] ?? null, $hrManifest['permissions'] ?? null]));
$check(class_exists('\\Apps\\Hr\\Services\\StaffingAvailabilityReadService'), 'HR-owned staffing read contract class exists');
require_once APP_ROOT . '/apps/SBAIO/Services/StaffingAvailabilityReadService.php';
require_once APP_ROOT . '/apps/Hr/modules/Attendance/Services/AttendanceSubmissionService.php';
require_once APP_ROOT . '/apps/Hr/modules/Leave/Services/LeaveSubmissionService.php';
$check(is_subclass_of('SBAIO\\Services\\StaffingAvailabilityReadService', 'Apps\\Hr\\Services\\StaffingAvailabilityReadService'), 'SBAIO class is a compatibility shim over the HR contract');
$check(class_exists('\\Apps\\Hr\\Services\\AttendanceSubmissionService') && is_subclass_of('Plugins\\Attendance\\Services\\AttendanceSubmissionService', 'Apps\\Hr\\Services\\AttendanceSubmissionService'), 'HR-owned attendance submission contract exists; SBAIO Plugins class is its shim');
$check(class_exists('\\Apps\\Hr\\Services\\LeaveSubmissionService') && is_subclass_of('Plugins\\Leave\\Services\\LeaveSubmissionService', 'Apps\\Hr\\Services\\LeaveSubmissionService'), 'HR-owned leave submission contract exists; SBAIO Plugins class is its shim');

$focus = ProductionOperationService::operatorFocus(date('Y-m-d'), $leader);
$check(($focus['authorized'] ?? false) === true, 'manufacturing focus authorizes without SBAIO tables', json_encode([$focus['authorized'] ?? null, $focus['can_mutate'] ?? null]));
$check(count((array)($focus['queue_rows'] ?? [])) === 1, 'queue rows render without SBAIO evidence');

// Work Entry staff loader degrades to [] (service contract catches missing tables).
$composer = new \Apps\Shell\Composers\WorkEntryComposer('indleader' . $suffix, ['dashboard_type' => 'operator']);
$loader = new ReflectionMethod($composer, 'loadActiveStaff');
$options = $loader->invoke($composer);
$check(is_array($options) && $options === [], 'staff options degrade to [] without SBAIO tables');

// Staffing read contract itself reports unavailable (not a fatal, not zeros-as-evidence).
$scheduled = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledForDate(date('Y-m-d'));
$check(($scheduled['state'] ?? '') === 'unavailable', 'HR read contract reports unavailable without SBAIO tables', json_encode($scheduled['state'] ?? null));
$recorded = \Apps\Hr\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate($orgId, $machineId, date('Y-m-d'));
$check(($recorded['state'] ?? '') === 'unavailable', 'recorded-assignments read reports unavailable without SBAIO tables');

// HR-owned schema phase (Pass 226): the HR migration creates the
// shared HR tables (physical sbaio_* names preserved) with SBAIO absent.
$migrationSql = (string)file_get_contents(APP_ROOT . '/apps/Hr/migrations/001_hr_core_tables.sql');
$migrationSql = trim((string)preg_replace('/^--.*$/m', '', $migrationSql));
foreach (array_filter(array_map('trim', explode(';', $migrationSql))) as $statement) {
    if ($statement !== '') {
        DB::query($statement);
    }
}
$scheduledAfter = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledForDate(date('Y-m-d'));
$check(($scheduledAfter['state'] ?? '') === 'recorded' && (int)($scheduledAfter['scheduled_count'] ?? -1) === 0, 'HR-owned schema serves reads after migration (recorded, empty)', json_encode($scheduledAfter));
DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status) VALUES (9101, 'HR Probe Staff', 'HRP-9101', 'active')");
$staffOptionsAfter = \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptions();
$check(count($staffOptionsAfter) === 1 && (int)($staffOptionsAfter[0]['id'] ?? 0) === 9101, 'staff identity read works on HR-owned schema without SBAIO', json_encode($staffOptionsAfter));
DB::query("INSERT INTO sbaio_schedule_assignments (staff_id, organization_id, machine_id, assignment_role, schedule_date) VALUES (9101, ?, ?, 'operator', ?)", [$orgId, $machineId, date('Y-m-d')]);
$recordedAfter = \Apps\Hr\Services\StaffingAvailabilityReadService::recordedAssignmentsForMachineDate($orgId, $machineId, date('Y-m-d'));
$check(($recordedAfter['state'] ?? '') === 'recorded' && (int)($recordedAfter['count'] ?? -1) === 1, 'recorded-assignments read works on HR-owned schema', json_encode($recordedAfter));

DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['INDB-' . $suffix, 'Independence Org B']);
$orgB = (int)DB::conn()->insert_id;

// Organization isolation (Pass 239): additive org columns, FK
// enforcement, legacy NULL preservation, org-scoped contract reads.
// Pass 241 pre-migration: ordinary actor writes fail closed while
// the organization column is absent; platform-admin actors keep
// legacy write access.
$preMigDenied = false;
try {
    \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
        'staff_id' => 9101,
        'attendance_date' => date('Y-m-d', strtotime('-3 days')),
    ], null, $leaderId, false);
} catch (\Throwable) {
    $preMigDenied = true;
}
$check($preMigDenied, 'pre-migration ordinary actor attendance write fails closed (Pass 241)');
$preMigAdminId = \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
    'staff_id' => 9101,
    'attendance_date' => date('Y-m-d', strtotime('-3 days')),
], null, null, true);
$check($preMigAdminId > 0, 'pre-migration platform-admin attendance write preserved (Pass 241)');

$orgScopeSql = (string)file_get_contents(APP_ROOT . '/apps/Hr/migrations/002_hr_organization_scope.sql');
$orgScopeSql = trim((string)preg_replace('/^--.*$/m', '', $orgScopeSql));
foreach (array_filter(array_map('trim', explode(';', $orgScopeSql))) as $orgStatement) {
    DB::query($orgStatement);
}
$check(\Apps\Hr\Services\StaffingAvailabilityReadService::staffOrganizationColumnAvailable() === true, 'organization column available after Pass 239 migration');
$check(in_array($orgId, \Apps\Hr\Services\StaffingAvailabilityReadService::userOrganizationIds($leaderId), true), 'HR contract resolves viewer organization memberships (Pass 239)');
DB::query("INSERT INTO sbaio_staff (id, organization_id, full_name, employee_code, employment_status) VALUES (9102, ?, 'Org Scoped Staff', 'HRS-9102', 'active')", [$orgId]);
$orgOptions = \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptionsForOrganization($orgId);
$check(count($orgOptions) === 1 && (int)($orgOptions[0]['id'] ?? 0) === 9102, 'org-scoped staff options include own-org, exclude legacy NULL (Pass 239)', json_encode($orgOptions));
$fkRejected = false;
try {
    DB::query("INSERT INTO sbaio_staff (organization_id, full_name, employment_status) VALUES (999999, 'Bogus Org Staff', 'active')");
} catch (\Throwable) {
    $fkRejected = true;
}
$bogusRow = DB::fetchOne("SELECT COUNT(*) AS c FROM sbaio_staff WHERE full_name = 'Bogus Org Staff'") ?: [];
$check($fkRejected || (int)($bogusRow['c'] ?? -1) === 0, 'organization FK rejects bogus organization (Pass 239)', json_encode([$fkRejected, $bogusRow]));
DB::query("INSERT INTO sbaio_schedule_assignments (staff_id, organization_id, machine_id, assignment_role, schedule_date) VALUES (9102, ?, ?, 'operator', ?)", [$orgId, $machineId, date('Y-m-d')]);
$orgScheduled = \Apps\Hr\Services\StaffingAvailabilityReadService::scheduledCountForOrganization(date('Y-m-d'), $orgId);
$check(($orgScheduled['state'] ?? '') === 'recorded' && (int)($orgScheduled['scheduled_count'] ?? -1) >= 1, 'org-scoped scheduled count via recorded assignments (Pass 239)', json_encode($orgScheduled));

DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['ind-leader-b-' . $suffix . '@example.test', 'not-used', 'indleaderb' . $suffix, 'Ind Leader B', 'Production Leader', 'app_user', 'editor']);
$leaderBId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$leaderBId, $orgB, 'active']);

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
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

// Real scope resolution parity (Pass 258 baseline): assignment +
// operational-scope rows resolve through the real Base service.
require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
\Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
DB::query("INSERT INTO user_dashboard_assignments (user_id, dashboard_type, default_app, assigned_apps, access_profiles, permissions, account_class) VALUES (?, 'production_leader', 'manufacturing', 'manufacturing', 'production_operations', '', 'app_user') ON DUPLICATE KEY UPDATE assigned_apps='manufacturing'", [$leaderId]);
DB::query("INSERT INTO user_operational_scopes (user_id, machine_id, part_id, is_active) VALUES (?, ?, ?, 1)", [$leaderId, $machineId, $productId]);
DB::query("INSERT IGNORE INTO user_module_visibility (user_id, module_key, is_enabled) VALUES (?, 'production', 1), (?, 'machines', 1)", [$leaderId, $leaderId]);
$resolvedContext = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($leader);
$check(($resolvedContext['scope']['machine_ids'] ?? []) === [$machineId] && ($resolvedContext['scope']['part_ids'] ?? []) === [$productId], 'real scope resolution returns seeded machine/part scope (Pass 258 baseline)', json_encode($resolvedContext['scope'] ?? null));
$check(in_array('manufacturing', (array)($resolvedContext['assigned_apps'] ?? []), true), 'real context resolves manufacturing assignment (Pass 258 baseline)', json_encode($resolvedContext['active_assigned_apps'] ?? null));
$check(\Plugins\Base\Services\UserDashboardAssignmentService::canAccessModule($leader, 'machines') === true && \Plugins\Base\Services\UserDashboardAssignmentService::canAccessModule($leader, 'sbaio_staff') === false, 'real module visibility gates unlisted modules (Pass 258 baseline)');
$assignmentRows = \Plugins\Base\Services\UserDashboardAssignmentService::listAssignmentRows(['user_id' => $leaderId], true);
$auditRow = $assignmentRows[0] ?? null;
$audit = is_array($auditRow) ? ($auditRow['effective_permission_audit'] ?? null) : null;
$check(is_array($audit) && array_key_exists('areas', $audit) && array_key_exists('permission_trace', $audit) && array_key_exists('visibility_trace', $audit), 'permission audit builders produce trace structure (Pass 259 baseline)', json_encode(is_array($audit) ? array_keys($audit) : $audit));
$check(($auditRow['authority_role'] ?? '') === 'app_user' && in_array('machines', (array)($audit['effective']['module_visibility'] ?? []), true) && in_array('production', (array)($audit['effective']['module_visibility'] ?? []), true), 'permission audit resolves authority + module visibility (Pass 259 baseline)', json_encode([$auditRow['authority_role'] ?? null, $audit['effective']['module_visibility'] ?? null]));

// Path-classification parity (Pass 259 baseline): route->app/module/token
// classification and governance-only denial through the real Base service.
$pathCall = static function (string $method, array $args): mixed {
    $m = new ReflectionMethod(\Plugins\Base\Services\UserDashboardAssignmentService::class, $method);
    $m->setAccessible(true);
    return $m->invoke(null, ...$args);
};
$check($pathCall('appForPath', ['/apps/manufacturing/production-plans']) === 'manufacturing' && $pathCall('appForPath', ['/ops/access-control']) === 'platform' && $pathCall('appForPath', ['/qc-entries/add']) === 'manufacturing' && $pathCall('appForPath', ['/unknown']) === '', 'path classification resolves app keys (Pass 259 baseline)');
$check($pathCall('moduleForPath', ['/apps/manufacturing/materials']) === 'materials' && $pathCall('moduleForPath', ['/manufacturing/coverage']) === 'coverage' && $pathCall('moduleForPath', ['/apps/sbaio/staff']) === 'sbaio_staff' && $pathCall('moduleForPath', ['/apps/manufacturing/daily-orders']) === 'demands', 'path classification resolves module keys (Pass 259 baseline)');
$check($pathCall('tokensForPath', ['/ops/access-control']) === ['view' => 'user_control_board', 'table' => 'user_dashboard_assignments'] && $pathCall('tokensForPath', ['/apps/manufacturing/qc-dashboard']) === ['view' => 'qc_release_board', 'table' => 'qc_entries', 'chart' => 'qc_pass_rate'], 'path classification resolves surface tokens (Pass 259 baseline)');
$check($pathCall('dashboardTypeForPath', ['/apps/manufacturing/qc-dashboard']) === 'qc_leader' && $pathCall('isDashboardRoute', ['/apps/manufacturing/assembly-dashboard']) === true && $pathCall('isDashboardRoute', ['/apps/manufacturing/production-plans']) === false, 'path classification resolves dashboard types (Pass 259 baseline)');
$check($pathCall('isPlatformOnlyPath', ['/admin']) === true && $pathCall('isPlatformOnlyPath', ['/apps/manufacturing/production-plans']) === false && $pathCall('isSupervisoryOnlyPath', ['/ops/approval-inbox']) === true && $pathCall('isGovernanceOnlyPath', ['/ops/access-control']) === true, 'path classification marks platform/supervisory/governance routes (Pass 259 baseline)');
$check($pathCall('isQcEntryExecutionPath', ['/qc-entries/add', 'GET']) === true && $pathCall('isQcEntryExecutionPath', ['/qc-entries/add', 'DELETE']) === false && $pathCall('normalizeModuleKey', ['staff']) === 'sbaio_staff' && $pathCall('normalizeModuleKey', [' mfg.qc ']) === 'qc', 'path classification gates QC execution + module synonyms (Pass 259 baseline)');
$routeDecision = \Plugins\Base\Services\UserDashboardAssignmentService::routeAccessDecision(null, '/');
$check(($routeDecision['allowed'] ?? null) === false && ($routeDecision['reason'] ?? '') === 'unauthenticated', 'route access denies unauthenticated callers (Pass 259 baseline)');
$governanceDecision = \Plugins\Base\Services\UserDashboardAssignmentService::routeAccessDecision($leader, '/ops/access-control');
$check(($governanceDecision['allowed'] ?? null) === false && ($governanceDecision['reason'] ?? '') === 'governance_only', 'route access denies governance-only path for app_user (Pass 259 baseline)', json_encode($governanceDecision));

// Access-defaults/normalization parity (Pass 261 baseline): account/dashboard
// normalization, token helpers, profile resolution and permission denials.
$check($pathCall('normalizeAccountType', ['', 'admin']) === 'platform_admin' && $pathCall('normalizeAccountType', ['', 'appadmin']) === 'app_admin' && $pathCall('normalizeAccountType', ['bogus', 'operator']) === 'app_user' && $pathCall('normalizeAccountType', ['TV_Display', '']) === 'tv_display', 'access defaults normalize account types (Pass 261 baseline)');
$check($pathCall('normalizeAccountClass', ['', 'platform_admin', '']) === 'platform_operations' && $pathCall('normalizeAccountClass', ['', 'app_admin', '']) === 'app_administration' && $pathCall('normalizeAccountClass', ['', 'app_user', '']) === 'app_user' && $pathCall('normalizeAccountClass', ['bogus', 'platform_admin', 'sysadmin']) === 'platform_security', 'access defaults normalize account classes (Pass 261 baseline)');
$check($pathCall('accountTypeForAccountClass', ['platform_security', 'app_user']) === 'platform_admin' && $pathCall('accountClassForAccountType', ['app_admin']) === 'app_administration' && $pathCall('legacyTierForAccountType', ['platform_admin']) === 'admin' && $pathCall('legacyTierForAccountType', ['app_user']) === 'editor', 'access defaults map account type/class/tier (Pass 261 baseline)');
$check($pathCall('normalizeDashboardType', ['assembly_leader', 'app_user', '']) === 'assembly_leader' && $pathCall('normalizeDashboardType', ['bogus', 'app_user', 'QC Leader']) === 'qc_leader' && $pathCall('normalizeDashboardType', ['anything', 'tv_display', '']) === 'display' && $pathCall('normalizeDashboardType', ['x', 'platform_admin', '']) === 'platform_admin', 'access defaults normalize dashboard types (Pass 261 baseline)');
$check($pathCall('normalizeOperationalRole', ['']) === 'Production Leader' && $pathCall('normalizeMode', [' Manual ']) === 'manual' && $pathCall('normalizeMode', ['x']) === 'auto' && $pathCall('canonicalAppKey', ['ERP_Core']) === 'platform' && $pathCall('canonicalAppKey', [' HR ']) === 'hr', 'access defaults normalize role/mode/app keys (Pass 261 baseline)');
$check($pathCall('csvTokens', [' B, a,,bad token!,a']) === ['b', 'a'] && $pathCall('mergeTokenCsv', ['a,b', 'b,c']) === 'a,b,c' && $pathCall('nullIfEmpty', ['  ']) === null && $pathCall('nullIfEmpty', [' x ']) === 'x', 'access defaults token helpers (Pass 261 baseline)');
$check($pathCall('resolveAccessProfileKeys', ['production_operations, bogus_profile']) === ['production_operations'] && $pathCall('resolveRolePackKeys', ['production_operations']) === ['production_operations'], 'access defaults resolve profile keys against registry (Pass 261 baseline)');
$check($pathCall('normalizeAccessProfileKeysForContext', [['manufacturing_admin', 'production_operations'], 'app_user', 'production_leader']) === ['production_operations'] && $pathCall('normalizeAccessProfileKeysForContext', [['manufacturing_planning', 'production_operations'], 'app_user', 'my_work']) === ['production_operations'], 'access defaults deny admin-only/leader profiles in wrong context (Pass 261 baseline)');
$check($pathCall('normalizePermissionTokensForContext', [['ops.my_work.view', 'materials.admin', 'qc_entries.leader.view'], 'app_user', 'production_leader']) === ['ops.my_work.view', 'qc_entries.leader.view'] && $pathCall('normalizePermissionTokensForContext', [['ops.my_work.view', 'materials.admin', 'qc_entries.leader.view'], 'app_user', 'my_work']) === ['ops.my_work.view'], 'access defaults deny admin-only/leader permission tokens in wrong context (Pass 261 baseline)');
$profileBundle = $pathCall('composeAccessProfileDefaults', [['production_operations']]);
$check(($profileBundle['assigned_apps'] ?? '') === 'manufacturing' && ($profileBundle['permissions'] ?? '') === 'ops.my_work.view' && ($profileBundle['table_access'] ?? '') === 'production_queue' && ($profileBundle['module_visibility'] ?? '') === 'production' && ($profileBundle['default_app'] ?? '') === 'manufacturing', 'access defaults compose production_operations profile (Pass 261 baseline)', json_encode($profileBundle));
$check($pathCall('parseCrossFunctionalAccess', ['cross_order_access:approve,bogus:view,cross_production_access:boguslevel']) === ['cross_order_access' => 'approve', 'cross_production_access' => 'view'] && $pathCall('serializeCrossFunctionalAccess', [['cross_production_access' => 'view', 'cross_order_access' => 'approve']]) === 'cross_order_access:approve,cross_production_access:view', 'access defaults parse/serialize cross-functional grants (Pass 261 baseline)');
$crossBundle = $pathCall('composeCrossFunctionalDefaults', [['cross_order_access' => 'view']]);
$check(str_contains((string)($crossBundle['permissions'] ?? ''), 'daily_orders.360.view') && str_contains((string)($crossBundle['module_visibility'] ?? ''), 'demands'), 'access defaults compose cross-functional bundle (Pass 261 baseline)', json_encode($crossBundle));
$check($pathCall('composeAccountClassDefaults', ['nonexistent_class']) === $pathCall('composeAccountClassDefaults', ['app_user']) && ($pathCall('composeAccountClassDefaults', ['app_user'])['permissions'] ?? '') === 'ops.my_work.view', 'access defaults fall back to app_user account-class baseline (Pass 261 baseline)');
$roleDefaults = $pathCall('suggestedDefaultsForRole', ['Production', 'app_user']);
$check(($roleDefaults['authority_role'] ?? '') === 'app_user' && ($roleDefaults['dashboard_type'] ?? '') === 'my_work' && ($roleDefaults['default_app'] ?? '') === 'manufacturing' && ($roleDefaults['access_profiles'] ?? '') === 'production_operations', 'access defaults suggest role defaults for Production (Pass 261 baseline)', json_encode($roleDefaults));
$check($pathCall('resolveAssignedApps', ['manufacturing,Platform', 'manufacturing']) === ['manufacturing', 'platform'] && $pathCall('resolveDefaultApp', ['', 'HR']) === 'hr', 'access defaults resolve assigned/default apps (Pass 261 baseline)');

// Permission-audit leaf helpers (Pass 262 baseline): operator-view
// normalization, token set math, and surface-class token filtering denials.
$check($pathCall('normalizeOperatorViewsCsv', ['parts-detail,unknown-view,alerts']) === 'parts,notifications,dashboard,account' && $pathCall('normalizeOperatorViewsCsv', ['']) === 'dashboard,account', 'permission audit normalizes operator views csv (Pass 262 baseline)');
$check($pathCall('tokensDifference', [['a', 'b', 'c'], ['b']]) === ['a', 'c'] && $pathCall('normalizeTokenArray', [[' A ', 'b', 'A', '']]) === ['a', 'b'], 'permission audit token set helpers (Pass 262 baseline)');
$check($pathCall('filterGeneratedTokensForAccountType', [['ops.my_work.view', 'admin.tools.access', 'workflow.qc_entry.approve'], 'permission', 'app_user']) === ['ops.my_work.view'] && $pathCall('filterGeneratedTokensForAccountType', [['ops.my_work.view', 'admin.tools.access', 'workflow.qc_entry.approve'], 'permission', 'app_admin']) === ['ops.my_work.view', 'workflow.qc_entry.approve'], 'permission audit filters governance/supervisory tokens by account type (Pass 262 baseline)');
$check($pathCall('moduleVisibilityForUser', [$leaderId]) === ['machines', 'production'], 'module visibility read returns seeded modules (Pass 262 baseline)', json_encode($pathCall('moduleVisibilityForUser', [$leaderId])));

// Write-path isolation (Pass 240): submission services validate and
// stamp organization; foreign/legacy-with-expected writes fail closed.
$writeDate = date('Y-m-d', strtotime('-1 day'));
$attendanceId = \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
    'staff_id' => 9102,
    'attendance_date' => $writeDate,
    'work_start_time' => '08:00',
    'day_marker' => 'workday',
], $orgId, $leaderId);
$stampedRow = DB::fetchOne('SELECT organization_id FROM sbaio_attendance_daily WHERE id = ?', [$attendanceId]) ?: [];
$check((int)($stampedRow['organization_id'] ?? -1) === $orgId, 'attendance submission stamps staff organization (Pass 240)', json_encode($stampedRow));
$foreignWriteDenied = false;
try {
    \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
        'staff_id' => 9102,
        'attendance_date' => $writeDate,
    ], $orgB);
} catch (\Throwable) {
    $foreignWriteDenied = true;
}
$check($foreignWriteDenied, 'attendance submission denies foreign expected organization (Pass 240)');
$legacyWriteDenied = false;
try {
    \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
        'staff_id' => 9101,
        'attendance_date' => $writeDate,
    ], $orgId);
} catch (\Throwable) {
    $legacyWriteDenied = true;
}
$check($legacyWriteDenied, 'attendance submission denies legacy NULL-org staff under expected organization (Pass 240)');
$legacyId = \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
    'staff_id' => 9101,
    'attendance_date' => $writeDate,
], null, null, true);
$legacyRow = DB::fetchOne('SELECT organization_id FROM sbaio_attendance_daily WHERE id = ?', [$legacyId]) ?: [];
$check($legacyId > 0 && ($legacyRow['organization_id'] ?? null) === null, 'legacy NULL-org staff writable by platform admin without expected organization (Pass 241)');
$leaveId = \Plugins\Leave\Services\LeaveSubmissionService::createRequest([
    'staff_id' => 9102,
    'leave_type' => 'annual',
    'start_date' => $writeDate,
    'end_date' => $writeDate,
], $orgId, $leaderId);
$leaveRow = DB::fetchOne('SELECT organization_id, leave_status FROM sbaio_leave_requests WHERE id = ?', [$leaveId]) ?: [];
$check((int)($leaveRow['organization_id'] ?? -1) === $orgId && ($leaveRow['leave_status'] ?? '') === 'draft', 'leave submission stamps organization and stays draft (Pass 240)', json_encode($leaveRow));
$foreignLeaveDenied = false;
try {
    \Plugins\Leave\Services\LeaveSubmissionService::createRequest([
        'staff_id' => 9102,
        'start_date' => $writeDate,
        'end_date' => $writeDate,
    ], $orgB);
} catch (\Throwable) {
    $foreignLeaveDenied = true;
}
$check($foreignLeaveDenied, 'leave submission denies foreign expected organization (Pass 240)');
$crossOrgActorDenied = false;
try {
    \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
        'staff_id' => 9102,
        'attendance_date' => $writeDate,
    ], null, $leaderBId, false);
} catch (\Throwable) {
    $crossOrgActorDenied = true;
}
$check($crossOrgActorDenied, 'org-B actor cannot write attendance for org-A staff (Pass 241)');
$legacyActorDenied = false;
try {
    \Plugins\Attendance\Services\AttendanceSubmissionService::recordManualEntry([
        'staff_id' => 9101,
        'attendance_date' => date('Y-m-d', strtotime('-2 days')),
    ], null, $leaderId, false);
} catch (\Throwable) {
    $legacyActorDenied = true;
}
$check($legacyActorDenied, 'ordinary actor cannot write for legacy NULL-org staff post-migration (Pass 241)');
$noActorDenied = false;
try {
    \Plugins\Leave\Services\LeaveSubmissionService::createRequest([
        'staff_id' => 9102,
        'start_date' => $writeDate,
        'end_date' => $writeDate,
    ]);
} catch (\Throwable) {
    $noActorDenied = true;
}
$check($noActorDenied, 'actor-less leave submission denied (Pass 241)');

// Structural: every Manufacturing/Shell SBAIO require site is guarded.
$guardedFiles = [
    '/apps/Manufacturing/Services/ProductionOperationService.php',
    '/apps/Manufacturing/Services/ProductionDisruptionImpactService.php',
    '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php',
    '/apps/Shell/Composers/WorkEntryComposer.php',
];
foreach ($guardedFiles as $relativePath) {
    $source = (string)file_get_contents(APP_ROOT . $relativePath);
    $hasSbaioRequire = str_contains($source, "require_once APP_ROOT . '/apps/Sbaio/") || str_contains($source, "require_once APP_ROOT . '/apps/SBAIO/");
    if (!$hasSbaioRequire) {
        continue;
    }
    $check(str_contains($source, 'is_file(') || str_contains($source, 'catch'), 'SBAIO require sites guarded in ' . basename($relativePath));
}

// HR contract parity for SBAIO consumers (Pass 234): period rows,
// identity lookups, selection/dimension reads, dashboard counts.
DB::query("INSERT INTO sbaio_attendance_daily (staff_id, attendance_date, work_start_at, work_end_at, day_marker) VALUES (9101, ?, '08:00:00', NULL, 'workday')", [date('Y-m-d')]);
DB::query("INSERT INTO sbaio_leave_requests (staff_id, leave_type, start_date, end_date, leave_status) VALUES (9101, 'annual', ?, ?, 'approved')", [date('Y-m-d'), date('Y-m-d')]);
$hrService = 'Apps\\Hr\\Services\\StaffingAvailabilityReadService';
$attendanceRows = $hrService::attendanceRowsForStaffPeriod(9101, date('Y-m-d'), date('Y-m-d'));
$check(count($attendanceRows) === 1, 'HR contract returns attendance rows for staff period (Pass 234)');
$leaveRows = $hrService::approvedLeaveRowsForStaffPeriod(9101, date('Y-m-d'), date('Y-m-d'));
$check(count($leaveRows) === 1, 'HR contract returns approved overlapping leave (Pass 234)');
$check($hrService::findStaffById(9101) !== null && $hrService::findStaffByFullName('HR Probe Staff') !== null, 'HR contract resolves staff by id and full name (Pass 234)');
$check($hrService::countMissingPunches() >= 1 && $hrService::countPendingLeaveRequests() >= 1, 'HR contract dashboard counts match inserted evidence (Pass 234)', json_encode([$hrService::countMissingPunches(), $hrService::countPendingLeaveRequests()]));
$selection = $hrService::staffRowsForSelection('', '');
$check(in_array(9101, array_map(static fn ($row): int => (int)($row['id'] ?? 0), $selection), true), 'HR contract staff selection for timecards (Pass 234)');
$check($hrService::workforceCounts()['staff'] >= 1, 'HR contract workforce counts (Pass 234)');

// Structural: SBAIO no longer queries HR-owned tables directly.
foreach ([
    '/apps/SBAIO/modules/Timecards/Services/TimecardService.php',
    '/apps/SBAIO/modules/Timecards/Services/TimecardGenerationService.php',
    '/apps/SBAIO/modules/Timecards/Views/report.php',
    '/apps/SBAIO/modules/Payroll/Services/PayrollParityValidationService.php',
    '/apps/SBAIO/modules/Payroll/Services/LegacyWorkbookImportService.php',
    '/apps/SBAIO/modules/Payroll/Services/PayrollScaffoldService.php',
    '/apps/SBAIO/modules/Payroll/Controllers/PayrollController.php',
    '/apps/SBAIO/Services/SbaioLegacyImportService.php',
    '/apps/SBAIO/Controllers/SbaioDashboardController.php',
] as $sbaioConsumerPath) {
    $consumerSource = (string)file_get_contents(APP_ROOT . $sbaioConsumerPath);
    $hasDirectHrQuery = str_contains($consumerSource, 'FROM sbaio_staff')
        || str_contains($consumerSource, 'FROM sbaio_attendance_daily')
        || str_contains($consumerSource, 'FROM sbaio_leave_requests')
        || str_contains($consumerSource, 'FROM sbaio_schedule_assignments')
        || str_contains($consumerSource, 'FROM sbaio_holiday_calendar')
        || str_contains($consumerSource, 'JOIN sbaio_staff');
    $check(!$hasDirectHrQuery, 'SBAIO consumer reads HR via contract: ' . basename($sbaioConsumerPath) . ' (Pass 234)');
}

// HR module screen migration (Pass 229): modules live under Hr, gone
// from SBAIO, canonical HR routes registered, SBAIO GET compat present.
foreach (['Staff', 'Attendance', 'Leave', 'Schedules'] as $hrModule) {
    $check(is_file(APP_ROOT . '/apps/Hr/modules/' . $hrModule . '/routes.php'), 'HR module routes exist for ' . $hrModule);
    $check(!is_dir(APP_ROOT . '/apps/SBAIO/modules/' . $hrModule), 'SBAIO module dir removed for ' . $hrModule);
    $hrRoutes = (string)file_get_contents(APP_ROOT . '/apps/Hr/modules/' . $hrModule . '/routes.php');
    $check(str_contains($hrRoutes, "/apps/hr/" . strtolower($hrModule)), 'canonical HR route registered for ' . $hrModule);
    $check(str_contains($hrRoutes, 'hr_require_access('), 'HR module routes gate via hr_require_access for ' . $hrModule);
    $check(!str_contains($hrRoutes, 'ModuleReportRegistryService'), 'HR module routes free of SBAIO registry for ' . $hrModule);
}
$sbaioRoutes = (string)file_get_contents(APP_ROOT . '/apps/SBAIO/routes.php');
$check(str_contains($sbaioRoutes, 'Compatibility redirects (Pass 229)'), 'SBAIO bookmark compatibility redirects present');
$check(is_file(APP_ROOT . '/apps/Hr/Services/HrReportExportService.php'), 'HR-owned report export service exists');

// Access policy after migration (Pass 230): legacy SBAIO assignment
// grants view only; manage/export require HR assignment or explicit
// ACL permission; export (salary-bearing CSV) is stricter than view.
$hrBootstrap = (string)file_get_contents(APP_ROOT . '/apps/Hr/bootstrap.php');
$check(str_contains($hrBootstrap, "function hr_require_access(string \$level = 'view', string \$module = '')"), 'hr_require_access is level+module aware (Pass 230)');
$check(str_contains($hrBootstrap, "'hr.' . \$module . '.manage'") && str_contains($hrBootstrap, "'hr.' . \$module . '.export'") && str_contains($hrBootstrap, "'hr.' . \$module . '.view'"), 'module-specific permissions evaluated (Pass 230)');
$check(str_contains($hrBootstrap, "\$level === 'view' && in_array('sbaio', \$assigned, true)"), 'legacy SBAIO assignment limited to view level (Pass 230)');
$check(str_contains($hrBootstrap, "in_array('hr', \$assigned, true) && \$level !== 'export'"), 'HR assignment does not by itself grant export (Pass 230)');
foreach (['Staff', 'Attendance', 'Leave', 'Schedules'] as $hrModule) {
    $modRoutes = (string)file_get_contents(APP_ROOT . '/apps/Hr/modules/' . $hrModule . '/routes.php');
    $slug = strtolower($hrModule);
    $check(str_contains($modRoutes, "hr_require_access('manage', '{$slug}')"), "mutations gated at manage level for {$hrModule} (Pass 230)");
    $check(str_contains($modRoutes, "hr_require_access('export', '{$slug}')"), "export gated at export level for {$hrModule} (Pass 230)");
    $check(str_contains($modRoutes, "hr_require_access('view', '{$slug}')"), "screens gated at view level for {$hrModule} (Pass 230)");
}

// CORE-2 app grants (approved Pass 238): hr/catalog assigned users
// resolve view+manage keys; export keys stay excluded.
try {
    $appGrants = \App\Core\AclPolicy::appPermissionGrants();
    $check(in_array('hr.staff.view', $appGrants['hr'] ?? [], true) && in_array('hr.schedules.manage', $appGrants['hr'] ?? [], true), 'CORE-2 hr app grants seeded with module view/manage keys');
    $check(in_array('catalog.products.manage', $appGrants['catalog'] ?? [], true), 'CORE-2 catalog app grants seeded');
    $allGrantKeys = array_merge(...array_values($appGrants));
    $check(!in_array('hr.export', $allGrantKeys, true) && !in_array('hr.manage', $allGrantKeys, true) && !in_array('catalog.export', $allGrantKeys, true) && !in_array('catalog.manage', $allGrantKeys, true), 'CORE-2 export/manage umbrella keys deliberately excluded from app grants');
    $aclMethod = new ReflectionMethod(\App\Core\AclPolicy::class, 'effectivePermissionsForContext');
    $aclMethod->setAccessible(true);
    $hrEffective = $aclMethod->invoke(null, ['authority_role' => 'app_user', 'assigned_apps' => ['hr']], null);
    $check(isset($hrEffective['hr.staff.view']) && isset($hrEffective['hr.leave.manage']) && !isset($hrEffective['hr.staff.export']), 'CORE-2 hr-assigned context resolves view/manage, not export');
} catch (\Throwable $e) {
    $check(false, 'CORE-2 ACL grant resolution', $e->getMessage());
}

// Lifecycle writes (Pass 270 baseline): create/update/status/save
// against the disposable DB, incl. self-deactivation and last
// platform-admin guards. Placed last: mutations are disposable-local.
$lcCreated = \Plugins\Base\Services\UserDashboardAssignmentService::createUserFromInput([
    'email' => 'lifecycle-probe-' . $suffix . '@example.test',
    'display_name' => 'Lifecycle Probe',
    'operational_role' => 'Production Worker',
    'default_app' => 'manufacturing',
], $leader);
$lcId = (int)($lcCreated['id'] ?? 0);
$lcRow = DB::fetchOne('SELECT authority_role, account_status, role FROM users WHERE id=? LIMIT 1', [$lcId]);
$lcAssignment = DB::fetchOne('SELECT dashboard_type, assigned_apps FROM user_dashboard_assignments WHERE user_id=? LIMIT 1', [$lcId]);
$check($lcId > 0 && ($lcCreated['status'] ?? '') === 'active' && ($lcCreated['verification_status'] ?? '') === 'ready' && ($lcCreated['security_status'] ?? '') === 'standard', 'lifecycle create returns active ready user (Pass 270 baseline)', json_encode($lcCreated));
$check(($lcRow['authority_role'] ?? '') === 'app_user' && ($lcRow['account_status'] ?? '') === 'active' && is_array($lcAssignment) && ($lcAssignment['dashboard_type'] ?? '') !== '', 'lifecycle create persists user + assignment rows (Pass 270 baseline)', json_encode([$lcRow, $lcAssignment]));
$lcInvalidEmail = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::createUserFromInput(['email' => 'not-an-email'], $leader);
} catch (\Throwable $e) {
    $lcInvalidEmail = $e->getMessage();
}
$lcDuplicate = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::createUserFromInput(['email' => $leader['email']], $leader);
} catch (\Throwable $e) {
    $lcDuplicate = $e->getMessage();
}
$check($lcInvalidEmail === 'Invalid email address.' && $lcDuplicate === 'Email already exists.', 'lifecycle create denies invalid/duplicate email (Pass 270 baseline)', $lcInvalidEmail . '|' . $lcDuplicate);
\Plugins\Base\Services\UserDashboardAssignmentService::updateBasicUserFromInput([
    'user_id' => $lcId,
    'email' => 'lifecycle-probe-' . $suffix . '@example.test',
    'display_name' => 'Lifecycle Probe Updated',
    'account_status' => 'active',
], $leader);
$lcUpdatedRow = DB::fetchOne('SELECT display_name, account_status FROM users WHERE id=? LIMIT 1', [$lcId]);
$check(($lcUpdatedRow['display_name'] ?? '') === 'Lifecycle Probe Updated', 'lifecycle basic update persists display name (Pass 270 baseline)');
$lcSelfBlock = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::updateBasicUserFromInput([
        'user_id' => $lcId,
        'email' => 'lifecycle-probe-' . $suffix . '@example.test',
        'account_status' => 'disabled',
    ], ['id' => $lcId, 'email' => 'lifecycle-probe-' . $suffix . '@example.test']);
} catch (\Throwable $e) {
    $lcSelfBlock = $e->getMessage();
}
$lcAfterBlock = DB::fetchOne('SELECT account_status FROM users WHERE id=? LIMIT 1', [$lcId]);
$check($lcSelfBlock === 'Cannot deactivate your own account.' && ($lcAfterBlock['account_status'] ?? '') === 'active', 'lifecycle update denies self-deactivation (Pass 270 baseline)', $lcSelfBlock);
$lcInvalidStatus = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::setUserStatusFromInput(['user_id' => $lcId, 'account_status' => 'bogus'], $leader);
} catch (\Throwable $e) {
    $lcInvalidStatus = $e->getMessage();
}
$check($lcInvalidStatus === 'Invalid account status.', 'lifecycle status denies invalid status value (Pass 270 baseline)');
$lcDisabled = \Plugins\Base\Services\UserDashboardAssignmentService::setUserStatusFromInput(['user_id' => $lcId, 'account_status' => 'disabled'], $leader);
$lcReenabled = \Plugins\Base\Services\UserDashboardAssignmentService::setUserStatusFromInput(['user_id' => $lcId, 'account_status' => 'active'], $leader);
$check($lcDisabled === 'disabled' && $lcReenabled === 'active', 'lifecycle status toggles disable/enable (Pass 270 baseline)');
$lcList = \Plugins\Base\Services\UserDashboardAssignmentService::listLifecycleUsers(['search' => 'lifecycle-probe-' . $suffix]);
$lcListedIds = array_map(static fn(array $r): int => (int)($r['user_id'] ?? $r['id'] ?? 0), $lcList);
$check(in_array($lcId, $lcListedIds, true), 'lifecycle list searches created user (Pass 270 baseline)', json_encode($lcListedIds));
$lcClassList = \Plugins\Base\Services\UserDashboardAssignmentService::listLifecycleUsers(['account_class' => 'app_user']);
$lcClassIds = array_map(static fn(array $r): int => (int)($r['user_id'] ?? $r['id'] ?? 0), $lcClassList);
$check(in_array($leaderId, $lcClassIds, true), 'lifecycle list filters by account class (Pass 270 baseline)');
\Plugins\Base\Services\UserDashboardAssignmentService::saveFromInput([
    'user_id' => $leaderId,
    'authority_role' => 'app_user',
    'operational_role' => 'Production Leader',
    'dashboard_type' => 'production_leader',
    'default_app' => 'manufacturing',
    'assigned_apps' => 'manufacturing',
    'access_profiles' => 'production_operations',
    'scope_machine_ids' => (string)$machineId,
], $leader);
$lcLeaderAssignment = DB::fetchOne('SELECT dashboard_type FROM user_dashboard_assignments WHERE user_id=? LIMIT 1', [$leaderId]);
$lcLeaderContext = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($leader);
$check(($lcLeaderAssignment['dashboard_type'] ?? '') === 'production_leader' && in_array($machineId, (array)($lcLeaderContext['scope']['machine_ids'] ?? []), true), 'lifecycle save persists assignment + operational scope (Pass 270 baseline)', json_encode([$lcLeaderAssignment, $lcLeaderContext['scope']['machine_ids'] ?? null]));
$lcBadProfile = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::saveFromInput([
        'user_id' => $leaderId,
        'workspace_profile_key' => 'Bad Key!',
    ], $leader);
} catch (\Throwable $e) {
    $lcBadProfile = $e->getMessage();
}
$lcAfterBadProfile = DB::fetchOne('SELECT dashboard_type FROM user_dashboard_assignments WHERE user_id=? LIMIT 1', [$leaderId]);
$check($lcBadProfile === 'Invalid workspace profile key format.' && ($lcAfterBadProfile['dashboard_type'] ?? '') === 'production_leader', 'lifecycle save validates workspace key before writes (Pass 270 baseline)', $lcBadProfile);
$lcAdmin = \Plugins\Base\Services\UserDashboardAssignmentService::createUserFromInput([
    'email' => 'lifecycle-admin-' . $suffix . '@example.test',
    'operational_role' => 'Platform Operations',
    'authority_role' => 'platform_admin',
    'default_app' => 'platform',
], $leader);
$lcAdminId = (int)($lcAdmin['id'] ?? 0);
DB::query("UPDATE users SET authority_role='app_admin' WHERE authority_role='platform_admin' AND id<>?", [$lcAdminId]);
$lcSelfDemote = '';
try {
    $pathCall('assertPlatformAdminDemotionAllowed', [$lcAdminId, 'platform_admin', 'app_user', $lcAdminId]);
} catch (\Throwable $e) {
    $lcSelfDemote = $e->getMessage();
}
$check(str_contains($lcSelfDemote, 'Cannot demote your own platform admin account.'), 'lifecycle demotion guard denies self-demotion (Pass 270 baseline)', $lcSelfDemote);
$lcLastAdminDisable = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::setUserStatusFromInput(['user_id' => $lcAdminId, 'account_status' => 'disabled'], $leader);
} catch (\Throwable $e) {
    $lcLastAdminDisable = $e->getMessage();
}
$check($lcLastAdminDisable === 'Cannot deactivate the last active platform admin account.', 'lifecycle status guard denies disabling last active platform admin (Pass 270 baseline)', $lcLastAdminDisable);
$lcLastAdminDemote = '';
try {
    \Plugins\Base\Services\UserDashboardAssignmentService::saveFromInput([
        'user_id' => $lcAdminId,
        'authority_role' => 'app_user',
        'operational_role' => 'Production Worker',
        'assigned_apps' => 'manufacturing',
    ], $leader);
} catch (\Throwable $e) {
    $lcLastAdminDemote = $e->getMessage();
}
$check(str_contains($lcLastAdminDemote, 'Cannot demote the only platform admin account.'), 'lifecycle save guard denies demoting only platform admin (Pass 270 baseline)', $lcLastAdminDemote);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
