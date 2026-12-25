<?php
declare(strict_types=1);

/**
 * Governed disposable-database scale qualification for the stock ledger:
 * ~50,000 synced rows across 50 products; measures global rebuild
 * duration, waiting-writer latency under a contended global rebuild,
 * single-product recalculation cost, and post-completion integrity
 * (source uniqueness, balance chains, manual preservation, rollback).
 * Timings are recorded as DIAG measurements only - no SLA is asserted.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: scale authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode !== 'parent') {
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema();
    try {
        if ($mode === 'global-rebuild') {
            $counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
            echo 'WORKER_GLOBAL_OK ' . json_encode($counts) . "\n";
        } elseif ($mode === 'sync-prod') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ok = \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'scale');
            $conn->commit();
            echo 'WORKER_SYNC_PROD ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-qc') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ok = \Plugins\QCEntries\Services\QcEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'scale');
            $conn->commit();
            echo 'WORKER_SYNC_QC ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-dispatch') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ref = new ReflectionMethod(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, 'syncLedgerForEntry');
            $ref->invoke(null, (int)$argv[3], (int)$argv[4], (float)$argv[5], 'scale');
            $conn->commit();
            echo "WORKER_SYNC_DISPATCH_OK\n";
        } elseif ($mode === 'manual-post') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ref = new ReflectionMethod(\Plugins\Ledger\Controllers\LedgerController::class, 'postEntry');
            $ref->invoke(null, (int)$argv[3], 'ADJUST', 2.0, 'scale', 'Ledger', null, 'manual scale');
            $conn->commit();
            echo "WORKER_MANUAL_OK\n";
        }
    } catch (Throwable $e) {
        echo 'WORKER_ERROR ' . $e->getMessage() . "\n";
        exit(4);
    }
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, float $seconds): void {
    echo 'DIAG ' . $label . '=' . number_format($seconds, 3) . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/scale-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
\Plugins\Ledger\LedgerMaintenance::ensureSchema();
\App\Core\AuditLogService::ensureSchema();

echo 'DIAG php=' . PHP_VERSION . ' os=' . PHP_OS . ' mysql=' . json_encode(DB::fetchOne('SELECT VERSION() AS v, @@transaction_isolation AS iso, @@innodb_lock_wait_timeout AS lwt')) . "\n";

$suffix = bin2hex(random_bytes(4));
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['scale-' . $suffix . '@example.test', 'not-used', 'scale' . $suffix, 'Manager', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
$actAs($userId);

// Seeded workload: 50 products x (500 production + 250 dispatch + 250 QC)
// = 50,000 synced source rows. Inserted product-major so source ids are
// deterministic (production 1..25000, dispatch/qc 1..12500).
$productCount = 50;
$perProductProduction = 500;
$perProductDispatch = 250;
$perProductQc = 250;
$seedStarted = microtime(true);
$firstProductId = null;
$productIds = [];
for ($p = 0; $p < $productCount; $p++) {
    DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Scale Part ' . ($p + 1), 'SC-' . $suffix . '-' . ($p + 1)]);
    $productIds[] = (int)DB::conn()->insert_id;
}
$firstProductId = $productIds[0];
$bulkInsert = static function (string $sqlPrefix, array $rowSqlList): void {
    foreach (array_chunk($rowSqlList, 1000) as $chunk) {
        DB::query($sqlPrefix . implode(',', $chunk));
    }
};
$today = date('Y-m-d');
foreach ($productIds as $productId) {
    $rows = [];
    for ($i = 0; $i < $perProductProduction; $i++) {
        $rows[] = "('{$today}','Day',1,{$productId},2,0,2,'Posted')";
    }
    $bulkInsert("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < $perProductDispatch; $i++) {
        $rows[] = "({$productId},'{$today}',1,'completed','in_house')";
    }
    $bulkInsert("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < $perProductQc; $i++) {
        $rows[] = "({$productId},1,0,1)";
    }
    $bulkInsert("INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES ", $rows);
}
// Manual (non-synced) rows that global rebuilds must preserve.
for ($i = 1; $i <= 3; $i++) {
    DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'ADJUST', 5, 0, ?, 'Ledger', ?, 'seed manual')", [$firstProductId, 'SEED-' . $i, 900000 + $i]);
}
$diag('seed_seconds', microtime(true) - $seedStarted);
echo "DIAG workload=products={$productCount} production=" . ($productCount * $perProductProduction) . ' dispatch=' . ($productCount * $perProductDispatch) . ' qc=' . ($productCount * $perProductQc) . " synced_total=50000\n";

$spawn = static function (array $args): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open(array_merge([PHP_BINARY, __FILE__], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed', 'process' => null, 'pipes' => null];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finish = static function (array $worker): array {
    if (!is_resource($worker['process'] ?? null)) {
        return ['exit' => -1, 'out' => '', 'err' => 'no process'];
    }
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    return ['exit' => proc_close($worker['process']), 'out' => $out, 'err' => $err];
};
$runTimed = static function (array $args) use ($spawn, $finish): array {
    $started = microtime(true);
    $worker = $spawn($args);
    $result = $finish($worker);
    $result['seconds'] = microtime(true) - $started;
    return $result;
};
$syncedCount = static fn (): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode')")['c'] ?? -1);
$manualCount = static fn (): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='Ledger'")['c'] ?? -1);
$chainOk = static function (int $productId): bool {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    foreach ($rows as $r) {
        $balance += (float)$r['qty_delta'];
        if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
            return false;
        }
    }
    return true;
};

// Baseline global rebuilds (in-process).
$t0 = microtime(true);
$counts1 = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$diag('global_first_seconds', microtime(true) - $t0);
$check(($counts1['production'] ?? 0) === 25000 && ($counts1['dispatch'] ?? 0) === 12500 && ($counts1['qc'] ?? 0) === 12500,
    'first global rebuild inserts 50000 synced rows', json_encode($counts1));
$check($syncedCount() === 50000 && $manualCount() === 3, 'manual rows preserved by first global rebuild', json_encode([$syncedCount(), $manualCount()]));

// (A second full in-process rebuild is exercised by the contended
// global worker below, whose deleted/insert counts are asserted.)

// Single-product recalculation cost at 1000 rows/product.
$t0 = microtime(true);
\Plugins\Ledger\LedgerMaintenance::recalculateBalancesForProduct($productIds[24]);
$diag('recalc_single_product_seconds', microtime(true) - $t0);

// Uncontended writer baselines (spawn-to-finish wall, incl. PHP startup).
$baselines = [
    'prod' => $runTimed(['sync-prod', (string)$userId, '1', (string)$firstProductId, '2']),
    'qc' => $runTimed(['sync-qc', (string)$userId, '1', (string)$firstProductId, '1']),
    'dispatch' => $runTimed(['sync-dispatch', (string)$userId, '1', (string)$firstProductId, '1']),
    'manual' => $runTimed(['manual-post', (string)$userId, (string)$firstProductId]),
];
foreach ($baselines as $name => $r) {
    $diag('baseline_' . $name . '_seconds', (float)$r['seconds']);
    $check($r['exit'] === 0, 'baseline ' . $name . ' writer completes', $r['out'] . $r['err']);
}

// Contended pairs: global rebuild holds every product lock while a
// writer for product 1 (first source of each kind) waits, then proceeds.
$contended = [
    'prod' => ['sync-prod', (string)$userId, '1', (string)$firstProductId, '2'],
    'qc' => ['sync-qc', (string)$userId, '1', (string)$firstProductId, '1'],
    'dispatch' => ['sync-dispatch', (string)$userId, '1', (string)$firstProductId, '1'],
    'manual' => ['manual-post', (string)$userId, (string)$firstProductId],
];
$successMarker = [
    'prod' => 'WORKER_SYNC_PROD',
    'qc' => 'WORKER_SYNC_QC',
    'dispatch' => 'WORKER_SYNC_DISPATCH_OK',
    'manual' => 'WORKER_MANUAL_OK',
];
$globalStarted = microtime(true);
$wG = $spawn(['global-rebuild', (string)$userId]);
usleep(400000);
$writerWorkers = [];
foreach ($contended as $name => $args) {
    $writerWorkers[$name] = ['started' => microtime(true), 'worker' => $spawn($args)];
}
$rG = $finish($wG);
$diag('contended_global_seconds', microtime(true) - $globalStarted);
$check($rG['exit'] === 0 && str_contains((string)$rG['out'], '"deleted":50000'),
    'contended global rebuild deletes and reinserts 50000 rows', $rG['out'] . $rG['err']);
$contendedSuccess = [];
foreach ($writerWorkers as $name => $entry) {
    $rS = $finish($entry['worker']);
    $diag('contended_' . $name . '_seconds', microtime(true) - $entry['started']);
    $contendedSuccess[$name] = $rS['exit'] === 0 && str_contains((string)$rS['out'], $successMarker[$name]);
    $check($contendedSuccess[$name],
        'contended writer ' . $name . ' succeeds after global rebuild', json_encode([$rS['out'], $rS['err']]));
}

// Rollback at scale: scoped fault on first dispatch reinsert.
$preFaultSynced = $syncedCount();
$preFaultManual = $manualCount();
DB::query("CREATE TRIGGER trg_scale_fail BEFORE INSERT ON stock_ledger_entries FOR EACH ROW IF NEW.source_module = 'ProductionEntries' AND NEW.source_id = 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced scale production failure'; END IF");
$t0 = microtime(true);
$rFault = $runTimed(['global-rebuild', (string)$userId]);
$diag('global_fault_rollback_seconds', (float)$rFault['seconds']);
DB::query('DROP TRIGGER IF EXISTS trg_scale_fail');
$check($rFault['exit'] !== 0 && str_contains((string)$rFault['out'], 'WORKER_ERROR'), 'faulted global rebuild fails', $rFault['out'] . $rFault['err']);
$check($syncedCount() === $preFaultSynced && $manualCount() === $preFaultManual,
    'rollback at scale restores synced/manual counts', json_encode([$syncedCount(), $preFaultSynced, $manualCount(), $preFaultManual]));

// Final integrity across all products.
$check($syncedCount() === 50000, 'final synced row count is 50000', (string)$syncedCount());
$dups = DB::fetchAll("SELECT source_module, source_id, movement_type, COUNT(*) AS c FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode') GROUP BY source_module, source_id, movement_type HAVING c > 1 LIMIT 5") ?: [];
$check($dups === [], 'no duplicate synced sources after scale run', json_encode($dups));
$chainsOk = true;
foreach ($productIds as $productId) {
    if (!$chainOk($productId)) {
        $chainsOk = false;
        echo 'DIAG chain_broken_product=' . $productId . "\n";
        break;
    }
}
$check($chainsOk, 'balance chains consistent for all 50 products');
// Manual expectation counts only manual posts that actually succeeded
// (a timed-out contended manual post inserts nothing). Preservation
// means every successfully inserted manual row survives all rebuilds.
$expectedManual = 3
    + (($baselines['manual']['exit'] ?? 1) === 0 ? 1 : 0)
    + (($contendedSuccess['manual'] ?? false) ? 1 : 0);
$check($manualCount() === $expectedManual, 'manual rows preserved across all rebuilds', json_encode([$manualCount(), $expectedManual]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
