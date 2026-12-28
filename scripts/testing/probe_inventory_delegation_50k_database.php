<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the remaining M1 scope
 * (OH-MFG-INVENTORY-MUTATION-01, Owner grant
 * OWNER-DEC-20261228T064309Z-03, disposable only):
 *
 *  1. Manual postEntry delegation through LedgerMutationService::post
 *     (sign mapping preserved, synthetic identity allocation under the
 *     product lock, replay-safe supplied identities, fail-closed product).
 *  2. QRCode ledger participation through the mutation service in both
 *     rebuild paths (global + per-product): exactly-once sync, computed
 *     balances (no 0 placeholders), idempotent re-runs.
 *  3. 50k-row requalification: rebuild completes over 50,000 production
 *     source rows with balance convergence and uniqueness enforcement
 *     intact; timings are DIAG-only (no wall-time SLA asserted).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: inventory delegation authorization unavailable: {$e->getMessage()}\n";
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
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . json_encode($value) . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/invdel-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
DB::query("CREATE TABLE IF NOT EXISTS qr_stock_updates (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, movement_type VARCHAR(40) NOT NULL DEFAULT 'ADJUST', qty DECIMAL(14,2) NOT NULL DEFAULT 0, reference_no VARCHAR(120) NULL, notes TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['ID-' . $suffix, 'Inventory Delegation Org']);
$orgId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['ID-M1', 'Delegation Machine', $orgId, 'Available', 1]);
$machineId = (int)DB::conn()->insert_id;
$productIds = [];
for ($p = 0; $p < 10; $p++) {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Delegation Part ' . ($p + 1), 'ID-' . $suffix . '-' . ($p + 1), $orgId]);
    $productIds[] = (int)DB::conn()->insert_id;
}
$ledgerRowsFor = static fn (int $productId, ?string $module = null): array => DB::fetchAll(
    'SELECT * FROM stock_ledger_entries WHERE product_id=?' . ($module !== null ? ' AND source_module=?' : '') . ' ORDER BY id ASC',
    $module !== null ? [$productId, $module] : [$productId]
) ?: [];

// --- Arm 1: manual postEntry delegation (synthetic identity + replay) ---
\Plugins\Ledger\Controllers\LedgerController::postEntry($productIds[0], 'IN', 10.0, 'MAN-1', 'Ledger', null, 'manual one');
\Plugins\Ledger\Controllers\LedgerController::postEntry($productIds[0], 'OUT', -4.0, 'MAN-2', 'Ledger', null, 'manual two');
$manualRows = $ledgerRowsFor($productIds[0], 'Ledger');
$check(count($manualRows) === 2, 'manual: two delegated posts create two rows', (string)count($manualRows));
$check(
    (int)($manualRows[0]['source_id'] ?? 0) > 0
    && (int)($manualRows[1]['source_id'] ?? 0) > (int)($manualRows[0]['source_id'] ?? 0)
    && abs((float)($manualRows[0]['balance_after'] ?? -1) - 10.0) < 0.001
    && abs((float)($manualRows[1]['balance_after'] ?? -1) - 6.0) < 0.001,
    'manual: synthetic identities increase, sign mapping + running balance correct',
    json_encode(array_map(static fn ($r): array => [(int)$r['source_id'], (float)$r['balance_after']], $manualRows))
);
\Plugins\Ledger\Controllers\LedgerController::postEntry($productIds[0], 'IN', 3.0, 'MAN-3', 'Ledger', 777001, 'supplied identity');
\Plugins\Ledger\Controllers\LedgerController::postEntry($productIds[0], 'IN', 3.0, 'MAN-3', 'Ledger', 777001, 'supplied identity replay');
$suppliedRows = array_values(array_filter($ledgerRowsFor($productIds[0], 'Ledger'), static fn ($r): bool => (int)$r['source_id'] === 777001));
$check(count($suppliedRows) === 1, 'manual: supplied identity replay is exactly-once', (string)count($suppliedRows));
$missingThrew = false;
try {
    \Plugins\Ledger\Controllers\LedgerController::postEntry(999999, 'IN', 1.0, 'MAN-X', 'Ledger', null, 'bogus product');
} catch (Throwable) {
    $missingThrew = true;
}
$check($missingThrew, 'manual: unknown product fails closed (no orphan ledger row)');
$check($ledgerRowsFor($productIds[0], 'Ledger') !== [] && count($ledgerRowsFor($productIds[0], 'Ledger')) === 3, 'manual: product ledger has 3 rows after arms (2 synthetic + 1 supplied)');

