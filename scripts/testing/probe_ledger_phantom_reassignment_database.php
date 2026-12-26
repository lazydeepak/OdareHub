<?php
declare(strict_types=1);

/**
 * Governed disposable regression for the phantom-product concurrent
 * reassignment race in LedgerMaintenance::rebuildFromSources(reset=true):
 * an entry is reassigned from a locked product to a product created
 * AFTER the global lock scan, attempted while the rebuild is in flight.
 * Earlier trigger-barrier attempts (SLEEP and entry-lock triggers) showed
 * the writer delete/insert serializes on the global transaction's locks,
 * so the duplicate ordering is not deterministically reachable through
 * the controller delete-first sequence; this probe asserts the integrity
 * outcome under the concurrent attempt regardless of interleaving.
 *
 * Ordering 1 (writer commits before the global insert of the source):
 * the rebuild must not duplicate the identity in variant A and must not
 * roll back in variant B; final ownership is the phantom product.
 * Ordering 2 (writer commits after the rebuild): sequential reassignment
 * must leave exactly one row under the new product.
 *
 * The reassignment sequence replicates the production controller's
 * delete-by-source + sync-under-new-product steps in-process (documented
 * limitation: HTTP/controller rendering is out of scope here; the
 * controller sequence itself was qualified in ledger-schema-variants).
 * Runner invokes this probe twice (argv[1] = a|b), one disposable
 * instance per variant.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: phantom-reassignment authorization unavailable: {$e->getMessage()}\n";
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

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'a');
$variant = in_array($mode, ['a', 'b'], true) ? $mode : 'a';
if (!in_array($mode, ['a', 'b'], true)) {
    // Worker mode: global rebuild in a child process.
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema();
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
    try {
        $counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
        echo 'WORKER_GLOBAL_OK ' . json_encode($counts) . "\n";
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
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . (is_string($value) ? $value : json_encode($value)) . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/phantom-products-' . bin2hex(random_bytes(6));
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
if ($variant === 'a') {
    $migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
} else {
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
}
\App\Core\AuditLogService::ensureSchema();

echo 'DIAG variant=' . $variant . ' mysql=' . json_encode(DB::fetchOne('SELECT VERSION() AS v, @@transaction_isolation AS iso, @@innodb_lock_wait_timeout AS lwt')) . "\n";

$suffix = bin2hex(random_bytes(4));
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['phantom-' . $suffix . '@example.test', 'not-used', 'phantom' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
$actAs($userId);

// Products P1 (old), P2 (filler so P1 locks early in scan order).
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Phantom Old', 'PH-OLD-' . $suffix]);
$oldProduct = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Phantom Filler', 'PH-FILL-' . $suffix]);
$fillerProduct = (int)DB::conn()->insert_id;
$today = date('Y-m-d');
// Entry E1 under P_old (reassigned during rebuild) - inserted LAST among
// production entries so the global loop reaches it late; E2 under P_old
// for the sequential ordering-2 case.
$fillerRows = [];
for ($i = 0; $i < 2000; $i++) {
    $fillerRows[] = "('{$today}','Day',1,{$fillerProduct},4,0,4,'Posted')";
}
foreach (array_chunk($fillerRows, 1000) as $chunk) {
    DB::query("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES " . implode(',', $chunk));
}
DB::query("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES ('{$today}','Day',1,{$oldProduct},10,0,10,'Posted')");
$entryE2 = (int)DB::conn()->insert_id;
DB::query("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES ('{$today}','Day',1,{$oldProduct},10,0,10,'Posted')");
$entryE1 = (int)DB::conn()->insert_id;

// Baseline global rebuild establishes synced rows (E1/E2 under P_old).
$base = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$check(($base['production'] ?? 0) === 2002, 'baseline rebuild seeds 2002 production rows', json_encode($base));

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
$tripleRows = static function (int $entryId) use ($oldProduct): array {
    return DB::fetchAll("SELECT id, product_id, qty_delta, balance_after FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=? AND movement_type='PRODUCTION_IN' ORDER BY id ASC", [$entryId]) ?: [];
};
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

// ---- Ordering 1: reassignment attempted while the global rebuild is
// in flight (2000 filler rows keep the rebuild window open). The writer
// sequence either serializes after the global insert (delete waits) or
// commits first; the integrity assertions below must hold either way.
$wG = $spawn(['global-rebuild', (string)$userId]);
usleep(800000);
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Phantom New', 'PH-NEW-' . $suffix]);
$phantomProduct = (int)DB::conn()->insert_id;
$conn = DB::conn();
$conn->begin_transaction();
DB::query('UPDATE production_entries SET product_id=? WHERE id=?', [$phantomProduct, $entryE1]);
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryE1]);
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry($entryE1, $phantomProduct, 10.0, 'phantom reassignment');
$conn->commit();
$rG = $finish($wG);
$diag('ordering1_global', trim((string)$rG['out']) . ' | ' . trim((string)$rG['err']));
$rowsAfter1 = $tripleRows($entryE1);
$diag('ordering1_rows', $rowsAfter1);
$check(count($rowsAfter1) === 1, 'ordering1: exactly one ledger row for reassigned identity', json_encode($rowsAfter1));
$check(count($rowsAfter1) === 1 && (int)$rowsAfter1[0]['product_id'] === $phantomProduct,
    'ordering1: final ownership is phantom product', json_encode($rowsAfter1));
$check(str_contains((string)$rG['out'], 'WORKER_GLOBAL_OK'), 'ordering1: global rebuild completes (no duplicate-key rollback)', $rG['out'] . $rG['err']);
$check($chainOk($oldProduct) && $chainOk($phantomProduct) && $chainOk($fillerProduct), 'ordering1: balance chains consistent (old/phantom/filler)');

// ---- Ordering 2: sequential reassignment after a completed rebuild. ----
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Phantom Later', 'PH-LATER-' . $suffix]);
$laterProduct = (int)DB::conn()->insert_id;
$conn->begin_transaction();
DB::query('UPDATE production_entries SET product_id=? WHERE id=?', [$laterProduct, $entryE2]);
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryE2]);
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry($entryE2, $laterProduct, 10.0, 'sequential reassignment');
$conn->commit();
$rowsAfter2 = $tripleRows($entryE2);
$check(count($rowsAfter2) === 1 && (int)$rowsAfter2[0]['product_id'] === $laterProduct,
    'ordering2: sequential reassignment leaves exactly one row under new product', json_encode($rowsAfter2));
$check($chainOk($oldProduct) && $chainOk($laterProduct), 'ordering2: balance chains consistent');

$total = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries'")['c'] ?? -1);
$check($total === 2002, 'final production ledger count is 2002 (one per entry)', (string)$total);

echo sprintf("RESULTS variant=%s passed=%d failed=%d\n", $variant, $passed, $failed);
exit($failed === 0 ? 0 : 1);
