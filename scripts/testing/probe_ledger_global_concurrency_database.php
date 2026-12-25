<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for global Ledger rebuild
 * concurrency: rebuildFromSources(reset=true) ordered product locking
 * serializes synchronized writers (production/QC/dispatch/manual) and
 * concurrent global rebuilds; phantom-new-product residual documented.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: global concurrency authorization unavailable: {$e->getMessage()}\n";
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
            $ok = \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'global-concurrency');
            $conn->commit();
            echo 'WORKER_SYNC_PROD ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-qc') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ok = \Plugins\QCEntries\Services\QcEntryRecordingService::syncLedgerForEntry((int)$argv[3], (int)$argv[4], (float)$argv[5], 'global-concurrency');
            $conn->commit();
            echo 'WORKER_SYNC_QC ' . json_encode($ok) . "\n";
        } elseif ($mode === 'sync-dispatch') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ref = new ReflectionMethod(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, 'syncLedgerForEntry');
            $ref->invoke(null, (int)$argv[3], (int)$argv[4], (float)$argv[5], 'global-concurrency');
            $conn->commit();
            echo "WORKER_SYNC_DISPATCH_OK\n";
        } elseif ($mode === 'manual-post') {
            $conn = DB::conn();
            $conn->begin_transaction();
            $ref = new ReflectionMethod(\Plugins\Ledger\Controllers\LedgerController::class, 'postEntry');
            $ref->invoke(null, (int)$argv[3], 'ADJUST', 2.0, 'conc', 'Ledger', null, 'manual concurrent');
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

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/globconc-products-' . bin2hex(random_bytes(6));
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
    ['globconc-' . $suffix . '@example.test', 'not-used', 'globconc' . $suffix, 'Manager', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
$actAs($userId);

DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['GlobalConc Part', 'GC-' . $suffix]);
$productA = (int)DB::conn()->insert_id;
$insertEntry = static function (int $productId, float $qty): int {
    DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), 'Day', 1, $productId, $qty, 0, $qty, 'Posted']);
    return (int)DB::conn()->insert_id;
};
$pe1 = $insertEntry($productA, 10.0);
$pe2 = $insertEntry($productA, 20.0);
DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'completed','in_house')", [$productA, date('Y-m-d'), 4]);
$deA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES (?,?,?,?)', [$productA, 5, 5, 1]);
$qcA = (int)DB::conn()->insert_id;

