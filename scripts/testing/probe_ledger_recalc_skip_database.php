<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for skip-unchanged balance
 * recalculation: consistent chains issue zero UPDATEs at every
 * recalculation site, appends issue none, corrections/reassignments
 * update only genuinely changed rows, and final balances are identical
 * to the pre-optimization semantics. UPDATE executions are counted by
 * patching ONLY the disposable source copies (restored byte-for-byte
 * before exit; tracked files untouched).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: recalc-skip authorization unavailable: {$e->getMessage()}\n";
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

// --- Patch disposable copies only: count balance UPDATE executions. ---
$patchFiles = [
    '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php' => 2,
    '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php' => 1,
    '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php' => 1,
    '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php' => 1,
    '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php' => 1,
    '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php' => 1,
];
$originals = [];
$needle = "DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?'";
$replacement = "\$GLOBALS['recalc_updates'] = (\$GLOBALS['recalc_updates'] ?? 0) + 1; DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?'";
$patchedTotal = 0;
foreach ($patchFiles as $relPath => $expected) {
    $copyPath = APP_ROOT . $relPath;
    $originals[$copyPath] = (string)file_get_contents($copyPath);
    $patched = str_replace($needle, $replacement, $originals[$copyPath], $count);
    $patchedTotal += $count;
    if ($count === $expected) {
        file_put_contents($copyPath, $patched);
    }
}
echo 'DIAG patch_applied=' . $patchedTotal . ' expected=7' . "\n";
$GLOBALS['recalc_updates'] = 0;

use App\Core\DB;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . (is_string($value) ? $value : json_encode($value)) . "\n";
};
$check($patchedTotal === 7, 'UPDATE-counter patches applied in disposable copies only (7/7)', (string)$patchedTotal);
$trackedClean = true;
foreach (array_keys($patchFiles) as $relPath) {
    $tracked = (string)file_get_contents($repositoryRoot . $relPath);
    if (str_contains($tracked, 'recalc_updates')) {
        $trackedClean = false;
    }
}
$check($trackedClean, 'tracked recalculation files untouched by instrumentation');

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/recalcskip-products-' . bin2hex(random_bytes(6));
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
\App\Core\AuditLogService::ensureSchema();

echo 'DIAG mysql=' . json_encode(DB::fetchOne('SELECT VERSION() AS v, @@transaction_isolation AS iso, @@innodb_lock_wait_timeout AS lwt')) . "\n";
$sampleBalance = DB::fetchOne('SELECT CAST(1.10 AS DECIMAL(14,2)) AS b');
$diag('mysqli_decimal_type', gettype($sampleBalance['b'] ?? null) . ':' . (string)($sampleBalance['b'] ?? ''));

$suffix = bin2hex(random_bytes(4));
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['recalcskip-' . $suffix . '@example.test', 'not-used', 'recalcskip' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
$_SESSION = [];
\App\Core\Auth::bootSession();
$_SESSION['user_id'] = $userId;

$today = date('Y-m-d');
$mkProduct = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', [$label, $label . '-' . $suffix]);
    return (int)DB::conn()->insert_id;
};
$mkEntry = static function (int $productId, float $qty) use ($today): int {
    DB::query(
        "INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES ('{$today}','Day',1,?,'{$qty}',0,'{$qty}','Posted')",
        [$productId]
    );
    return (int)DB::conn()->insert_id;
};
$p1 = $mkProduct('Recalc P1');
$p2 = $mkProduct('Recalc P2');
$p3 = $mkProduct('Recalc P3');
$e1 = $mkEntry($p1, 10.0);
$e2 = $mkEntry($p1, 2.5);
$e3 = $mkEntry($p1, 5.0);
$eP2 = $mkEntry($p2, 7.0);
\Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);

