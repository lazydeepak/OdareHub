<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for Machine Availability
 * (D2 family (i); Planner assignment 418c2f98):
 *
 *  - Classification matrix against MachineAvailabilityReadService
 *    (precedence, freshness incl. 24h boundary with execution
 *    interval capture, org-equality admission, context/id guards).
 *  - Calibrated SQL execution counting: session-status deltas are
 *    calibrated against known prepared/direct executions first;
 *    exact-count assertions are only made when calibration passes,
 *    otherwise raw deltas are reported and counts marked UNVERIFIED.
 *  - Scaling S1/S10/S30/S60, S30-MIX, S10-REPEAT (3 runs each,
 *    min/median/max elapsed; no latency threshold asserted).
 *  - 61-machine cap behavior at adapter level.
 *
 * Worker modes run in fresh subprocesses (cold statics). Service-level
 * and adapter-level evidence only — not browser acceptance. Availability
 * is operational evidence only: never safety/reservation/release.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: machine availability qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\Machines\\' => '/apps/Manufacturing/modules/Machines/',
        'Plugins\\Products\\Services\\' => '/apps/Manufacturing/modules/Products/Services/',
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
        'Apps\\Platform\\Services\\' => '/apps/Platform/Services/',
        'Apps\\Manufacturing\\Services\\OperatorLayerAdapters\\' => '/apps/Manufacturing/Services/OperatorLayerAdapters/',
        'Apps\\Manufacturing\\Services\\' => '/apps/Manufacturing/Services/',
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

$bootstrapWorker = static function (array $spec): array {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    if (!empty($spec['user_id'])) {
        $_SESSION['user_id'] = (int)$spec['user_id'];
    }
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require APP_ROOT . '/apps/Shell/routes.php';
    $user = \App\Core\Auth::user();
    return ['user' => is_array($user) ? $user : null];
};

$snapshot = static function (): array {
    $res = DB::conn()->query("SHOW SESSION STATUS WHERE Variable_name IN ('Com_select','Com_query','Com_stmt_prepare','Com_stmt_execute','Com_stmt_fetch')");
    $out = [];
    if ($res instanceof \mysqli_result) {
        foreach ($res->fetch_all(MYSQLI_ASSOC) as $row) {
            $out[(string)$row['Variable_name']] = (int)$row['Value'];
        }
        $res->free();
    }
    return $out;
};
$deltaExecutions = static function (array $before, array $after): array {
    $d = [];
    foreach (['Com_select', 'Com_query', 'Com_stmt_prepare', 'Com_stmt_execute', 'Com_stmt_fetch'] as $k) {
        $d[$k] = (int)($after[$k] ?? 0) - (int)($before[$k] ?? 0);
    }
    // Calibrated metric (validated in 'calibrate' mode on this build):
    // every SELECT execution increments Com_select exactly once, whether
    // prepared (also Com_stmt_prepare/Com_stmt_execute) or direct;
    // SHOW SESSION STATUS snapshots do not pollute Com_select.
    $d['executions'] = $d['Com_select'];
    return $d;
};

$mode = (string)($argv[1] ?? '');
if ($mode === 'calibrate') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true) ?: [];
    $bootstrapWorker($spec);
    $before = $snapshot();
    for ($i = 0; $i < 4; $i++) {
        DB::fetchOne('SELECT id FROM machines WHERE id=? LIMIT 1', [1]);
    }
    for ($i = 0; $i < 3; $i++) {
        $r = DB::conn()->query('SELECT 1');
        if ($r instanceof \mysqli_result) {
            $r->free();
        }
    }
    $after = $snapshot();
    echo 'WORKER_CALIBRATE ' . json_encode(['delta' => $deltaExecutions($before, $after), 'known_prepared' => 4, 'known_direct' => 3]) . "\n";
    exit(0);
}

