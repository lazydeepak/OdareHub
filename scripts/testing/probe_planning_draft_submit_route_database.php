<?php
declare(strict_types=1);

/**
 * Prepared governed disposable-database qualification for Production
 * Planning Slice 1: Draft/overdue queue visibility and governed Draft
 * submission (POST /u/production/plan/status new_status=Planned ->
 * WorkflowTransitionEngine submit) within the operator workspace.
 *
 * STATUS: PREPARED, NOT EXECUTED. This route/workflow family is NOT
 * covered by OWNER-DEC-20261225T124536Z-01's enumeration and is recorded
 * as an additional proposed scope in the pending consolidated Owner
 * authorization request. Assertions encode the REQUIRED contract.
 *
 * Worker modes:
 *  - focus: session user -> ProductionOperationService::operatorFocus,
 *    dumps queue_rows (id/status/approval/workflow/can_submit/can_start).
 *  - route: real Router dispatch POST /u/production/plan/status.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: planning draft-submit qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\Workflow\\' => '/apps/Manufacturing/modules/Workflow/',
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

use App\Core\DB;
use App\Services\AppMigrationService;

if (($argv[1] ?? '') === 'focus') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require APP_ROOT . '/apps/Shell/routes.php';
    $user = \App\Core\Auth::user();
    try {
        $scopeMethod = new \ReflectionMethod(\Apps\Manufacturing\Services\ProductionOperationService::class, 'operatorScope');
        $scopeMethod->setAccessible(true);
        echo 'WORKER_DIAG scope=' . json_encode($scopeMethod->invoke(null, is_array($user) ? $user : null)) . "\n";
    } catch (\Throwable $e) {
        echo 'WORKER_DIAG scope_error=' . $e->getMessage() . "\n";
    }
    $focus = \Apps\Manufacturing\Services\ProductionOperationService::operatorFocus(date('Y-m-d'), is_array($user) ? $user : null);
    echo 'WORKER_DIAG focus_keys=' . json_encode(array_keys($focus)) . ' authorized=' . json_encode($focus['authorized'] ?? null) . "\n";
    $rows = array_map(static fn (array $r): array => [
        'id' => (int)($r['id'] ?? 0),
        'status' => (string)($r['status'] ?? ''),
        'approval_status' => (string)($r['approval_status'] ?? ''),
        'workflow_state' => (string)($r['workflow_state'] ?? ''),
        'can_submit' => !empty($r['can_submit']),
        'can_start' => !empty($r['can_start']),
    ], (array)($focus['queue_rows'] ?? []));
    echo 'WORKER_FOCUS ' . json_encode($rows) . "\n";
    echo 'WORKER_DIAG submit_perm=' . json_encode(\App\Core\AclPolicy::can('workflow.production_plan.submit', is_array($user) ? $user : null)) . "\n";
    try {
        $ctx = platform_user_context_contract()->resolveUserContext(is_array($user) ? $user : []);
        echo 'WORKER_DIAG ctx=' . json_encode([
            'dashboard_type' => $ctx['dashboard_type'] ?? null,
            'access_profiles' => $ctx['access_profiles'] ?? null,
            'app_roles' => $ctx['app_roles'] ?? null,
            'scope' => $ctx['scope'] ?? null,
            'assigned_apps' => $ctx['assigned_apps'] ?? ($ctx['active_assigned_apps'] ?? null),
        ]) . "\n";
        $mem = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId((int)($user['id'] ?? 0));
        echo 'WORKER_DIAG memberships=' . json_encode($mem) . "\n";
    } catch (\Throwable $e) {
        echo 'WORKER_DIAG ctx_error=' . $e->getMessage() . "\n";
    }
    exit(0);
}

if (($argv[1] ?? '') === 'worker') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = !empty($spec['omit_csrf']) ? 'invalid-token' : \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/production/plan/status';
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'ok' => $_SESSION['operator_production_flash_ok'] ?? null,
            'err' => $_SESSION['operator_production_flash_err'] ?? null,
        ]) . "\n";
        $last = error_get_last();
        if ($last !== null && $last['type'] === E_ERROR) {
            echo 'WORKER_FATAL ' . json_encode($last) . "\n";
        }
    });
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
    \Plugins\ProductionPlans\register_production_plan_entity();
    require APP_ROOT . '/apps/Shell/routes.php';
    $router->dispatch('POST', '/u/production/plan/status');
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $name, mixed $value): void {
    echo 'DIAG ' . $name . '=' . json_encode($value) . "\n";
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
$productsFixture = APP_ROOT . '/storage/plansubmit-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.workflow', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Workflow/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/009_user_surface_overrides.sql')))) as $stmt) {
    DB::query($stmt);
}
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("CREATE TABLE IF NOT EXISTS core_apps (id INT AUTO_INCREMENT PRIMARY KEY, app_key VARCHAR(80) NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'disabled', UNIQUE KEY uniq_core_apps_app_key (app_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PLS-A-' . $suffix, 'PlanSubmit org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PLS-B-' . $suffix, 'PlanSubmit org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $handle, int $orgId, string $permissions, string $accessProfiles, string $role = 'Production Leader', string $dashboardType = 'production_leader') use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, $role, 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, $dashboardType, 'app_user', 'manufacturing', 'manufacturing', $permissions, 'production,coverage', 'production', $accessProfiles]
    );
    return $id;
};
$leaderSubmit = $makeUser('plsubmit', $orgA, 'workflow.production_plan.submit', 'production_operations');
$leaderNoSubmit = $makeUser('plnosubmit', $orgA, '', 'production_operations', 'Submitless Operator', 'my_work');
// Deterministic fixture denial: AclPolicy role-permission overrides are
// its own deny mechanism (effectiveRoleDenials applied last).
DB::query("CREATE TABLE IF NOT EXISTS acl_role_permission_overrides (role VARCHAR(100) NOT NULL, perm_key VARCHAR(190) NOT NULL, state VARCHAR(20) NOT NULL DEFAULT 'deny')");
DB::query("INSERT INTO acl_role_permission_overrides (role, perm_key, state) VALUES ('submitless_operator', 'workflow.production_plan.submit', 'deny')");
$viewer = $makeUser('plviewer', $orgA, '', '', 'Production Worker', 'my_work');
$foreignLeader = $makeUser('plforeign', $orgB, 'workflow.production_plan.submit', 'production_operations');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['PlanSubmit Product A', 'PSA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['PlanSubmit Product B', 'PSB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['PSM-A-' . $suffix, 'PlanSubmit Machine A', $orgA, 'Available']);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['PSM-B-' . $suffix, 'PlanSubmit Machine B', $orgB, 'Available']);
$machineB = (int)DB::conn()->insert_id;

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    DB::query('INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')', array_values($use));
    return (int)DB::conn()->insert_id;
};
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$makePlan = static function (string $date, string $status, int $productId, int $machineId, int $orgId, ?string $lockedAt = null) use ($insertFiltered): int {
    return $insertFiltered('production_plans', [
        'plan_date' => $date, 'machine_id' => $machineId, 'product_id' => $productId,
        'organization_id' => $orgId, 'planned_qty' => 25, 'sequence_no' => 1,
        'status' => $status, 'approval_status' => 'Draft', 'plan_type' => 'Manual',
        'coverage_pct' => 0, 'shortage_qty' => 0, 'auto_created' => 0,
        'locked_at' => $lockedAt, 'added_by' => 'probe',
    ]);
};
$draftPast = $makePlan($yesterday, 'Draft', $productA, $machineA, $orgA);
$draftFuture = $makePlan($tomorrow, 'Draft', $productA, $machineA, $orgA);
$draftLocked = $makePlan($yesterday, 'Draft', $productA, $machineA, $orgA, date('Y-m-d H:i:s'));
$plannedPast = $makePlan($yesterday, 'Planned', $productA, $machineA, $orgA);
$inprogPast = $makePlan($yesterday, 'InProgress', $productA, $machineA, $orgA);
$plannedFuture = $makePlan($tomorrow, 'Planned', $productA, $machineA, $orgA);
$completedFuture = $makePlan($tomorrow, 'Completed', $productA, $machineA, $orgA);
$cancelledPast = $makePlan($yesterday, 'Cancelled', $productA, $machineA, $orgA);
$foreignDraft = $makePlan($yesterday, 'Draft', $productB, $machineB, $orgB);

$handles = [
    $leaderSubmit => 'plsubmit' . $suffix,
    $leaderNoSubmit => 'plnosubmit' . $suffix,
    $viewer => 'plviewer' . $suffix,
    $foreignLeader => 'plforeign' . $suffix,
];
$runFocus = static function (int $userId): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' focus ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $rows = [];
    if (preg_match('/WORKER_FOCUS (\[.*\])/', $out, $mm)) {
        $rows = json_decode($mm[1], true) ?: [];
    }
    return ['out' => $out, 'rows' => $rows, 'byId' => array_column($rows, null, 'id')];
};
$runRoute = static function (int $userId, array $post, bool $omitCsrf = false) use ($handles): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'handle' => $handles[$userId],
        'post' => $post,
        'omit_csrf' => $omitCsrf,
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$planRow = static fn (int $id): array => DB::fetchOne('SELECT * FROM production_plans WHERE id=?', [$id]) ?: [];

// V: queue visibility for admitted leader.
$f = $runFocus($leaderSubmit);
$diag('v_focus', trim($f['out']));
$ids = array_keys($f['byId']);
$check(isset($f['byId'][$draftPast], $f['byId'][$draftFuture], $f['byId'][$plannedPast], $f['byId'][$inprogPast], $f['byId'][$plannedFuture]),
    'V1 Draft (any date) + past-due Planned/InProgress + upcoming Planned discoverable', json_encode($ids));
$check(!isset($f['byId'][$completedFuture]) && !isset($f['byId'][$cancelledPast]) && !isset($f['byId'][$foreignDraft]),
    'V2 terminal/cancelled/foreign plans excluded from queue');
$check(count($ids) === count(array_unique($ids)), 'V3 no duplicate queue records');
$check(!empty($f['byId'][$draftPast]['can_submit']) && empty($f['byId'][$draftLocked]['can_submit'] ?? true),
    'V4 can_submit true for eligible Draft, false for locked Draft');

// S1: authorized submit -> engine transition (submitted/Pending, operational Draft retained).
$r = $runRoute($leaderSubmit, ['plan_id' => $draftPast, 'action' => 'submit', 'redirect_to' => '/u/plsubmit' . $suffix . '/production?production_plan_id=' . $draftPast]);
$diag('s1_worker', trim($r['out']));
$row = $planRow($draftPast);
$check(strtolower((string)($row['approval_status'] ?? '')) === 'pending approval' && ($row['status'] ?? '') === 'Draft' && !$r['fatal'] && ($r['flash']['ok'] ?? null) !== null,
    'S1 authorized submit applies engine transition (approval Pending, operational status accurate)', json_encode($row));

// S5: repeated submission rejected by transition rules (already submitted).
$r = $runRoute($leaderSubmit, ['plan_id' => $draftPast, 'action' => 'submit']);
$diag('s5_worker', trim($r['out']));
$check(($planRow($draftPast)['approval_status'] ?? '') === $row['approval_status'] && ($r['flash']['ok'] ?? null) === null,
    'S5 repeated submission rejected, state unchanged');

$diag('s2_focus', trim($runFocus($leaderNoSubmit)['out']));
// S2: actor without submit permission rejected.
$before = $planRow($draftFuture);
$r = $runRoute($leaderNoSubmit, ['plan_id' => $draftFuture, 'action' => 'submit']);
$diag('s2_worker', trim($r['out']));
$check(($planRow($draftFuture)['approval_status'] ?? '') === ($before['approval_status'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'S2 actor lacking submit permission rejected, no persistence');

// S3: coverage-only viewer (no can_mutate) rejected.
$r = $runRoute($viewer, ['plan_id' => $draftFuture, 'action' => 'submit']);
$check(($planRow($draftFuture)['approval_status'] ?? '') === ($before['approval_status'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'S3 coverage-only viewer cannot submit');

// S4: foreign plan submission rejected.
$beforeF = $planRow($foreignDraft);
$r = $runRoute($leaderSubmit, ['plan_id' => $foreignDraft, 'action' => 'submit']);
$diag('s4_worker', trim($r['out']));
$check(($planRow($foreignDraft)['approval_status'] ?? '') === ($beforeF['approval_status'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'S4 foreign-organization Draft submission rejected');

// S6: locked Draft rejected.
$beforeL = $planRow($draftLocked);
$r = $runRoute($leaderSubmit, ['plan_id' => $draftLocked, 'action' => 'submit']);
$check(($planRow($draftLocked)['approval_status'] ?? '') === ($beforeL['approval_status'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'S6 locked Draft submission rejected');

// S7: invalid CSRF rejected.
$before = $planRow($draftFuture);
$r = $runRoute($leaderSubmit, ['plan_id' => $draftFuture, 'action' => 'submit'], true);
$check(($planRow($draftFuture)['approval_status'] ?? '') === ($before['approval_status'] ?? ''),
    'S7 invalid CSRF rejected, no persistence');

// S8: existing Start preserved.
$r = $runRoute($leaderSubmit, ['plan_id' => $plannedFuture, 'new_status' => 'InProgress']);
$check(($planRow($plannedFuture)['status'] ?? '') === 'InProgress' && !$r['fatal'],
    'S8 existing Start transition preserved');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
