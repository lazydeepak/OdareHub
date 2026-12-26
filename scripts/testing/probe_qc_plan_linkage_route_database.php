<?php
declare(strict_types=1);

/**
 * Prepared governed disposable-database qualification for QC-plan
 * inspection linkage: POST /u/production/qc/record with explicit
 * qc_plan_id context validated and persisted through the existing
 * QcEntryRecordingService exact-recording transaction.
 *
 * STATUS: PREPARED, NOT EXECUTED. QC linkage qualification is an
 * additional proposed scope in the pending consolidated Owner
 * authorization request (not granted). Assertions encode the REQUIRED
 * contract. Explicit invalid linkage must fail closed with NO silent
 * unlinked fallback recording.
 *
 * Worker modes:
 *  - route: real Router dispatch POST /u/production/qc/record
 *    (session_id + preset token supported for replay scenario).
 *  - focus: QcLeaderDashboardService::build dump of RunNow remaining
 *    quantities by qc_plan_id.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: QC plan linkage qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\QCPlans\\' => '/apps/Manufacturing/modules/QCPlans/',
        'Plugins\\Workflow\\' => '/apps/Manufacturing/modules/Workflow/',
        'Plugins\\Coverage\\' => '/apps/Manufacturing/modules/Coverage/',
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
    $built = \Plugins\QCEntries\Services\QcLeaderDashboardService::build(['date' => date('Y-m-d')], is_array($user) ? $user : null);
    $remaining = [];
    foreach ((array)($built['run_now'] ?? []) as $row) {
        $remaining[(int)($row['id'] ?? 0)] = (float)($row['remaining_qty'] ?? 0);
    }
    echo 'WORKER_FOCUS ' . json_encode($remaining) . "\n";
    exit(0);
}

if (($argv[1] ?? '') === 'worker') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    if (!empty($spec['session_id']) && is_string($spec['session_id'])) {
        session_id($spec['session_id']);
    }
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = \App\Core\Auth::csrfToken();
    $issuedToken = '';
    if (($spec['token_mode'] ?? 'fresh') === 'fresh') {
        $issuedToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue();
        $_POST['submission_token'] = $issuedToken;
    } elseif (($spec['token_mode'] ?? '') === 'preset') {
        $_POST['submission_token'] = (string)($spec['preset_token'] ?? '');
    }
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/production/qc/record';
    register_shutdown_function(static function () use ($issuedToken): void {
        echo 'WORKER_FLASH ' . json_encode([
            'ok' => $_SESSION['operator_production_flash_ok'] ?? null,
            'err' => $_SESSION['operator_production_flash_err'] ?? null,
            'session_id' => session_id(),
            'issued_token' => $issuedToken,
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
    require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/EntityDefinition.php';
    \Plugins\QCEntries\register_qc_entry_entity();
    require APP_ROOT . '/apps/Shell/routes.php';
    $router->dispatch('POST', '/u/production/qc/record');
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
}

if (($argv[1] ?? '') === 'direct') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
    \Plugins\ProductionPlans\register_production_plan_entity();
    require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/EntityDefinition.php';
    \Plugins\QCEntries\register_qc_entry_entity();
    require APP_ROOT . '/apps/Shell/routes.php';
    try {
        $diagUser = \App\Core\Auth::user();
        $procScope = new \ReflectionMethod(\Apps\Manufacturing\Services\ProcessingOperationService::class, 'operatorScope');
        echo 'DIRECT_PROC_SCOPE ' . json_encode($procScope->invoke(null, is_array($diagUser) ? $diagUser : null)) . "\n";
        echo 'DIRECT_PROD_SCOPE ' . json_encode(\Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope(is_array($diagUser) ? $diagUser : null)) . "\n";
        echo 'DIRECT_LEADER_VIEW ' . json_encode(\App\Core\AclPolicy::canAny(['qc_entries.leader.view'], is_array($diagUser) ? $diagUser : null)) . "\n";
        $outcome = \Apps\Manufacturing\Services\ProcessingOperationService::recordOperatorQcInspection($spec['post'] ?? [], \App\Core\Auth::user());
        echo 'DIRECT_OK ' . json_encode($outcome) . "\n";
    } catch (\Throwable $e) {
        echo 'DIRECT_ERR ' . $e->getMessage() . "\n";
    }
    exit(0);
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
$productsFixture = APP_ROOT . '/storage/qclink-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.qc_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations');
$migration->runMigrations('manufacturing.workflow', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Workflow/migrations');
$migration->runMigrations('manufacturing.coverage', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Coverage/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
$migration->runMigrations('manufacturing.bom', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Bom/migrations');
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/009_user_surface_overrides.sql')))) as $stmt) {
    DB::query($stmt);
}
foreach (['003_handoff_tracking.sql', '005_handoff_tracking_runtime_columns.sql'] as $handoffMigration) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/' . $handoffMigration)))) as $stmt) {
        try { DB::query($stmt); } catch (\Throwable) {}
    }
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
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['QCL-A-' . $suffix, 'QClink org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['QCL-B-' . $suffix, 'QClink org B']);
$orgB = (int)DB::conn()->insert_id;

DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['qcleader-' . $suffix . '@example.test', 'not-used', 'qcleader' . $suffix, 'QC Leader', 'app_user', 'editor']
);
$qcLeader = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$qcLeader, $orgA, 'active']);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
    [$qcLeader, 'qc_leader', 'app_user', 'manufacturing', 'manufacturing', 'qc_entries.leader.view', 'production,qc,processing', 'qc,production', 'qc_coordination,production_operations']
);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['QClink Product A', 'QCLP-A-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['QClink Product B', 'QCLP-B-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['QCLM-A-' . $suffix, 'QClink Machine A', $orgA, 'Available']);
$machineA = (int)DB::conn()->insert_id;

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};

$dailyOrderCols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='daily_orders'");
$dailyOrderHasOrg = in_array('organization_id', array_column($dailyOrderCols, 'COLUMN_NAME'), true);
$dailyOrderRow = ['order_date' => date('Y-m-d'), 'required_date' => date('Y-m-d'), 'customer_name' => 'QClink', 'product_id' => $productA, 'qty' => 100];
if ($dailyOrderHasOrg) {
    $dailyOrderRow['organization_id'] = $orgA;
}
$dailyOrderId = $insertFiltered('daily_orders', $dailyOrderRow);

$planId = $insertFiltered('production_plans', [
    'plan_date' => date('Y-m-d'), 'machine_id' => $machineA, 'product_id' => $productA,
    'organization_id' => $orgA, 'planned_qty' => 100, 'sequence_no' => 1,
    'status' => 'InProgress', 'approval_status' => 'Approved', 'plan_type' => 'Recovery',
    'reference_doctype' => 'DailyOrder', 'reference_name' => (string)$dailyOrderId,
    'coverage_pct' => 0, 'shortage_qty' => 0, 'auto_created' => 0, 'added_by' => 'probe',
    'mold_id' => 9101, 'mold_revision_id' => 9201, 'mold_revision_no' => 1,
    'ipm_contract_version' => 'probe-v1',
    'ipm_engineering_snapshot' => '{"probe":true}',
    'ipm_assumptions_snapshot' => '{"probe":true}',
    'ipm_calculation_snapshot' => '{"probe":true}',
]);
$entryId = $insertFiltered('production_entries', [
    'production_plan_id' => $planId, 'organization_id' => $orgA, 'product_id' => $productA,
    'machine_id' => $machineA, 'production_date' => date('Y-m-d'), 'shift' => 'Day',
    'produced_qty' => 50, 'rejected_qty' => 0, 'good_qty' => 50, 'status' => 'Open',
    'ipm_mold_id' => 9101, 'ipm_mold_revision_id' => 9201, 'ipm_mold_revision_no' => 1,
    'ipm_contract_version' => 'probe-v1',
    'ipm_engineering_snapshot' => '{"probe":true}',
    'ipm_assumptions_snapshot' => '{"probe":true}',
    'ipm_calculation_snapshot' => '{"probe":true}',
]);
$makeQcPlan = static function (array $overrides) use ($insertFiltered, $productA, $dailyOrderId): int {
    return $insertFiltered('qc_plans', array_merge([
        'plan_date' => date('Y-m-d'), 'product_id' => $productA, 'daily_order_id' => $dailyOrderId,
        'planned_qty' => 40, 'priority' => 'Normal', 'status' => 'System Generated',
    ], $overrides));
};
$qcPlanLinked = $makeQcPlan([]);
$qcPlanForeign = $makeQcPlan(['product_id' => $productB, 'daily_order_id' => null]);
$qcPlanTerminal = $makeQcPlan(['status' => 'Completed']);
$qcPlanOtherEntry = $makeQcPlan(['production_entry_id' => 999001]);
$qcPlanUnrelated = $makeQcPlan(['planned_qty' => 30]);

$handle = 'qcleader' . $suffix;
$runRoute = static function (array $post, array $opts = []) use ($qcLeader, $handle): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $qcLeader,
        'handle' => $handle,
        'post' => $post,
        'token_mode' => $opts['token_mode'] ?? 'fresh',
        'preset_token' => $opts['preset_token'] ?? '',
        'session_id' => $opts['session_id'] ?? '',
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$runFocus = static function () use ($qcLeader): array {
    $spec = base64_encode((string)json_encode(['user_id' => $qcLeader]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' focus ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_FOCUS (\{.*\})/', $out, $mm)) {
        return json_decode($mm[1], true) ?: [];
    }
    return ['_raw' => trim($out)];
};
$basePost = static fn (array $overrides = []): array => array_merge([
    'production_entry_id' => $entryId,
    'qc_type' => 'Final',
    'checked_qty' => 10, 'pass_qty' => 8, 'fail_qty' => 2, 'remarks' => 'probe',
    'redirect_to' => '/u/probe/production?production_plan_id=' . $planId,
], $overrides);
$entryCount = static fn (): int => (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries')['n'] ?? 0);

$directSpec = base64_encode((string)json_encode(['user_id' => $qcLeader, 'post' => $basePost(['qc_plan_id' => $qcPlanLinked])]));
$directOut = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' direct ' . escapeshellarg($directSpec) . ' 2>&1');
$diag('direct_l1', trim($directOut));

// L1: valid linked recording persists qc_plan_id and decrements remaining.
$beforeRemaining = $runFocus()[$qcPlanLinked] ?? null;
$beforeUnrelated = $runFocus()[$qcPlanUnrelated] ?? null;
$r = $runRoute($basePost(['qc_plan_id' => $qcPlanLinked]));
$diag('l1_worker', trim($r['out']));
$linkedEntry = DB::fetchOne('SELECT * FROM qc_entries WHERE qc_plan_id=? ORDER BY id DESC LIMIT 1', [$qcPlanLinked]) ?: [];
$afterRemaining = $runFocus()[$qcPlanLinked] ?? null;
$afterUnrelated = $runFocus()[$qcPlanUnrelated] ?? null;
$check($linkedEntry !== [] && !$r['fatal'] && ($r['flash']['ok'] ?? null) !== null,
    'L1 valid linked inspection persisted with qc_plan_id', json_encode($linkedEntry));
$check($beforeRemaining !== null && $afterRemaining !== null && abs((((float)$beforeRemaining) - ((float)$afterRemaining)) - 10.0) < 0.001,
    'L1 RunNow remaining decremented by checked quantity (40 -> 30)', json_encode([$beforeRemaining, $afterRemaining]));
$check($beforeUnrelated !== null && $afterUnrelated !== null && abs(((float)$beforeUnrelated) - ((float)$afterUnrelated)) < 0.001,
    'L1 unrelated QC plan workload unchanged');
$planRowAfter = DB::fetchOne('SELECT status FROM qc_plans WHERE id=?', [$qcPlanLinked]) ?: [];
$check(($planRowAfter['status'] ?? '') === 'System Generated',
    'L1 recording does not implicitly verify/approve/complete the QC plan');

// L2-L6: invalid explicit linkage rejected with no recording (no silent fallback).
$scenarios = [
    ['L2', ['qc_plan_id' => $qcPlanForeign], 'foreign-organization/product-mismatched QC plan'],
    ['L3', ['qc_plan_id' => $qcPlanTerminal], 'terminal QC plan'],
    ['L4', ['qc_plan_id' => 999999999], 'missing QC plan'],
    ['L5', ['qc_plan_id' => $qcPlanOtherEntry], 'QC plan bound to a different production entry'],
    ['L6', ['qc_plan_id' => 'abc'], 'malformed explicit qc_plan_id'],
];
foreach ($scenarios as [$label, $extra, $what]) {
    $countBefore = $entryCount();
    $r = $runRoute($basePost($extra));
    $diag($label . '_worker', trim($r['out']));
    $check($entryCount() === $countBefore && ($r['flash']['ok'] ?? null) === null && !$r['fatal'],
        $label . ' rejected (' . $what . '), no inspection persisted, no unlinked fallback');
}

// L7: legitimate unlinked recording preserved.
$countBefore = $entryCount();
$r = $runRoute($basePost());
$unlinked = DB::fetchOne('SELECT * FROM qc_entries WHERE qc_plan_id IS NULL ORDER BY id DESC LIMIT 1') ?: [];
$check($entryCount() === $countBefore + 1 && $unlinked !== [] && ($r['flash']['ok'] ?? null) !== null,
    'L7 unlinked recording preserves existing behavior (qc_plan_id NULL)');

// L8: replayed submission token rejected (existing protection).
$sessionId = (string)($r['flash']['session_id'] ?? '');
$token = (string)($r['flash']['issued_token'] ?? '');
$countBefore = $entryCount();
$r2 = $runRoute($basePost(['qc_plan_id' => $qcPlanLinked]), ['token_mode' => 'preset', 'preset_token' => $token, 'session_id' => $sessionId]);
$diag('l8_replay', ['countBefore' => $countBefore, 'countAfter' => $entryCount(), 'flash' => $r2['flash'], 'sessionId' => $sessionId, 'token' => $token, 'out' => trim($r2['out'])]);
$check($entryCount() === $countBefore && ($r2['flash']['err'] ?? null) !== null && $sessionId !== '' && $token !== '',
    'L8 replayed submission token rejected, no duplicate inspection (stale ok flash from prior success may coexist; count + replay error are authoritative)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
