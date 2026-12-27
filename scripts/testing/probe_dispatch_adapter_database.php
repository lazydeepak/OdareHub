<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for DispatchAdapter
 * organization/part-scope isolation (D2 family (g) dispatch part):
 * ready/blocked/partial/aging/release-candidate datasets must exclude
 * foreign-organization and out-of-scope records for admitted actors,
 * include multi-org actors' full authorized scope, and fail closed for
 * unresolved actors. Quantities use distinct per-org values.
 *
 * Worker mode: service-level DispatchAdapter::getData(actor) dump.
 * A FAIL is a measured defect (evidence preserved, not fixture-tuned).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: dispatch adapter qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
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

if (($argv[1] ?? '') === 'dispatch') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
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
    $data = \Apps\Manufacturing\Services\OperatorLayerAdapters\DispatchAdapter::getData(is_array($user) ? $user : null);
    $pick = static function (array $rows, string $qtyKey): array {
        $out = [];
        foreach ($rows as $row) {
            $out[] = ['id' => (int)($row['id'] ?? $row['qc_entry_id'] ?? $row['daily_order_id'] ?? 0), 'qty' => $row[$qtyKey] ?? null];
        }
        return $out;
    };
    echo 'WORKER_DISPATCH ' . json_encode([
        'kpi' => $data['kpi'] ?? [],
        'error' => $data['error'] ?? '',
        'ready' => $pick((array)($data['ready_now'] ?? []), 'dispatchable_qty'),
        'blocked' => $pick((array)($data['blocked_hold'] ?? []), 'dispatchable_qty'),
        'partial' => $pick((array)($data['partial_queue'] ?? []), 'balance_qty'),
        'aging' => $pick((array)($data['aging_overdue'] ?? []), 'dispatchable_qty'),
        'candidates' => $pick((array)($data['release_candidates'] ?? []), 'releasable_qty'),
    ]) . "\n";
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
$productsFixture = APP_ROOT . '/storage/dispiso-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.workflow', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Workflow/migrations');
$migration->runMigrations('manufacturing.coverage', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Coverage/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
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

$suffix = bin2hex(random_bytes(4));
foreach (['A', 'B'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['DISP-' . $code . '-' . $suffix, 'DispIso org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds, string $dashboardType = 'dispatch_leader', string $accessProfiles = 'dispatch_operations') use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Dispatch Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, $dashboardType, 'app_user', 'manufacturing', 'manufacturing', '', 'dispatch,production', 'dispatch,production', $accessProfiles]
    );
    return $id;
};
$actorA = $makeUser('dispa', [$orgA]);
$actorB = $makeUser('dispb', [$orgB]);
$actorAB = $makeUser('dispab', [$orgA, $orgB]);

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DispIso A', 'DIA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DispIso B', 'DIB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;

$makeOrder = static function (int $productId, float $qty, ?int $orgId) use ($insertFiltered): int {
    $row = [
        'order_date' => date('Y-m-d'), 'required_date' => date('Y-m-d', strtotime('+1 day')),
        'customer_name' => 'DispIso', 'product_id' => $productId, 'qty' => $qty,
        'coverage_pct' => 100, 'shortage_qty' => 0, 'status' => 'Open',
    ];
    if ($orgId !== null) {
        $row['organization_id'] = $orgId;
    }
    return $insertFiltered('daily_orders', $row);
};
$orderA = $makeOrder($productA, 100, $orgA);
$orderB = $makeOrder($productB, 200, $orgB);

$makeEntry = static function (int $productId, ?int $orderId, float $qty, string $status, string $date) use ($insertFiltered): int {
    return $insertFiltered('dispatch_entries', [
        'dispatch_date' => $date, 'daily_order_id' => $orderId, 'product_id' => $productId,
        'dispatchable_qty' => $qty, 'destination' => 'Dest', 'dispatch_status' => $status,
        'completion_status' => 'draft',
    ]);
};
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$readyA = $makeEntry($productA, $orderA, 10, 'Ready', $today);
$readyB = $makeEntry($productB, $orderB, 20, 'Ready', $today);
$blockedA = $makeEntry($productA, $orderA, 30, 'Blocked', $today);
$blockedB = $makeEntry($productB, $orderB, 40, 'Blocked', $today);
$partialA = $makeEntry($productA, $orderA, 30, 'Partial', $today);
$agingA = $makeEntry($productA, $orderA, 5, 'Ready', $yesterday);

$makeQc = static function (int $productId, float $pass) use ($insertFiltered): int {
    return $insertFiltered('qc_entries', [
        'product_id' => $productId, 'qc_type' => 'Final',
        'checked_qty' => $pass, 'pass_qty' => $pass, 'fail_qty' => 0,
        'status' => 'Open', 'approval_status' => 'Draft',
    ]);
};
$candidateA = $makeQc($productA, 15);
$candidateB = $makeQc($productB, 25);

$runDispatch = static function (?int $userId): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' dispatch ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_DISPATCH (\{.*\})/s', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};
$idsOf = static function (array $rows): array {
    $ids = array_map(static fn (array $r): int => (int)($r['id'] ?? 0), $rows);
    sort($ids);
    return $ids;
};

$expect = static function (?int $userId, array $expected, string $label) use ($runDispatch, $check, $diag, $idsOf): void {
    $r = $runDispatch($userId);
    $diag($label . '_raw', $r['out']);
    $d = $r['data'];
    $ok = true;
    foreach ($expected as $dataset => $expectedIds) {
        $sorted = $expectedIds;
        sort($sorted);
        $ok = $ok && $idsOf((array)($d[$dataset] ?? [])) === $sorted;
    }
    $check($ok, $label, json_encode($d));
};

$expect($actorA, [
    'ready' => [$readyA, $agingA],
    'blocked' => [$blockedA],
    'partial' => [$orderA],
    'aging' => [$agingA],
    'candidates' => [$candidateA],
], 'D-A orgA actor datasets scoped to A');

$expect($actorB, [
    'ready' => [$readyB],
    'blocked' => [$blockedB],
    'partial' => [$orderB] === [$orderB] ? [] : [],
    'aging' => [],
    'candidates' => [$candidateB],
], 'D-B orgB actor datasets scoped to B');

$expect($actorAB, [
    'ready' => [$readyA, $readyB, $agingA],
    'blocked' => [$blockedA, $blockedB],
    'partial' => [$orderA],
    'aging' => [$agingA],
    'candidates' => [$candidateA, $candidateB],
], 'D-AB multi-org actor sees both scopes');

// Quantity spot-checks on the A actor view (authoritative service values).
$rA = $runDispatch($actorA);
$partialRow = ($rA['data']['partial'][0] ?? null);
$check(is_array($partialRow) && abs(((float)($partialRow['qty'] ?? -1)) - 70.0) < 0.001,
    'D-Q1 partial outstanding = demand 100 - dispatched 30 = 70', json_encode($partialRow));
$candidateRow = null;
foreach ((array)($rA['data']['candidates'] ?? []) as $row) {
    if ((int)($row['id'] ?? 0) === $candidateA) {
        $candidateRow = $row;
    }
}
$check(is_array($candidateRow) && abs(((float)($candidateRow['qty'] ?? -1)) - 15.0) < 0.001,
    'D-Q2 candidate releasable = recorded pass 15 (not approval)', json_encode($candidateRow));

$rNull = $runDispatch(null);
$diag('d_null_raw', $rNull['out']);
$check(($rNull['data']['ready'] ?? null) === [] && ($rNull['data']['error'] ?? '') !== '',
    'D-NULL unresolved actor fails closed (no datasets)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