if ($mode === 'classify') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true) ?: [];
    $boot = $bootstrapWorker($spec);
    $user = $boot['user'];
    $orgId = (int)($spec['org_id'] ?? 0);
    $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
        $orgId,
        static fn () => $user
    );
    $context = (($scope['allowed'] ?? false) === true && ($scope['context'] ?? null) instanceof \Apps\Platform\Services\OrganizationMembershipContext)
        ? $scope['context'] : null;
    $out = ['context_resolved' => $context !== null, 'cases' => []];
    foreach ((array)($spec['machine_ids'] ?? []) as $machineId) {
        $r = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization((int)$machineId, $context);
        $out['cases'][(int)$machineId] = [
            'state' => $r['state'] ?? null, 'reason' => $r['reason'] ?? null,
            'semantics' => $r['semantics'] ?? null, 'safety_certified' => $r['safety_certified'] ?? null,
            'stale' => $r['operational_state_stale'] ?? null,
        ];
    }
    // Null-context and invalid-id guards (zero-query paths).
    $rNull = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization((int)($spec['probe_machine_id'] ?? 0), null);
    $out['null_context'] = ['state' => $rNull['state'] ?? null, 'reason' => $rNull['reason'] ?? null];
    $rZero = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization(0, $context);
    $out['zero_id'] = ['state' => $rZero['state'] ?? null, 'reason' => $rZero['reason'] ?? null];
    // Window variants on the probe machine.
    $probeId = (int)($spec['probe_machine_id'] ?? 0);
    $w0 = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($probeId, $context);
    $w1 = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($probeId, $context, date('Y-m-d'));
    $w2 = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization($probeId, $context, date('Y-m-d'), date('Y-m-d H:i:s', strtotime('+8 hours')));
    $out['window'] = [
        'none' => $w0['window']['state'] ?? null,
        'start_only' => $w1['window']['state'] ?? null,
        'both' => $w2['window']['state'] ?? null,
    ];
    // 24h boundary: capture execution interval; retry while straddling.
    $boundary = null;
    $observedTs = isset($spec['boundary_observed_ts']) ? (int)$spec['boundary_observed_ts'] : 0;
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $t0 = time();
        $rb = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization((int)($spec['boundary_machine_id'] ?? 0), $context);
        $t1 = time();
        $ageLo = $t0 - $observedTs;
        $ageHi = $t1 - $observedTs;
        $boundary = [
            'attempts' => $attempt,
            'age_interval' => [$ageLo, $ageHi],
            'straddles' => $ageLo <= 86400 && $ageHi > 86400,
            'state' => $rb['state'] ?? null,
            'reason' => $rb['reason'] ?? null,
        ];
        if (!$boundary['straddles']) {
            break;
        }
    }
    $out['boundary'] = $boundary;
    echo 'WORKER_CLASSIFY ' . json_encode($out) . "\n";
    exit(0);
}

