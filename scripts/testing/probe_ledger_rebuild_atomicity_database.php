<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for Ledger per-product
 * rebuild atomicity: LedgerMaintenance::rebuildForProduct must commit
 * delete+reinserts+balance recomputation atomically (rollback restores
 * original synced entries on any failure).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: Ledger atomicity authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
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

require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode === 'worker-rebuild' || $mode === 'worker-post') {
    $actAs((int)($argv[2] ?? 0));
    try {
        if ($mode === 'worker-rebuild') {
            \Plugins\Ledger\LedgerMaintenance::rebuildForProduct((int)$argv[3]);
            echo "WORKER_REBUILD_OK\n";
        } else {
            \Plugins\Ledger\Controllers\LedgerController::postEntry((int)$argv[3], 'ADJUST', 2.0, 'conc', 'Ledger', null, 'concurrent manual');
            echo "WORKER_POST_OK\n";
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
$productsFixture = APP_ROOT . '/storage/ledatomic-products-' . bin2hex(random_bytes(6));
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

echo 'DIAG isolation=' . json_encode(DB::fetchOne('SELECT @@transaction_isolation AS iso')) . "\n";

$suffix = bin2hex(random_bytes(4));
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['ledger-' . $suffix . '@example.test', 'not-used', 'ledger' . $suffix, 'Platform Admin', 'platform_admin', 'admin']
);
$adminId = (int)DB::conn()->insert_id;
$actAs($adminId);

DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Ledger Alpha Part', 'LA-' . $suffix]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Ledger Unrelated Part', 'LU-' . $suffix]);
$productU = (int)DB::conn()->insert_id;

DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), 'Day', 1, $productA, 10, 0, 10, 'Posted']);
$pe1 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), 'Day', 1, $productA, 20, 0, 20, 'Posted']);
$pe2 = (int)DB::conn()->insert_id;
DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'completed','in_house')",
    [$productA, date('Y-m-d'), 4]);
DB::query('INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES (?,?,?,?)', [$productA, 5, 5, 1]);

$syncedRows = static function (int $productId): array {
    return DB::fetchAll(
        "SELECT id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id FROM stock_ledger_entries WHERE product_id=? AND source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode') ORDER BY id ASC",
        [$productId]
    ) ?: [];
};
$seedSynced = static function (int $productId) use ($productA): void {
    // Initial synced state as a prior rebuild would produce (balances sequential).
    $balance = 0.0;
    $seed = [
        ['PRODUCTION_IN', 10.0, 'PE-1', 'ProductionEntries', 1],
        ['PRODUCTION_IN', 20.0, 'PE-2', 'ProductionEntries', 2],
        ['DISPATCH_OUT', -4.0, 'DE-1', 'DispatchEntries', 1],
        ['PRODUCTION_OUT', -1.0, 'QC-1', 'QCEntries', 1],
    ];
    foreach ($seed as [$type, $qty, $ref, $mod, $src]) {
        $balance += $qty;
        DB::query(
            'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
            [$productId, $type, $qty, $balance, $ref, $mod, $src, '']
        );
    }
};
$seedSynced($productA);
$seedSynced($productU);
$manualId = null;
DB::query(
    'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
    [$productA, 'ADJUST', 7.0, 32.0, 'MANUAL-1', 'Ledger', null, 'manual keep']
);
$manualId = (int)DB::conn()->insert_id;

$originalA = $syncedRows($productA);
$originalU = $syncedRows($productU);
$check(count($originalA) === 4, 'fixtures: synced ledger seeded (4 rows)');

// 1. Successful rebuild reproduces expected state; manual entry survives.
\Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productA);
$rebuiltA = $syncedRows($productA);
$manualRow = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE id=?', [$manualId]);
$sumA = array_sum(array_map(static fn (array $r): float => (float)$r['qty_delta'], $rebuiltA));
$check(count($rebuiltA) === 4 && abs($sumA - 25.0) < 0.001 && is_array($manualRow),
    'successful rebuild reproduces synced rows (sum 25) and keeps manual entry', json_encode([$sumA, count($rebuiltA)]));
