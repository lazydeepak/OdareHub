<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for global Ledger rebuild
 * atomicity: rebuildFromSources(reset=true) must commit or roll back as
 * one transaction (incl. DDL-free balance recalculation); reset=false
 * bootstrap mode remains exists-skip idempotent.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: global rebuild authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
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
$productsFixture = APP_ROOT . '/storage/globrebuild-products-' . bin2hex(random_bytes(6));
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
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Global Alpha Part', 'GA-' . $suffix]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Global Unrelated Part', 'GU-' . $suffix]);
$productU = (int)DB::conn()->insert_id;

DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)', [date('Y-m-d'), 'Day', 1, $productA, 10, 0, 10, 'Posted']);
$pe1 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)', [date('Y-m-d'), 'Day', 1, $productA, 20, 0, 20, 'Posted']);
$pe2 = (int)DB::conn()->insert_id;
DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'completed','in_house')", [$productA, date('Y-m-d'), 4]);
$deA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES (?,?,?,?)', [$productA, 5, 5, 1]);
$qcA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,?,?,?,?)', [date('Y-m-d'), 'Day', 1, $productU, 30, 0, 30, 'Posted']);
$peU = (int)DB::conn()->insert_id;

$syncedRows = static function (?int $productId = null): array {
    $sql = "SELECT id, product_id, qty_delta, balance_after, source_module, source_id FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode')";
    $params = [];
    if ($productId !== null) {
        $sql .= ' AND product_id=?';
        $params[] = $productId;
    }
    $sql .= ' ORDER BY id ASC';
    return DB::fetchAll($sql, $params) ?: [];
};
$seedSyncedFor = static function (int $productId, array $seed): void {
    $balance = 0.0;
    foreach ($seed as [$type, $qty, $ref, $mod, $src]) {
        $balance += $qty;
        DB::query('INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
            [$productId, $type, $qty, $balance, $ref, $mod, $src, '']);
    }
};
$seedSyncedFor($productA, [
    ['PRODUCTION_IN', 10.0, 'PE-' . $pe1, 'ProductionEntries', $pe1],
    ['PRODUCTION_IN', 20.0, 'PE-' . $pe2, 'ProductionEntries', $pe2],
    ['DISPATCH_OUT', -4.0, 'DE-' . $deA, 'DispatchEntries', $deA],
    ['PRODUCTION_OUT', -1.0, 'QC-' . $qcA, 'QCEntries', $qcA],
]);
$seedSyncedFor($productU, [
    ['PRODUCTION_IN', 30.0, 'PE-' . $peU, 'ProductionEntries', $peU],
]);
DB::query('INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
    [$productA, 'ADJUST', 7.0, 32.0, 'MANUAL-1', 'Ledger', null, 'manual keep']);
$manualId = (int)DB::conn()->insert_id;
$idsOf = static fn (array $rows): array => array_map(static fn (array $r): int => (int)$r['id'], $rows);

$originalAll = $syncedRows();
$originalU = $syncedRows($productU);
$check(count($originalAll) === 5, 'fixtures: synced ledger seeded (5 rows across 2 products)');

// 1. Successful reset=true rebuild.
$counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$rebuiltAll = $syncedRows();
$manualRow = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE id=?', [$manualId]);
$check(($counts['deleted'] ?? -1) === 5 && ($counts['production'] ?? -1) === 3 && ($counts['dispatch'] ?? -1) === 1 && ($counts['qc'] ?? -1) === 1,
    'reset=true success counts (deleted=5, production=3, dispatch=1, qc=1)', json_encode($counts));
$check(count($rebuiltAll) === 5 && is_array($manualRow), 'reset=true rebuilds all synced rows, manual entry preserved');
$rebuiltIds = $idsOf($rebuiltAll);

// 2. Failure after global delete (first insert) rolls back everything.
DB::query("CREATE TRIGGER trg_glob_fail_insert BEFORE INSERT ON stock_ledger_entries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced insert failure'");
$threw = false;
try {
    \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
} catch (Throwable $e) {
    $threw = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_glob_fail_insert');
$check($threw && $idsOf($syncedRows()) === $rebuiltIds, 'mid-rebuild failure rolls back global delete+reinserts (ids restored)', json_encode([$threw, $idsOf($syncedRows())]));

// 3. Balance-recalculation failure rolls back everything.
DB::query("CREATE TRIGGER trg_glob_fail_balance BEFORE UPDATE ON stock_ledger_entries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced balance failure'");
$threw = false;
try {
    \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
} catch (Throwable $e) {
    $threw = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_glob_fail_balance');
$check($threw && $idsOf($syncedRows()) === $rebuiltIds, 'balance failure rolls back entire global rebuild', json_encode([$threw, $idsOf($syncedRows())]));

// 4. Retry after failure succeeds consistently.
$countsRetry = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$retryRows = $syncedRows();
$check(count($retryRows) === 5 && ($countsRetry['production'] ?? -1) === 3, 'retry after failure reconstructs consistently', json_encode($countsRetry));

// 5. reset=false: missing source inserted, existing ids preserved.
$beforeBootstrap = $idsOf($syncedRows());
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$pe1]);
$countsBoot = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$afterBootstrap = $syncedRows();
$preserved = array_values(array_intersect($beforeBootstrap, $idsOf($afterBootstrap)));
$check(($countsBoot['production'] ?? -1) === 1 && count($afterBootstrap) === 5 && count($preserved) === 4,
    'reset=false inserts only missing source, preserves existing row ids', json_encode([$countsBoot, count($preserved)]));

// 6. reset=false second run: zero inserts, zero id churn.
$idsBeforeSecond = $idsOf($syncedRows());
$countsBoot2 = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$check(($countsBoot2['production'] ?? -1) === 0 && ($countsBoot2['dispatch'] ?? -1) === 0 && ($countsBoot2['qc'] ?? -1) === 0
    && ($countsBoot2['qr'] ?? -1) === 0 && $idsOf($syncedRows()) === $idsBeforeSecond,
    'reset=false second boot is idempotent (zero inserts, ids unchanged)', json_encode($countsBoot2));

$check($syncedRows($productU) !== [] && DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE id=?', [$manualId]) !== null,
    'unrelated product + manual entries intact throughout');

// 7. Pass 453: Draft dispatch entries are never rebuild-synced as stock-out.
DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, dispatch_status, completion_status, source_type) VALUES (?,?,?,'Draft','draft','in_house')", [$productA, date('Y-m-d'), 7]);
$draftDispatchId = (int)DB::conn()->insert_id;
$countsBoot3 = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$draftSync = DB::fetchOne("SELECT id FROM stock_ledger_entries WHERE source_module='DispatchEntries' AND source_id=?", [$draftDispatchId]);
$check(($countsBoot3['dispatch'] ?? -1) === 0 && $draftSync === null,
    'Draft dispatch entry produces no DISPATCH_OUT row on rebuild (executed-only eligibility)', json_encode($countsBoot3));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