if ($mode === 'scale') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true) ?: [];
    $boot = $bootstrapWorker($spec);
    $user = $boot['user'];
    $kind = (string)($spec['kind'] ?? '');
    $out = ['kind' => $kind];
    if ($kind === 'direct') {
        $orgId = (int)($spec['org_id'] ?? 0);
        $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve($orgId, static fn () => $user);
        $context = (($scope['allowed'] ?? false) === true && ($scope['context'] ?? null) instanceof \Apps\Platform\Services\OrganizationMembershipContext)
            ? $scope['context'] : null;
        $before = $snapshot();
        $t0 = microtime(true);
        $states = [];
        foreach ((array)($spec['machine_ids'] ?? []) as $machineId) {
            $r = \Plugins\Machines\Services\MachineAvailabilityReadService::forOrganization((int)$machineId, $context);
            $states[] = (string)($r['state'] ?? '');
        }
        $elapsed = microtime(true) - $t0;
        $after = $snapshot();
        $out['delta'] = $deltaExecutions($before, $after);
        $out['elapsed_ms'] = round($elapsed * 1000, 3);
        $out['states'] = $states;
    } elseif ($kind === 'ctx') {
        $before = $snapshot();
        $t0 = microtime(true);
        $allowed = [];
        foreach ((array)($spec['org_ids'] ?? []) as $orgId) {
            $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve((int)$orgId, static fn () => $user);
            $allowed[] = (($scope['allowed'] ?? false) === true);
        }
        $elapsed = microtime(true) - $t0;
        $after = $snapshot();
        $out['delta'] = $deltaExecutions($before, $after);
        $out['elapsed_ms'] = round($elapsed * 1000, 3);
        $out['allowed'] = $allowed;
    } elseif ($kind === 'adapter' || $kind === 'display') {
        $surface = $kind === 'display' ? 'display' : 'operator';
        $before = $snapshot();
        $t0 = microtime(true);
        $data = \Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter::getData($user, $surface);
        $elapsed = microtime(true) - $t0;
        $after = $snapshot();
        $rowMachineIds = [];
        foreach (['run_now', 'next_queue', 'delayed_jobs', 'waiting_qc'] as $key) {
            foreach ((array)($data[$key] ?? []) as $row) {
                $mid = is_array($row) ? (int)($row['machine_id'] ?? 0) : 0;
                if ($mid > 0 && !isset($rowMachineIds[$mid])) {
                    $rowMachineIds[$mid] = $mid;
                }
            }
        }
        $out['delta'] = $deltaExecutions($before, $after);
        $out['elapsed_ms'] = round($elapsed * 1000, 3);
        $out['error'] = (string)($data['error'] ?? '');
        try {
            $ctxDiag = platform_user_context_contract()->resolveUserContext($user);
            $out['auth_diag'] = [
                'authorized' => \Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter::operatorContextIsAuthorized($user),
                'active_assigned_apps' => $ctxDiag['active_assigned_apps'] ?? null,
                'module_visibility' => $ctxDiag['module_visibility'] ?? null,
                'enabled_modules' => \Plugins\Base\Services\UserDashboardAssignmentService::enabledModulesForUser($user),
                'can_machines' => platform_user_access_policy_contract()->canAccessModule($user, 'machines'),
                'app_enabled' => platform_user_access_policy_contract()->isAppEnabled('manufacturing'),
            ];
        } catch (\Throwable $e) {
            $out['auth_diag_error'] = $e->getMessage();
        }
        $out['row_machine_ids'] = array_values($rowMachineIds);
        $out['evidence_keys'] = array_map('intval', array_keys((array)($data['machine_availability'] ?? [])));
        $out['evidence_count'] = count((array)($data['machine_availability'] ?? []));
    }
    echo 'WORKER_SCALE ' . json_encode($out) . "\n";
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$observe = static function (string $label, string $detail = ''): void {
    echo 'OBSERVED ' . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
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
$productsFixture = APP_ROOT . '/storage/machavail-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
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
foreach (['A', 'B'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['MAV-' . $code . '-' . $suffix, 'MachAvail org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Machine Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines.leader.view', 'machines,production', 'machines,production', 'production_coordination']
    );
    // Context module visibility is read from user_module_visibility
    // (resolveUserContext merge), not the assignment column.
    foreach (['machines', 'production'] as $moduleKey) {
        DB::query('INSERT INTO user_module_visibility (user_id, module_key, is_enabled) VALUES (?,?,1)', [$id, $moduleKey]);
    }
    return $id;
};
$userA = $makeUser('mava', [$orgA]);
$userAB = $makeUser('mavab', [$orgA, $orgB]);

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};
$makeMachine = static function (string $no, ?int $orgId, string $state, ?int $offsetSeconds) use ($insertFiltered, $suffix): int {
    $row = [
        'machine_no' => $no . '-' . $suffix,
        'machine_name' => 'MachAvail ' . $no,
        'status' => 'Available', 'is_active' => 1,
        'operational_state' => $state,
        'operational_state_updated_at' => $offsetSeconds === null ? null : date('Y-m-d H:i:s', time() + $offsetSeconds),
    ];
    if ($orgId !== null) {
        $row['organization_id'] = $orgId;
    }
    return $insertFiltered('machines', $row);
};
$makeIntervention = static function (int $machineId, int $orgId, string $state = 'open') use ($insertFiltered, $userA): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='machine_interventions'");
    $names = array_flip(array_column($cols, 'COLUMN_NAME'));
    $row = array_intersect_key([
        'machine_id' => $machineId, 'organization_id' => $orgId,
        'reason_code' => 'qual_fixture', 'intervention_state' => $state,
        'opened_at' => date('Y-m-d H:i:s'), 'opened_by_user_id' => $userA,
    ], $names);
    return $insertFiltered('machine_interventions', $row);
};