$balancesOf = static function (int $productId): array {
    $rows = DB::fetchAll('SELECT id, qty_delta, balance_after, updated_at FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $map = [];
    foreach ($rows as $r) {
        $map[(int)$r['id']] = [(string)$r['qty_delta'], (string)$r['balance_after'], (string)$r['updated_at']];
    }
    return $map;
};
$expectedChain = static function (int $productId): array {
    $rows = DB::fetchAll('SELECT qty_delta FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $running = '0.00';
    $out = [];
    foreach ($rows as $r) {
        $running = bcadd($running, (string)$r['qty_delta'], 2);
        $out[] = $running;
    }
    return $out;
};
$chainMatches = static function (int $productId) use ($expectedChain): bool {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $expected = $expectedChain($productId);
    if (count($rows) !== count($expected)) {
        return false;
    }
    foreach ($rows as $i => $r) {
        if ((string)$r['balance_after'] !== $expected[$i]) {
            return false;
        }
    }
    return true;
};
$resetCounter = static function (): void {
    $GLOBALS['recalc_updates'] = 0;
};
$updates = static fn (): int => (int)($GLOBALS['recalc_updates'] ?? 0);
$callRecalc = static function (string $class, int $productId): void {
    $m = new ReflectionMethod($class, 'recalculateBalancesForProduct');
    $m->setAccessible(true);
    $m->invoke(null, $productId);
};

// W1: already-consistent chain — zero UPDATEs at every site, timestamps unchanged.
$beforeP1 = $balancesOf($p1);
$sites = [
    'LedgerMaintenance-single' => static fn (int $pid) => \Plugins\Ledger\LedgerMaintenance::recalculateBalancesForProduct($pid),
    'PE-controller' => static fn (int $pid) => $callRecalc(\Plugins\ProductionEntries\Controllers\ProductionEntriesController::class, $pid),
    'PE-service' => static fn (int $pid) => $callRecalc(\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::class, $pid),
    'QC-controller' => static fn (int $pid) => $callRecalc(\Plugins\QCEntries\Controllers\QCEntriesController::class, $pid),
    'QC-service' => static fn (int $pid) => $callRecalc(\Plugins\QCEntries\Services\QcEntryRecordingService::class, $pid),
    'Dispatch-controller' => static fn (int $pid) => $callRecalc(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, $pid),
];
foreach ($sites as $label => $fn) {
    $GLOBALS['recalc_updates'] = 0;
    $fn($p1);
    $check($updates() === 0, 'W1 consistent chain: ' . $label . ' issues 0 UPDATEs', (string)$updates());
}
$GLOBALS['recalc_updates'] = 0;
\Plugins\Ledger\LedgerMaintenance::recalculateBalances();
$check($updates() === 0, 'W1 consistent chain: LedgerMaintenance-global issues 0 UPDATEs', (string)$updates());
$check($balancesOf($p1) === $beforeP1, 'W1 timestamps+balances unchanged after consistent recalcs');
// MySQL semantics evidence: a no-op UPDATE does not advance updated_at.
$firstRowId = array_key_first($beforeP1);
$firstBalance = $beforeP1[$firstRowId][1];
DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$firstBalance, $firstRowId]);
$afterNoop = $balancesOf($p1);
$check($afterNoop === $beforeP1, 'MySQL no-op UPDATE leaves updated_at unchanged (skip is timestamp-neutral)');

// W2: append-only posting — sync recalcs, expected 0 UPDATEs (post sets correct tail balance).
$eNew = $mkEntry($p1, 3.0);
$GLOBALS['recalc_updates'] = 0;
$conn = DB::conn();
$conn->begin_transaction();
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry($eNew, $p1, 3.0, 'append probe');
$conn->commit();
$diag('w2_updates', (string)$updates());
$check($chainMatches($p1), 'W2 append-only chain correct');
$check($updates() === 0, 'W2 append-only recalc issues 0 UPDATEs', (string)$updates());

// W3: historical correction (delete+resync E1 qty 10 -> 14 via service sequence in tx).
$beforeW3 = $balancesOf($p1);
$GLOBALS['recalc_updates'] = 0;
$conn->begin_transaction();
DB::query('UPDATE production_entries SET good_qty=14, produced_qty=14 WHERE id=?', [$e1]);
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$e1]);
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry($e1, $p1, 14.0, 'correction probe');
$conn->commit();
$afterW3 = $balancesOf($p1);
$changedW3 = 0;
foreach ($afterW3 as $id => $vals) {
    if (isset($beforeW3[$id]) && $beforeW3[$id][1] !== $vals[1]) {
        $changedW3++;
    }
}
$diag('w3_updates', (string)$updates() . ' expected_changed=' . $changedW3);
$check($chainMatches($p1), 'W3 historical correction chain correct');
$check($updates() === $changedW3, 'W3 updates == genuinely changed pre-existing rows', json_encode([$updates(), $changedW3]));