// --- Arm 2: QRCode participation via mutation boundary (global rebuild) ---
DB::query("INSERT INTO qr_stock_updates (product_id, movement_type, qty, reference_no, notes) VALUES (?, 'IN', 30, 'QR-1', 'qr in')", [$productIds[1]]);
DB::query("INSERT INTO qr_stock_updates (product_id, movement_type, qty, reference_no, notes) VALUES (?, 'OUT', 12, 'QR-2', 'qr out')", [$productIds[1]]);
DB::query("INSERT INTO qr_stock_updates (product_id, movement_type, qty, reference_no, notes) VALUES (?, 'ADJUST', 5, 'QR-3', 'qr adj')", [$productIds[2]]);
$counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$check(($counts['qr'] ?? 0) === 3, 'qr: global rebuild syncs 3 QR rows through mutation boundary', json_encode($counts));
$qrRowsP2 = $ledgerRowsFor($productIds[1], 'QRCode');
$check(count($qrRowsP2) === 2 && abs((float)($qrRowsP2[0]['balance_after'] ?? -1) - 30.0) < 0.001 && abs((float)($qrRowsP2[1]['balance_after'] ?? -1) - 18.0) < 0.001,
    'qr: balances computed in-lock (30 then 18, no zero placeholders)', json_encode(array_map(static fn ($r): array => [(int)$r['source_id'], (float)$r['balance_after']], $qrRowsP2)));
$countsAgain = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$check(($countsAgain['qr'] ?? 0) === 0 && count($ledgerRowsFor($productIds[1], 'QRCode')) === 2, 'qr: reset=false rerun is idempotent (replay, no new rows)', json_encode($countsAgain));
\Plugins\Ledger\LedgerMaintenance::rebuildForProduct($productIds[1]);
$check(count($ledgerRowsFor($productIds[1], 'QRCode')) === 2, 'qr: per-product rebuild preserves QR rows exactly once');

// --- Arm 3: 50k requalification (rebuild convergence + enforcement) ---
$bulkInsert = static function (string $prefix, array $rows): void {
    foreach (array_chunk($rows, 1000) as $chunk) {
        DB::query($prefix . implode(',', $chunk));
    }
};
$today = date('Y-m-d');
foreach ($productIds as $pid) {
    $rows = [];
    for ($i = 0; $i < 5000; $i++) {
        $rows[] = "('{$today}','Day',{$machineId},{$pid},2,0,2,'Posted',{$orgId})";
    }
    $bulkInsert("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id) VALUES ", $rows);
}
$startedAt = microtime(true);
$counts50k = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$rebuildSeconds = round(microtime(true) - $startedAt, 3);
$diag('rebuild_50k_seconds', $rebuildSeconds);
$check(($counts50k['production'] ?? 0) === 50000, '50k: rebuild syncs all 50,000 production rows', json_encode($counts50k));
$converged = true;
foreach ($productIds as $pid) {
    $sumRow = DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS s FROM stock_ledger_entries WHERE product_id=?', [$pid]);
    $lastRow = DB::fetchOne('SELECT balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY id DESC LIMIT 1', [$pid]);
    if (abs((float)($sumRow['s'] ?? -1) - (float)($lastRow['balance_after'] ?? -2)) > 0.001) {
        $converged = false;
        break;
    }
}
$check($converged, '50k: per-product SUM(qty_delta) equals final balance_after (convergence)');
$dupRejected = false;
try {
    $firstPe = (int)(DB::fetchOne('SELECT MIN(id) AS m FROM production_entries WHERE product_id=?', [$productIds[0]])['m'] ?? 0);
    DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'PRODUCTION_IN', 1, 0, 'DUP50K', 'ProductionEntries', ?, 'dup')", [$productIds[0], $firstPe]);
} catch (Throwable $e) {
    $dupRejected = str_contains($e->getMessage(), 'Duplicate');
}
$check($dupRejected, '50k: uniqueness enforcement intact after rebuild');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