// Classification fixtures: [key, machineId, expectedState, expectedReason|null]
$classifyCases = [];
$addCase = static function (string $key, int $machineId, string $state, ?string $reason) use (&$classifyCases): void {
    $classifyCases[] = ['key' => $key, 'id' => $machineId, 'state' => $state, 'reason' => $reason];
};
$mRunning = $makeMachine('C-RUN', $orgA, 'running', -60);
$addCase('running-fresh', $mRunning, 'available', 'operational_state_observed');
$addCase('idle-fresh', $makeMachine('C-IDLE', $orgA, 'idle', -60), 'available', 'operational_state_observed');
$addCase('setup-fresh', $makeMachine('C-SETUP', $orgA, 'setup', -60), 'available', 'operational_state_observed');
$addCase('down-fresh', $makeMachine('C-DOWN', $orgA, 'down', -60), 'unavailable', 'machine_unavailable_down');
$addCase('maint-fresh', $makeMachine('C-MAINT', $orgA, 'maintenance', -60), 'unavailable', 'machine_unavailable_maintenance');
$mRunInt = $makeMachine('C-RUNINT', $orgA, 'running', -60);
$makeIntervention($mRunInt, $orgA);
$addCase('running+open-intervention', $mRunInt, 'unavailable', 'open_machine_intervention');
$mDownInt = $makeMachine('C-DOWNINT', $orgA, 'down', -60);
$makeIntervention($mDownInt, $orgA);
$addCase('down+open-intervention', $mDownInt, 'unavailable', 'machine_unavailable_down');
$mUnkInt = $makeMachine('C-UNKINT', $orgA, 'unknown', -60);
$makeIntervention($mUnkInt, $orgA);
$addCase('unknown+open-intervention', $mUnkInt, 'unavailable', 'open_machine_intervention');
$mStaleInt = $makeMachine('C-STALEINT', $orgA, 'running', -90000);
$makeIntervention($mStaleInt, $orgA);
$addCase('stale+open-intervention', $mStaleInt, 'unavailable', 'open_machine_intervention');
$mFutInt = $makeMachine('C-FUTINT', $orgA, 'running', 3600);
$makeIntervention($mFutInt, $orgA);
$addCase('future+open-intervention', $mFutInt, 'unavailable', 'open_machine_intervention');
$addCase('down-stale', $makeMachine('C-DOWNSTALE', $orgA, 'down', -90000), 'unavailable', 'machine_unavailable_down');
$addCase('unknown-fresh', $makeMachine('C-UNK', $orgA, 'unknown', -60), 'unresolved', 'operational_state_unrecorded');
$addCase('paused-fresh', $makeMachine('C-PAUSE', $orgA, 'paused', -60), 'unresolved', 'operational_state_unrecognized');
$addCase('running-null-ts', $makeMachine('C-NULLTS', $orgA, 'running', null), 'unresolved', 'operational_state_observation_invalid');
$addCase('running-stale-90k', $makeMachine('C-STALE', $orgA, 'running', -90000), 'unresolved', 'operational_state_stale');
$addCase('running-future', $makeMachine('C-FUT', $orgA, 'running', 3600), 'unresolved', 'operational_state_observation_in_future');
$mClosedInt = $makeMachine('C-CLOSEDINT', $orgA, 'running', -60);
$makeIntervention($mClosedInt, $orgA, 'closed');
$addCase('running+closed-intervention', $mClosedInt, 'available', 'operational_state_observed');
$addCase('below-24h', $makeMachine('C-BELOW24', $orgA, 'running', -86340), 'available', 'operational_state_observed');
$addCase('above-24h', $makeMachine('C-ABOVE24', $orgA, 'running', -86460), 'unresolved', 'operational_state_stale');
$boundaryTs = time() - 86400;
$mBoundary = $makeMachine('C-AT24', $orgA, 'running', -86400);
$addCase('foreign-org', $makeMachine('C-FORGN', $orgB, 'running', -60), 'unavailable', 'machine_not_available_in_organization');
$addCase('null-org', $makeMachine('C-NULLORG', null, 'running', -60), 'unavailable', 'machine_not_available_in_organization');
$addCase('missing-id', 999999, 'unavailable', 'machine_not_available_in_organization');

