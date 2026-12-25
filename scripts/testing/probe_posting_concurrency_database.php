<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for ProductionEntry posting
 * concurrency and rollback (OH-MFG-POSTING-AUTHORITY-01).
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1] = worker):
 * independent PHP process racing the production lifecycle entry point
 * ProductionEntriesController::lifecycleAction(Open -> Posted) against the
 * same disposable database. Rollback arm breaks the ledger schema in the
 * disposable fixture only, then restores it and retries.
 */

ob_start();
$required = ['OH_MFG_REPO', 'OH_MFG_APP_ROOT', 'OH_MFG_DB_SOCKET', 'OH_MFG_DB_DATADIR', 'OH_MFG_DB_RESOURCE_ROOT', 'OH_MFG_DB_PORT', 'OH_MFG_DB_NAME', 'OH_MFG_DB_USER'];
$env = static function (string $key): string {
    $value = getenv($key);
    return $value === false ? '' : trim((string)$value);
};
foreach ($required as $key) {
    if ($env($key) === '') {
        fwrite(STDERR, "Missing explicit test input: {$key}\n");
        exit(2);
    }
}
$repo = $env('OH_MFG_REPO');
$appRoot = $env('OH_MFG_APP_ROOT');
require_once $repo . '/scripts/testing/DisposableDbTestConfigurationGuard.php';
require_once $repo . '/scripts/testing/DisposableDbExecutionAuthorizer.php';
$configuration = DisposableDbTestConfigurationGuard::authorize([
    'repo' => $repo, 'app_root' => $appRoot, 'resource_root' => $env('OH_MFG_DB_RESOURCE_ROOT'),
    'host' => '127.0.0.1', 'port' => $env('OH_MFG_DB_PORT'), 'name' => $env('OH_MFG_DB_NAME'), 'user' => $env('OH_MFG_DB_USER'),
]);
$authorization = DisposableDbExecutionAuthorizer::authorize(
    (int)$env('OH_MFG_DB_PID'), $env('OH_MFG_DB_SOCKET'), $env('OH_MFG_DB_DATADIR'),
    $env('OH_MFG_DB_RESOURCE_ROOT'), (int)$env('OH_MFG_DB_PORT')
);
if (!$authorization['authorized']) {
    fwrite(STDERR, "Disposable database authorization failed\n");
    exit(2);
}
DisposableDbTestConfigurationGuard::assertUnchanged($configuration);

define('APP_ROOT', $appRoot);
require $appRoot . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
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

$isWorker = ($argv[1] ?? '') === 'worker';

if ($isWorker) {
    $entryId = (int)($argv[2] ?? 0);
    $userId = (int)($argv[3] ?? 0);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
    echo "WORKER_START entry={$entryId} user={$userId}\n";
    register_shutdown_function(static function (): void {
        echo 'WORKER_SESSION ' . json_encode($_SESSION) . "\n";
        $last = error_get_last();
        if ($last !== null) {
            echo 'WORKER_LAST_ERROR ' . json_encode($last) . "\n";
        }
    });
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
    \Plugins\ProductionEntries\register_production_entry_entity();
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
    $diagEntry = DB::fetchOne('SELECT * FROM production_entries WHERE id=?', [$entryId]) ?: [];
    $diagUser = \App\Core\Auth::user();
    echo 'WORKER_DIAG user=' . json_encode($diagUser) . "\n";
    echo 'WORKER_DIAG entry_status=' . (string)($diagEntry['status'] ?? '') . ' org=' . (string)($diagEntry['organization_id'] ?? '') . "\n";
    $diag = \Plugins\ProductionEntries\Services\ProductionEntryAuthority::authorizeTransition($diagEntry, 'Posted', is_array($diagUser) ? $diagUser : null, null);
    echo 'WORKER_DIAG authority=' . json_encode($diag) . "\n";
    $diagCtx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext(is_array($diagUser) ? $diagUser : null);
    echo 'WORKER_DIAG ctx_permissions=' . json_encode($diagCtx['permissions'] ?? null) . "\n";
    echo 'WORKER_DIAG acl_can=' . json_encode(\App\Core\AclPolicy::can('manufacturing.production_entry.post', is_array($diagUser) ? $diagUser : null)) . "\n";
    \Plugins\ProductionEntries\Controllers\ProductionEntriesController::lifecycleAction([
        'id' => $entryId,
        'expected_status' => 'Open',
        'target_status' => 'Posted',
    ]);
    // lifecycleAction exits via redirect on both paths; reaching here is unexpected.
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
}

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
$productsFixture = APP_ROOT . '/storage/posting-probe-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$createLedgerTable = static function (): void {
    $sql = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/001_stock_ledger_entries.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        DB::query($statement);
    }
};
$createLedgerTable();
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['P-' . $suffix, 'Posting probe org']);
$orgId = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['poster-' . $suffix . '@example.test', 'not-used', 'poster' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$posterId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$posterId, $orgId, 'active']);
// Explicit posting grant through the assignment row the authority chain reads.
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions) VALUES (?,?,?,?,?,?)",
    [$posterId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'manufacturing.production_entry.post,manufacturing.production_entry.review']
);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['Posting Probe Product', 'PP-' . $suffix, $orgId]);
$productId = (int)DB::conn()->insert_id;