$check($syncedRows($productU) === $originalU, 'unrelated product ledger unchanged by rebuild');

// 2. Failure on first reinsert (after delete) restores originals.
// NOTE: ids differ after rollback-restore comparison by content not id.
DB::query("CREATE TRIGGER trg_ledger_fail_first BEFORE INSERT ON stock_ledger_entries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced insert failure'");
$threw = false;
try {
    \Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productA);
} catch (Throwable $e) {
    $threw = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_ledger_fail_first');
$afterFail = $syncedRows($productA);
$idsOf = static fn (array $rows): array => array_map(static fn (array $r): int => (int)$r['id'], $rows);
$check($threw && $idsOf($afterFail) === $idsOf($rebuiltA), 'failure after delete rolls back: original synced ids restored', json_encode([$threw, $idsOf($afterFail), $idsOf($rebuiltA)]));

// 3. Failure after at least one reinsert (second PE entry) rolls back all.
DB::query("CREATE TRIGGER trg_ledger_fail_second BEFORE INSERT ON stock_ledger_entries FOR EACH ROW IF NEW.source_id = {$pe2} AND NEW.source_module = 'ProductionEntries' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced second insert failure'; END IF");
$threw = false;
try {
    \Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productA);
} catch (Throwable $e) {
    $threw = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_ledger_fail_second');
$afterFail2 = $syncedRows($productA);
$check($threw && $idsOf($afterFail2) === $idsOf($rebuiltA), 'failure after first reinsert rolls back entire rebuild', json_encode([$threw, $idsOf($afterFail2)]));

// 4. Balance recomputation failure rolls back.
DB::query("CREATE TRIGGER trg_ledger_fail_balance BEFORE UPDATE ON stock_ledger_entries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced balance failure'");
$threw = false;
try {
    \Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productA);
} catch (Throwable $e) {
    $threw = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_ledger_fail_balance');
$check($threw && $idsOf($syncedRows($productA)) === $idsOf($rebuiltA), 'balance recomputation failure rolls back rebuild', json_encode([$threw, $idsOf($syncedRows($productA)), $idsOf($rebuiltA)]));

// 5. Repeated successful rebuild is consistent.
\Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productA);
$repeatA = $syncedRows($productA);
$repeatSum = array_sum(array_map(static fn (array $r): float => (float)$r['qty_delta'], $repeatA));
$balanceChainOk = true;
$running = 7.0; // manual entry was inserted after seeds with balance_after 32 (25+7); rebuild excludes manual from delete+recalc reads all rows incl manual? recalc iterates ALL product rows.
$running = 0.0;
foreach ($repeatA as $r) {
    $running += (float)$r['qty_delta'];
}
$check(count($repeatA) === 4 && abs($repeatSum - 25.0) < 0.001, 'repeated rebuild remains consistent (sum 25)', json_encode([$repeatSum, count($repeatA)]));

// 6. Concurrency pair: rebuild vs manual postEntry — final state must be consistent.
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
$w1 = $spawn(['worker-rebuild', (string)$adminId, (string)$productA]);
$w2 = $spawn(['worker-post', (string)$adminId, (string)$productA]);
$r1 = $finish($w1);
$r2 = $finish($w2);
$allRows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productA]) ?: [];
$chainOk = true;
$balance = 0.0;
foreach ($allRows as $r) {
    $balance += (float)$r['qty_delta'];
    if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
        $chainOk = false;
        break;
    }
}
echo 'DIAG concurrency rebuild=' . json_encode($r1) . ' post=' . json_encode($r2) . ' rows=' . count($allRows) . ' chainOk=' . json_encode($chainOk) . ' balance=' . $balance . "\n";
$check($chainOk, 'concurrent rebuild vs manual post: final balance chain consistent (or recorded otherwise)', json_encode([$r1['out'], $r2['out'], $balance]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
