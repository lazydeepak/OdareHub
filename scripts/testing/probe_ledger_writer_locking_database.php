<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for synchronized Ledger
 * writer locking: production/QC/dispatch sync paths serialize on the
 * product row (directly or via LedgerMutationService participation),
 * verified against per-product rebuild contention and each other.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: writer locking authorization unavailable: {$e->getMessage()}\n";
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

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode !== 'parent') {
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema(); // hoisted pre-tx (caller convention)
    try {
        if ($mode === 'sync-prod') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ok = \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'writer-sync');
            $conn->commit();
            echo 'WORKER_SYNC_PROD ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-qc') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ok = \Plugins\QCEntries\Services\QcEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'writer-sync');
            $conn->commit();
            echo 'WORKER_SYNC_QC ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-dispatch') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ref = new ReflectionMethod(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, 'syncLedgerForEntry');
            $ref->invoke(null, (int)$argv[3], (int)$argv[4], (float)$argv[5], 'writer-sync');
            $conn->commit();
            echo "WORKER_SYNC_DISPATCH_OK\n";
        } elseif ($mode === 'sync-prod-rollback') {
            \App\Core\AuditLogService::ensureSchema();
            $conn = DB::conn();
            $beginResult = $conn->begin_transaction();
            echo 'WORKER_DIAG begin=' . json_encode($beginResult) . ' thread=' . (string)$conn->thread_id . ' ac_sql=' . json_encode(DB::fetchOne('SELECT @@autocommit AS ac')) . ' trx=' . json_encode(DB::fetchOne('SELECT trx_id, trx_mysql_thread_id FROM information_schema.innodb_trx WHERE trx_mysql_thread_id = CONNECTION_ID() LIMIT 1')) . "\n";
            echo 'WORKER_DIAG autocommit_pre_sync=' . json_encode(DB::fetchOne('SELECT @@autocommit AS ac')) . "\n";
            \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'writer-sync');
            $diagMid = DB::fetchOne('SELECT @@autocommit AS ac');
            $diagTrxMid = DB::fetchOne('SELECT trx_id FROM information_schema.innodb_trx WHERE trx_mysql_thread_id = CONNECTION_ID() LIMIT 1');
            echo 'WORKER_DIAG autocommit_mid=' . json_encode($diagMid) . ' trx_mid=' . json_encode($diagTrxMid) . "\n";
            $conn->rollback();
            $diagAfter = DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [(int)$argv[3]]);
            echo 'WORKER_SYNC_ROLLBACK_DONE count_after=' . (string)($diagAfter['c'] ?? -1) . "\n";
        } elseif ($mode === 'rebuild-hold') {
            $productId = (int)$argv[3];
            $readyMarker = (string)$argv[4];
            $releaseMarker = (string)$argv[5];
            \Plugins\Ledger\LedgerMaintenance::ensureSchema(); // hoisted pre-tx (caller convention)
            $conn = DB::conn();
            $conn->begin_transaction();
            DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
            DB::query('DELETE FROM stock_ledger_entries WHERE product_id=? AND source_module IN (\'ProductionEntries\',\'DispatchEntries\',\'QCEntries\',\'QRCode\')', [$productId]);
            file_put_contents($readyMarker, 'ready');
            $deadline = time() + 30;
            while (!file_exists($releaseMarker) && time() < $deadline) {
                usleep(100000);
            }
            DB::query('INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                [$productId, 'PRODUCTION_IN', 10.0, 0, 'PE-HOLD', 'ProductionEntries', 424242, 'held-rebuild']);
            \Plugins\Ledger\LedgerMaintenance::recalculateBalancesForProduct($productId);
            $conn->commit();
            echo "WORKER_REBUILD_HOLD_OK\n";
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

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/wlock-products-' . bin2hex(random_bytes(6));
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

echo 'DIAG isolation=' . json_encode(DB::fetchOne('SELECT @@transaction_isolation AS iso')) . "\n";

$suffix = bin2hex(random_bytes(4));
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['wlock-' . $suffix . '@example.test', 'not-used', 'wlock' . $suffix, 'Manager', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
$actAs($userId);

DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['WriterLock Part', 'WL-' . $suffix]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['WriterLock Other', 'WO-' . $suffix]);
$productOther = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
    [$productA, 'PRODUCTION_IN', 10.0, 10.0, 'PE-SEED', 'ProductionEntries', 1, 'seed']);

$chain = static function (int $productId): array {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    $ok = true;
    foreach ($rows as $r) {
        $balance += (float)$r['qty_delta'];
        if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
            $ok = false;
            break;
        }
    }
    return [$ok, $balance, count($rows)];
};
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
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finish = static function (array $worker): array {
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    return ['exit' => proc_close($worker['process']), 'out' => $out, 'err' => $err];
};

// 1. Production sync vs lock-held rebuild.
$ready = APP_ROOT . '/storage/wlock-ready-' . $suffix . '.txt';
$release = APP_ROOT . '/storage/wlock-release-' . $suffix . '.txt';
$wRebuild = $spawn(['rebuild-hold', (string)$userId, (string)$productA, $ready, $release]);
$deadline = time() + 30;
while (!file_exists($ready) && time() < $deadline) {
    usleep(100000);
}
$started = microtime(true);
$wSync = $spawn(['sync-prod', (string)$userId, '101', (string)$productA, '5']);
usleep(500000);
file_put_contents($release, 'go');
$rSync = $finish($wSync);
$rRebuild = $finish($wRebuild);
$elapsed = microtime(true) - $started;
[$chainOk, $finalBalance] = $chain($productA);
$check(str_contains($rSync['out'], 'WORKER_SYNC_PROD') && $rRebuild['exit'] === 0 && $chainOk && abs($finalBalance - 15.0) < 0.001,
    'lock-held rebuild vs production sync: serialized, chain consistent (balance 15 = held-rebuild 10 + sync 5)', json_encode([$rSync['out'], $rRebuild['out'], $finalBalance, $elapsed]));