$makeOpenEntry = static function (float $goodQty) use ($productId, $orgId): int {
    DB::query(
        'INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id) VALUES (?,?,?,?,?,?,?,?,?)',
        ['2026-12-25', 'Day', 1, $productId, $goodQty, 0, $goodQty, 'Open', $orgId]
    );
    return (int)DB::conn()->insert_id;
};
$entryRace = $makeOpenEntry(5.0);
$entryRollback = $makeOpenEntry(7.0);

$spawnWorker = static function (int $entryId, int $userId) use ($repo): array {
    $command = [PHP_BINARY, __FILE__, 'worker', (string)$entryId, (string)$userId];
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $envAll['OH_MFG_REPO'] = $repo;
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finishWorker = static function (array $worker): array {
    $p1 = $worker['pipes'][1];
    $p2 = $worker['pipes'][2];
    $out = (string)stream_get_contents($p1);
    $err = (string)stream_get_contents($p2);
    fclose($p1);
    fclose($p2);
    $exit = proc_close($worker['process']);
    return ['exit' => $exit, 'out' => $out, 'err' => $err];
};
$ledgerCount = static fn (int $entryId): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryId])['c'] ?? 0);
$ledgerSum = static fn (int $entryId): float => (float)(DB::fetchOne("SELECT COALESCE(SUM(qty_delta),0) AS s FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryId])['s'] ?? 0.0);
$entryStatus = static fn (int $entryId): string => (string)(DB::fetchOne('SELECT status FROM production_entries WHERE id=?', [$entryId])['status'] ?? '');

// --- Concurrency race: two independent workers post the same entry ---
$w1 = $spawnWorker($entryRace, $posterId);
$w2 = $spawnWorker($entryRace, $posterId);
$r1 = $finishWorker($w1);
$r2 = $finishWorker($w2);
echo 'worker1 exit=' . $r1['exit'] . ' out=' . trim($r1['out']) . ' err=' . trim($r1['err']) . "\n";
echo 'worker2 exit=' . $r2['exit'] . ' out=' . trim($r2['out']) . ' err=' . trim($r2['err']) . "\n";
$check($entryStatus($entryRace) === 'Posted', 'race: entry ends Posted exactly once', $entryStatus($entryRace));
$check($ledgerCount($entryRace) === 1, 'race: exactly one ledger effect', (string)$ledgerCount($entryRace));
$check(abs($ledgerSum($entryRace) - 5.0) < 0.001, 'race: ledger quantity equals good qty once', (string)$ledgerSum($entryRace));

// --- Rollback arm: break ledger boundary in disposable fixture only ---
DB::query('DROP TABLE IF EXISTS stock_ledger_entries');
DB::query('CREATE TABLE stock_ledger_entries (id INT AUTO_INCREMENT PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$w3 = $spawnWorker($entryRollback, $posterId);
$r3 = $finishWorker($w3);
echo 'rollback-worker exit=' . $r3['exit'] . ' out=' . trim($r3['out']) . ' err=' . trim($r3['err']) . "\n";
$check($entryStatus($entryRollback) === 'Open', 'rollback: failed ledger boundary leaves entry Open', $entryStatus($entryRollback));

// Restore authoritative ledger schema and retry through the same entry point.
DB::query('DROP TABLE IF EXISTS stock_ledger_entries');
$createLedgerTable();
$w4 = $spawnWorker($entryRollback, $posterId);
$r4 = $finishWorker($w4);
echo 'retry-worker exit=' . $r4['exit'] . ' out=' . trim($r4['out']) . ' err=' . trim($r4['err']) . "\n";
$check($entryStatus($entryRollback) === 'Posted', 'rollback: valid retry after restore posts entry', $entryStatus($entryRollback));
$check($ledgerCount($entryRollback) === 1 && abs($ledgerSum($entryRollback) - 7.0) < 0.001,
    'rollback: retry produces exactly one ledger effect of good qty', $ledgerCount($entryRollback) . '/' . $ledgerSum($entryRollback));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