$chainState = static function (int $productId): array {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    $ok = true;
    foreach ($rows as $r) {
        $balance += (float)$r['qty_delta'];
        if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
            $ok = false;
        }
    }
    return [$ok, $balance, count($rows)];
};
$idsOf = static fn (array $rows): array => array_map(static fn (array $r): int => (int)$r['id'], $rows);
$sourceCounts = static function (int $productId): array {
    $rows = DB::fetchAll("SELECT source_module, source_id, movement_type, COUNT(*) AS c FROM stock_ledger_entries WHERE product_id=? AND source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode') GROUP BY source_module, source_id, movement_type", [$productId]) ?: [];
    $out = [];
    foreach ($rows as $r) {
        $out[(int)$r['c']] = ($out[(int)$r['c']] ?? 0) + 1;
    }
    return $out;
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
$runGlobal = static function () use ($spawn, $finish, $userId): array {
    return $finish($spawn(['global-rebuild', (string)$userId]));
};
$runSync = static function (string $mode, int $sourceId, int $productId, float $qty) use ($spawn, $finish, $userId): array {
    return $finish($spawn([$mode, (string)$userId, (string)$sourceId, (string)$productId, (string)$qty]));
};
$assertChain = static function (string $label, int $expectedBalance) use ($check, $chainState, $sourceCounts, $productA): void {
    [$ok, $bal, $n] = $chainState($productA);
    $dups = $sourceCounts($productA);
    $check($ok && abs($bal - $expectedBalance) < 0.001 && !isset($dups[2]),
        $label, json_encode([$ok, $bal, $dups]));
};

// Baseline: one global rebuild to establish synced state.
$runGlobal();
[$baseOk, $baseBal] = $chainState($productA);
$check($baseOk && abs($baseBal - 25.0) < 0.001, 'baseline global rebuild chain consistent (25)');

// 1. Writer-before-global completion ordering.
$r = $runSync('sync-prod', $pe1, $productA, 10.0);
$check(str_contains($r['out'], 'WORKER_SYNC_PROD'), 'writer-first: production sync completes', $r['out'] . $r['err']);
$runGlobal();
$assertChain('writer-first then global: chain consistent, no duplicates, balance 25', 25);

// 2. Global-before-writer completion ordering.
$runGlobal();
$r = $runSync('sync-qc', $qcA, $productA, 1.0);
$check(str_contains($r['out'], 'WORKER_SYNC_QC'), 'global-first: QC sync completes after rebuild', $r['out'] . $r['err']);
$assertChain('global-first then QC writer: chain consistent, balance 25', 25);

// 3. Simultaneous global vs production writer (invariant both orderings).
$wG = $spawn(['global-rebuild', (string)$userId]);
$wS = $spawn(['sync-prod', (string)$userId, (string)$pe2, (string)$productA, '20']);
$rG = $finish($wG);
$rS = $finish($wS);
$check($rG['exit'] === 0 && $rS['exit'] === 0, 'simultaneous global+production: both finish without deadlock/error', json_encode([$rG, $rS]));
$assertChain('simultaneous global+production: chain consistent, source unique (25)', 25);

// 4. Simultaneous global vs dispatch writer.
$wG = $spawn(['global-rebuild', (string)$userId]);
$wD = $spawn(['sync-dispatch', (string)$userId, (string)$deA, (string)$productA, '4']);
$rG = $finish($wG);
$rD = $finish($wD);
$check($rG['exit'] === 0 && $rD['exit'] === 0, 'simultaneous global+dispatch: both finish', json_encode([$rG, $rD]));
$assertChain('simultaneous global+dispatch: chain consistent (25)', 25);

// 5. Simultaneous global vs manual postEntry.
$wG = $spawn(['global-rebuild', (string)$userId]);
$wM = $spawn(['manual-post', (string)$userId, (string)$productA]);
$rG = $finish($wG);
$rM = $finish($wM);
$check($rG['exit'] === 0 && $rM['exit'] === 0, 'simultaneous global+manual post: both finish', json_encode([$rG, $rM]));
$assertChain('simultaneous global+manual: chain consistent (27)', 27);

// 6. Dual global rebuilds concurrent.
$w1 = $spawn(['global-rebuild', (string)$userId]);
$w2 = $spawn(['global-rebuild', (string)$userId]);
$r1 = $finish($w1);
$r2 = $finish($w2);
$check($r1['exit'] === 0 && $r2['exit'] === 0, 'dual global rebuilds: both complete without deadlock', json_encode([$r1, $r2]));
$assertChain('dual global: final chain consistent (27)', 27);

// 7. Rollback with waiting writer: scoped fault (only global's pe2 reinsert
// fails) -> global rolls back; waiting manual writer then proceeds alone.
$allSyncedRows = static fn (): array => DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode') ORDER BY id ASC") ?: [];
$preRollbackIds = $idsOf($allSyncedRows());
DB::query("CREATE TRIGGER trg_glob_conc_fail BEFORE INSERT ON stock_ledger_entries FOR EACH ROW IF NEW.source_module = 'ProductionEntries' AND NEW.source_id = {$pe2} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced global pe2 failure'; END IF");
$wG = $spawn(['global-rebuild', (string)$userId]);
usleep(300000);
$waitStarted = microtime(true);
$wS = $spawn(['manual-post', (string)$userId, (string)$productA]);
$rS = $finish($wS);
$waitElapsed = microtime(true) - $waitStarted;
$rG = $finish($wG);
DB::query('DROP TRIGGER IF EXISTS trg_glob_conc_fail');
$check(str_contains($rG['out'], 'WORKER_ERROR') && str_contains($rS['out'], 'WORKER_MANUAL_OK'),
    'scoped fault: global rolls back, waiting writer then commits successfully',
    json_encode([$rG['out'], $rS['out'], $waitElapsed]));
$check($idsOf($allSyncedRows()) === $preRollbackIds,
    'rollback restored original synced row ids before writer proceeded', json_encode([$idsOf($allSyncedRows()), $preRollbackIds]));
$assertChain('rollback with waiting writer: chain consistent (29 = 27 restored + manual 2)', 29);
echo 'DIAG lock_wait_timeout=' . json_encode(DB::fetchOne('SELECT @@innodb_lock_wait_timeout AS t')) . ' writer_wait_seconds=' . $waitElapsed . "\n";

// 8. Phantom new product during global rebuild, healed by bootstrap pass.
$wG = $spawn(['global-rebuild', (string)$userId]);
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['GlobalConc Phantom', 'GP-' . $suffix]);
$productPhantom = (int)DB::conn()->insert_id;
$pePhantom = $insertEntry($productPhantom, 9.0);
$rG = $finish($wG);
\Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
[$phantomOk, $phantomBal, $phantomN] = $chainState($productPhantom);
$check($phantomOk && abs($phantomBal - 9.0) < 0.001 && $phantomN === 1,
    'phantom product: bootstrap pass heals missing synced row, chain consistent (9)', json_encode([$phantomOk, $phantomBal, $phantomN]));

// 9. Phantom source for an already-locked product (new production entry
// created + synced while global rebuild runs): either global snapshot
// includes it and writer replaces idempotently, or writer lands after
// commit — final chain consistent + exactly one synced row for the source.
$pePhantomLocked = $insertEntry($productA, 13.0);
$wG = $spawn(['global-rebuild', (string)$userId]);
$wS = $spawn(['sync-prod', (string)$userId, (string)$pePhantomLocked, (string)$productA, '13']);
$rG = $finish($wG);
$rS = $finish($wS);
$phantomRows = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$pePhantomLocked]) ?: [];
$check($rG['exit'] === 0 && $rS['exit'] === 0 && count($phantomRows) === 1,
    'phantom source on locked product: exactly one synced row after both complete',
    json_encode([$rG['out'], $rS['out'], count($phantomRows),
        DB::fetchAll("SELECT id, qty_delta, balance_after, created_at FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=? ORDER BY id ASC", [$pePhantomLocked])]));
$assertChain('phantom source: final chain consistent (42 = 29 + new source 13)', 42);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