// 2. QC sync vs lock-held rebuild (same contention pattern as production).
$readyQc = APP_ROOT . '/storage/wlock-qc-ready-' . $suffix . '.txt';
$releaseQc = APP_ROOT . '/storage/wlock-qc-release-' . $suffix . '.txt';
$wRebuildQc = $spawn(['rebuild-hold', (string)$userId, (string)$productA, $readyQc, $releaseQc]);
$deadline = time() + 30;
while (!file_exists($readyQc) && time() < $deadline) {
    usleep(100000);
}
$wQc = $spawn(['sync-qc', (string)$userId, '201', (string)$productA, '3']);
usleep(500000);
file_put_contents($releaseQc, 'go');
$rQc = $finish($wQc);
$rRebuildQc = $finish($wRebuildQc);
[$chainOk2, $bal2] = $chain($productA);
$check(str_contains($rQc['out'], 'WORKER_SYNC_QC') && $chainOk2 && abs($bal2 - 7.0) < 0.001,
    'lock-held rebuild vs QC sync: serialized, chain consistent (balance 7 = held-rebuild 10 - QC 3)',
    json_encode([$rQc['out'], $rRebuildQc['out'], $bal2, DB::fetchAll('SELECT id, qty_delta, balance_after, source_module, source_id, created_at FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productA])]));

// 3. Dispatch sync vs lock-held rebuild.
$readyD = APP_ROOT . '/storage/wlock-d-ready-' . $suffix . '.txt';
$releaseD = APP_ROOT . '/storage/wlock-d-release-' . $suffix . '.txt';
$wRebuildD = $spawn(['rebuild-hold', (string)$userId, (string)$productA, $readyD, $releaseD]);
$deadline = time() + 30;
while (!file_exists($readyD) && time() < $deadline) {
    usleep(100000);
}
$wD = $spawn(['sync-dispatch', (string)$userId, '301', (string)$productA, '4']);
usleep(500000);
file_put_contents($releaseD, 'go');
$rD = $finish($wD);
$rRebuildD = $finish($wRebuildD);
[$chainOk3, $bal3] = $chain($productA);
$check($rD['exit'] === 0 && $chainOk3 && abs($bal3 - 6.0) < 0.001,
    'lock-held rebuild vs dispatch sync: serialized, chain consistent (balance 6 = held-rebuild 10 - dispatch 4)', json_encode([$rD['out'], $bal3]));

// 4. Duplicate source prevention (production sync twice, same entry).
$actAs($userId);
$conn = DB::conn();
$conn->begin_transaction();
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry(101, $productA, 5.0, 'again');
$conn->commit();
$dupRows = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=101") ?: [];
[$chainOk4, $bal4] = $chain($productA);
$check(count($dupRows) === 1 && $chainOk4, 'duplicate production sync replaces idempotently (single row, chain intact)', json_encode([count($dupRows), $bal4]));

// 5. Rollback: sync inside tx then rollback leaves no ledger row.
$w = $finish($spawn(['sync-prod-rollback', (string)$userId, '102', (string)$productA, '9']));
$rolledRows = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=102") ?: [];
$check($rolledRows === [], 'caller rollback after sync leaves no ledger row (audit DDL safe: no implicit commit split)', json_encode([$w['out'], count($rolledRows)]));

// 6. Different-product syncs proceed concurrently without deadlock.
$wA = $spawn(['sync-prod', (string)$userId, '103', (string)$productA, '1']);
$wB = $spawn(['sync-prod', (string)$userId, '104', (string)$productOther, '2']);
$rA = $finish($wA);
$rB = $finish($wB);
$check($rA['exit'] === 0 && $rB['exit'] === 0 && str_contains($rA['out'], 'WORKER_SYNC_PROD') && str_contains($rB['out'], 'WORKER_SYNC_PROD'),
    'independent products sync concurrently without deadlock', json_encode([$rA['out'], $rB['out']]));

// Standalone post() (default: owns its transaction, autocommit caller).
$standalone = \Plugins\Ledger\Services\LedgerMutationService::post(
    $productA, 'ADJUST', 1.0, 'STANDALONE-1', 'Ledger', 777001, 'standalone', null, false
);
$standaloneRows = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='Ledger' AND source_id=777001") ?: [];
$check(($standalone['posted'] ?? false) === true && count($standaloneRows) === 1,
    'standalone post() commits independently (default ownership)');
$standaloneReplay = \Plugins\Ledger\Services\LedgerMutationService::post(
    $productA, 'ADJUST', 1.0, 'STANDALONE-1', 'Ledger', 777001, 'standalone', null, false
);
$standaloneRows2 = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='Ledger' AND source_id=777001") ?: [];
$check(($standaloneReplay['replayed'] ?? false) === true && count($standaloneRows2) === 1,
    'standalone post() replay is source-idempotent (no duplicate row)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