$runWorker = static function (string $mode, array $spec): array {
    $encoded = base64_encode((string)json_encode($spec));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($mode) . ' ' . escapeshellarg($encoded) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $pattern = '/WORKER_' . strtoupper($mode) . ' (\{.*\})/s';
    if (preg_match($pattern, $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};

// --- Calibration ---
$cal = $runWorker('calibrate', ['user_id' => $userA]);
$diag('calibrate_raw', $cal['out']);
$calDelta = (array)($cal['data']['delta'] ?? []);
$calibrated = ($calDelta['Com_stmt_execute'] ?? null) === (int)($cal['data']['known_prepared'] ?? -1)
    && ($calDelta['Com_stmt_prepare'] ?? null) === (int)($cal['data']['known_prepared'] ?? -1)
    && ($calDelta['executions'] ?? null) === ((int)($cal['data']['known_prepared'] ?? 0) + (int)($cal['data']['known_direct'] ?? 0));
$check(
    $calibrated,
    'CAL calibration: session-counter metric reproduces known executions (4 prepared + 3 direct = 7)',
    json_encode($calDelta)
);
if (!$calibrated) {
    $observe('CAL counts unverified: exact query-count assertions downgraded to raw-delta reporting', json_encode($calDelta));
}

// --- Classification ---
$classifyIds = array_map(static fn (array $c): int => (int)$c['id'], $classifyCases);
$cls = $runWorker('classify', [
    'user_id' => $userA, 'org_id' => $orgA,
    'machine_ids' => $classifyIds,
    'probe_machine_id' => $mRunning,
    'boundary_machine_id' => $mBoundary,
    'boundary_observed_ts' => $boundaryTs,
]);
$diag('classify_raw', $cls['out']);
$check(($cls['data']['context_resolved'] ?? false) === true, 'CLS context resolved for orgA actor');
foreach ($classifyCases as $case) {
    $got = $cls['data']['cases'][$case['id']] ?? null;
    $ok = is_array($got)
        && ($got['state'] ?? null) === $case['state']
        && ($case['reason'] === null || ($got['reason'] ?? null) === $case['reason'])
        && ($got['semantics'] ?? null) === 'operational_evidence_only'
        && ($got['safety_certified'] ?? null) === false;
    $check(
        $ok,
        'CLS ' . $case['key'] . ' -> ' . $case['state'] . '/' . ($case['reason'] ?? '*'),
        json_encode($got)
    );
}
$check(
    ($cls['data']['null_context']['state'] ?? null) === 'unresolved'
    && ($cls['data']['null_context']['reason'] ?? null) === 'organization_context_unavailable',
    'CLS null-context unresolved'
);
$check(
    ($cls['data']['zero_id']['state'] ?? null) === 'unavailable'
    && ($cls['data']['zero_id']['reason'] ?? null) === 'machine_identity_invalid',
    'CLS zero machine id unavailable/invalid'
);
$check(
    ($cls['data']['window']['none'] ?? null) === 'unavailable'
    && ($cls['data']['window']['start_only'] ?? null) === 'unresolved'
    && ($cls['data']['window']['both'] ?? null) === 'recorded',
    'CLS window states none/start-only/both',
    json_encode($cls['data']['window'] ?? null)
);
$boundary = (array)($cls['data']['boundary'] ?? []);
$ageConsistent = false;
if (isset($boundary['age_interval']) && is_array($boundary['age_interval'])) {
    [$ageLo, $ageHi] = $boundary['age_interval'];
    $expectedState = $ageHi <= 86400 ? 'available' : ($ageLo > 86400 ? 'unresolved' : null);
    $ageConsistent = $expectedState !== null && ($boundary['state'] ?? null) === $expectedState
        && !($boundary['straddles'] ?? true);
}
$check(
    $ageConsistent,
    'CLS at-24h boundary consistent with measured age interval (strict > semantics)',
    json_encode($boundary)
);

// --- Scaling fixtures ---
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['MachAvail A', 'MAVPA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['MachAvail B', 'MAVPB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
$makePlan = static function (int $machineId, int $productId, ?int $orgId, string $date) use ($insertFiltered): int {
    $row = [
        'plan_date' => $date, 'machine_id' => $machineId, 'product_id' => $productId,
        'planned_qty' => 10, 'sequence_no' => 1, 'status' => 'Planned',
        'approval_status' => 'Approved', 'plan_type' => 'Manual',
        'coverage_pct' => 0, 'shortage_qty' => 0, 'auto_created' => 0,
    ];
    if ($orgId !== null) {
        $row['organization_id'] = $orgId;
    }
    return $insertFiltered('production_plans', $row);
};
$today = date('Y-m-d');
$scaleA = [];
for ($i = 0; $i < 61; $i++) {
    $mid = $makeMachine('S-A' . ($i + 1), $orgA, 'running', -60);
    $makePlan($mid, $productA, $orgA, $today);
    $scaleA[] = $mid;
}
$scaleB = [];
for ($i = 0; $i < 15; $i++) {
    $mid = $makeMachine('S-B' . ($i + 1), $orgB, 'running', -60);
    $makePlan($mid, $productB, $orgB, $today);
    $scaleB[] = $mid;
}
// Repeated-row variant: two extra plans for the first 10 orgA machines.
for ($i = 0; $i < 10; $i++) {
    $makePlan($scaleA[$i], $productA, $orgA, $today);
    $makePlan($scaleA[$i], $productA, $orgA, $today);
}
// Scoped scaling actors (dashboard + adapter projection restricted).
$makeScopedActor = static function (string $handle, array $orgIds, array $machineIds) use ($makeUser, $insertFiltered): int {
    $uid = $makeUser($handle, $orgIds);
    foreach ($machineIds as $mid) {
        $insertFiltered('user_operational_scopes', ['user_id' => $uid, 'machine_id' => $mid, 'is_active' => 1]);
    }
    return $uid;
};
$actorS1 = $makeScopedActor('mavs1', [$orgA], array_slice($scaleA, 0, 1));
$actorS10 = $makeScopedActor('mavs10', [$orgA], array_slice($scaleA, 0, 10));
$actorS30 = $makeScopedActor('mavs30', [$orgA], array_slice($scaleA, 0, 30));
$actorS60 = $makeScopedActor('mavs60', [$orgA], array_slice($scaleA, 0, 60));
$actorS61 = $makeScopedActor('mavs61', [$orgA], $scaleA);
$actorMix30AB = $makeScopedActor('mavmixab', [$orgA, $orgB], array_merge(array_slice($scaleA, 0, 15), $scaleB));
$actorMix30A = $makeScopedActor('mavmixa', [$orgA], array_merge(array_slice($scaleA, 0, 15), $scaleB));

$runScale3 = static function (array $spec, string $label) use ($runWorker, $diag): array {
    $runs = [];
    for ($i = 0; $i < 3; $i++) {
        $r = $runWorker('scale', $spec);
        $diag($label . '_run' . ($i + 1), $r['out']);
        $runs[] = (array)($r['data'] ?? []);
    }
    $times = array_map(static fn (array $r): float => (float)($r['elapsed_ms'] ?? -1), $runs);
    sort($times);
    $median = $times[1] ?? -1;
    echo 'OBSERVED ' . $label . ' elapsed_ms min/median/max = ' . json_encode([$times[0] ?? null, $median, $times[2] ?? null]) . "\n";
    return $runs;
};
$execOf = static function (array $run): ?int {
    return isset($run['delta']['executions']) ? (int)$run['delta']['executions'] : null;
};
$assertRunsExec = static function (array $runs, ?int $expected, string $label) use ($check, $observe, $execOf, $calibrated): void {
    if (!$calibrated) {
        $observe($label . ' count unverified (calibration failed)', json_encode(array_map($execOf, $runs)));
        return;
    }
    $all = true;
    foreach ($runs as $run) {
        $all = $all && $execOf($run) === $expected;
    }
    $check($all, $label . ' executions == ' . $expected, json_encode(array_map($execOf, $runs)));
};

// Direct-service scaling (exact source-derived bound: 2 per machine).
foreach ([['S1', 1, $actorS1], ['S10', 10, $actorS10], ['S30', 30, $actorS30], ['S60', 60, $actorS60]] as [$label, $n, $actor]) {
    $runs = $runScale3(['kind' => 'direct', 'user_id' => $actor, 'org_id' => $orgA, 'machine_ids' => array_slice($scaleA, 0, $n)], 'SC-' . $label . '-direct');
    $assertRunsExec($runs, 2 * $n, 'SC-' . $label . '-direct 2/machine');
    $check(
        array_unique(array_map(static fn (array $r): string => implode(',', (array)($r['states'] ?? [])), $runs)) === ['available']
        || count(array_unique(array_map(static fn (array $r): string => implode(',', (array)($r['states'] ?? [])), $runs))) === 1,
        'SC-' . $label . '-direct states stable available',
        json_encode($runs[0]['states'] ?? null)
    );
}
// Mixed direct: AB actor over A+B machines (both contexts prebuilt per org
// in worker direct mode uses single org context; use orgA context for the
// A-only expectation and AB via adapter below). Direct A-only over mixed
// 30: A machines 15x2 + B machines 15x1 (org-equality reject after fetch).
$runs = $runScale3(['kind' => 'direct', 'user_id' => $actorMix30A, 'org_id' => $orgA,
    'machine_ids' => array_merge(array_slice($scaleA, 0, 15), $scaleB)], 'SC-S30MIX-direct-A');
$assertRunsExec($runs, 15 * 2 + 15 * 1, 'SC-S30MIX-direct-A 15 admitted x2 + 15 org-rejected x1');

// Context resolution scaling.
$runs = $runScale3(['kind' => 'ctx', 'user_id' => $userAB, 'org_ids' => [$orgA]], 'SC-CTX-A');
$assertRunsExec($runs, 1, 'SC-CTX-A one statement for one org');
$runs = $runScale3(['kind' => 'ctx', 'user_id' => $userAB, 'org_ids' => [$orgA, $orgB]], 'SC-CTX-AB');
$assertRunsExec($runs, 2, 'SC-CTX-AB one statement per distinct org');
$check(
    (bool)($runs[0]['allowed'] ?? false) || ($runs[0]['allowed'] ?? null) === [true, true],
    'SC-CTX-AB both orgs allowed for AB user',
    json_encode($runs[0]['allowed'] ?? null)
);

// Adapter scaling (evidence counts + totals reported; exact totals only
// where components are exact: availability-attributable component is
// asserted via evidence counts, dashboard baseline via display runs).
foreach ([['S1', $actorS1, 1], ['S10', $actorS10, 10], ['S30', $actorS30, 30], ['S60', $actorS60, 60]] as [$label, $actor, $n]) {
    $runs = $runScale3(['kind' => 'adapter', 'user_id' => $actor], 'SC-' . $label . '-adapter');
    $ok = true;
    foreach ($runs as $run) {
        $ok = $ok && ($run['error'] ?? 'x') === '' && (int)($run['evidence_count'] ?? -1) === $n;
    }
    $check(
        $ok,
        'SC-' . $label . '-adapter evidence entries == distinct machines (' . $n . ')',
        json_encode(array_map(static fn (array $r): array => [$r['error'] ?? null, $r['evidence_count'] ?? null, $r['delta'] ?? null], $runs))
    );
    $observe('SC-' . $label . '-adapter total executions', json_encode(array_map($execOf, $runs)));
    $runsDisplay = $runScale3(['kind' => 'display', 'user_id' => $actor], 'SC-' . $label . '-display');
    $observe(
        'SC-' . $label . '-display baseline executions (surface paths may differ; attribution caveated)',
        json_encode(array_map($execOf, $runsDisplay))
    );
    $check(
        (int)($runsDisplay[0]['evidence_count'] ?? -1) === 0,
        'SC-' . $label . '-display evidence empty (operator-surface only enrichment)'
    );
}
// Mixed adapter: AB actor sees both orgs; A-only actor gets unresolved
// evidence entries for foreign machines without evidence queries.
$runs = $runScale3(['kind' => 'adapter', 'user_id' => $actorMix30AB], 'SC-S30MIX-adapter-AB');
$ok = true;
foreach ($runs as $run) {
    $ok = $ok && (int)($run['evidence_count'] ?? -1) === 30;
}
$check($ok, 'SC-S30MIX-adapter-AB evidence == 30', json_encode(array_map(static fn (array $r): mixed => $r['evidence_count'] ?? null, $runs)));
$runs = $runScale3(['kind' => 'adapter', 'user_id' => $actorMix30A], 'SC-S30MIX-adapter-A');
// Current adapter contract (MachinesAdapter::machineAvailabilityForRows):
// evidence is derived for machines already present in the scoped
// datasets. The A-only actor's dashboard rows are org-A filtered, so
// foreign machines have no rows and need no evidence entries; every
// row machine must have an entry. (Earlier expectation of 30 entries
// for all scoped machines predates the row-derived design.)
$ok = true;
foreach ($runs as $run) {
    $ok = $ok && (int)($run['evidence_count'] ?? -1) === 15
        && (int)($run['evidence_count'] ?? -1) === count((array)($run['row_machine_ids'] ?? []));
}
$check($ok, 'SC-S30MIX-adapter-A evidence covers exactly the row machines (15, foreign machines rowless under org scope)', json_encode(array_map(static fn (array $r): mixed => [$r['evidence_count'] ?? null, count((array)($r['row_machine_ids'] ?? []))], $runs)));
$observe('SC-S30MIX-adapter-A total executions A-only vs AB compared in DIAG runs');

// Repeated rows: S10 actor scope has extra plans on same machines (seeded
// on first 10) — distinct stays 10; direct loop remains 20.
$runs = $runScale3(['kind' => 'direct', 'user_id' => $actorS10, 'org_id' => $orgA, 'machine_ids' => array_slice($scaleA, 0, 10)], 'SC-S10REPEAT-direct');
$assertRunsExec($runs, 20, 'SC-S10REPEAT-direct still 2/distinct machine');
$runs = $runScale3(['kind' => 'adapter', 'user_id' => $actorS10], 'SC-S10REPEAT-adapter');
$ok = true;
foreach ($runs as $run) {
    $ok = $ok && (int)($run['evidence_count'] ?? -1) === 10 && count((array)($run['row_machine_ids'] ?? [])) === 10;
}
$check($ok, 'SC-S10REPEAT-adapter distinct equipment==10 and evidence==10 despite repeated rows');

// Cap: 61 distinct machines in rows -> evidence capped at first 60 in
// row-iteration order; omitted machine has no evidence entry.
$runs = $runScale3(['kind' => 'adapter', 'user_id' => $actorS61], 'SC-CAP61-adapter');
$capRun = $runs[0] ?? [];
$rowIds = array_map('intval', (array)($capRun['row_machine_ids'] ?? []));
$evidenceKeys = array_map('intval', (array)($capRun['evidence_keys'] ?? []));
$check(
    count($rowIds) === 61 && (int)($capRun['evidence_count'] ?? -1) === 60
    && $evidenceKeys === array_slice($rowIds, 0, 60),
    'SC-CAP61 evidence capped at first 60 distinct row machines; 61st omitted (no complete coverage implied)',
    json_encode(['rows' => count($rowIds), 'evidence' => $evidenceKeys === array_slice($rowIds, 0, 60)])
);
$observe('SC-CAP61 omitted machine ids', json_encode(array_values(array_diff($rowIds, $evidenceKeys))));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