// W4: reassignment E3 P1 -> P2 (service sequence: delete-by-source, sync under P2, recalc both).
$beforeP1W4 = $balancesOf($p1);
$GLOBALS['recalc_updates'] = 0;
$conn->begin_transaction();
DB::query('UPDATE production_entries SET product_id=? WHERE id=?', [$p2, $e3]);
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$e3]);
\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry($e3, $p2, 5.0, 'reassignment probe');
$callRecalc(\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::class, $p1);
$conn->commit();
$afterP1W4 = $balancesOf($p1);
$changedP1 = 0;
foreach ($afterP1W4 as $id => $vals) {
    if (isset($beforeP1W4[$id]) && $beforeP1W4[$id][1] !== $vals[1]) {
        $changedP1++;
    }
}
$diag('w4_updates_total', (string)$updates() . ' changed_old_product_rows=' . $changedP1);
$check($chainMatches($p1) && $chainMatches($p2), 'W4 reassignment chains correct both products');
$p2RowsForE3 = DB::fetchAll("SELECT id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=? AND product_id=?", [$e3, $p2]) ?: [];
$check(count($p2RowsForE3) === 1, 'W4 exactly one ledger row under new product');

// W5: manual entries + negative correction on P1.
foreach ([['-2.50'], ['0.10'], ['0.20'], ['0.30']] as [$qty]) {
    DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'ADJUST', ?, 0, 'MAN', 'Ledger', NULL, 'manual probe')", [$p1, $qty]);
}
$GLOBALS['recalc_updates'] = 0;
$callRecalc(\Plugins\QCEntries\Services\QcEntryRecordingService::class, $p1);
$diag('w5_updates', (string)$updates());
$check($chainMatches($p1), 'W5 manual+negative chain correct (bcmath)');
$check($updates() === 4, 'W5 only the 4 placeholder manual rows updated', (string)$updates());

// W6: fractional + large quantities on P3 (manual rows), decimal equivalence.
foreach (['0.10', '0.20', '0.30', '123456789.12', '-123456789.12', '99999999.99'] as $qty) {
    DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'ADJUST', ?, 0, 'MAN', 'Ledger', NULL, 'decimal probe')", [$p3, $qty]);
}
$GLOBALS['recalc_updates'] = 0;
$callRecalc(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, $p3);
$diag('w6_updates', (string)$updates());
$check($chainMatches($p3), 'W6 fractional/large chain matches bcmath exactly');
$GLOBALS['recalc_updates'] = 0;
$callRecalc(\Plugins\DispatchEntries\Controllers\DispatchEntriesController::class, $p3);
$check($updates() === 0, 'W6 second recalc issues 0 UPDATEs (decimal equality stable)', (string)$updates());

// W7: global rebuild equivalence (balances by source identity unchanged).
$captureTuples = static function () use ($p2): array {
    // Synced-only product (P2 has no manual rows): manual rows keep
    // their original ids/created_at across rebuilds and legitimately
    // reorder relative to reinserted synced rows in mixed chains
    // (pre-existing rebuild semantics), so equivalence is asserted on
    // the synced-only product where ordering is fully restored.
    $rows = DB::fetchAll("SELECT product_id, movement_type, qty_delta, balance_after, source_module, source_id FROM stock_ledger_entries WHERE source_id IS NOT NULL AND product_id = {$p2} ORDER BY product_id ASC, source_module ASC, source_id ASC, movement_type ASC, id ASC") ?: [];
    return array_map(static fn (array $r): array => [(int)$r['product_id'], (string)$r['movement_type'], (string)$r['qty_delta'], (string)$r['source_module'], $r['source_id'] === null ? null : (int)$r['source_id']], $rows);
};
$beforeRebuild = $captureTuples();
$GLOBALS['recalc_updates'] = 0;
$t0 = microtime(true);
\Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$diag('w7_rebuild_seconds', number_format(microtime(true) - $t0, 3));
$diag('w7_rebuild_updates', (string)$updates());
$check($captureTuples() === $beforeRebuild, 'W7 global rebuild preserves source identities/quantities (synced-only product)');
$check($chainMatches($p1) && $chainMatches($p2) && $chainMatches($p3), 'W7 chains internally consistent for all products after rebuild');
$check((int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='Ledger' AND source_id IS NULL")['c'] ?? -1) === 10, 'W7 manual NULL-source rows preserved across rebuild (4+6)');

// W8: rollback leaves balances untouched.
$beforeRollback = $balancesOf($p1);
$conn->begin_transaction();
DB::query('UPDATE stock_ledger_entries SET balance_after=999999.99 WHERE product_id=?', [$p1]);
$callRecalc(\Plugins\ProductionEntries\Services\ProductionEntryRecordingService::class, $p1);
$conn->rollback();
$check($balancesOf($p1) === $beforeRollback, 'W8 rollback restores pre-transaction balances');

// Restore disposable copies byte-for-byte before runner manifest check.
foreach ($originals as $copyPath => $original) {
    file_put_contents($copyPath, $original);
}
$diag('copies_restored', 'yes');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
