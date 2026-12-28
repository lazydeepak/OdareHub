<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the LedgerMutationService
 * source-boundary methods added in Pass 235 (deleteForSource +
 * recalculateBalancesForProduct) — the Manufacturing-owned boundary
 * the proposed Core helper correction will delegate to. Verifies
 * balance-chain repair, source-scoped deletion, transaction
 * participation/rollback, and missing-product tolerance.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger source boundary authorization unavailable: {$e->getMessage()}\n";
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

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';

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
$productsFixture = APP_ROOT . '/storage/lsb-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
\Plugins\Ledger\LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Boundary Part', 'LSB-' . $suffix]);
$productId = (int)DB::conn()->insert_id;

$chainOk = static function () use ($productId): bool {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    foreach ($rows as $row) {
        $balance = round($balance + (float)$row['qty_delta'], 2);
        if (abs(((float)$row['balance_after']) - $balance) > 0.001) {
            return false;
        }
    }
    return true;
};

$first = \Plugins\Ledger\Services\LedgerMutationService::post($productId, 'PRODUCTION_IN', 10.0, 'PE-501', 'ProductionEntries', 501, 'seed one');
$second = \Plugins\Ledger\Services\LedgerMutationService::post($productId, 'PRODUCTION_IN', 5.0, 'PE-502', 'ProductionEntries', 502, 'seed two');
$check(($first['posted'] ?? false) === true && ($second['posted'] ?? false) === true, 'boundary probe posts two ledger entries');
$check($chainOk(), 'balance chain consistent after posts');

// Corrupt a balance, then repair through the boundary.
DB::query("UPDATE stock_ledger_entries SET balance_after = 999 WHERE source_module='ProductionEntries' AND source_id=501");
$check(!$chainOk(), 'balance chain detects corruption');
$check(\Plugins\Ledger\Services\LedgerMutationService::recalculateBalancesForProduct($productId) === true, 'recalculateBalancesForProduct repairs chain');
$check($chainOk(), 'balance chain consistent after recalculation');

// Source-scoped deletion repairs the chain.
$deleted = \Plugins\Ledger\Services\LedgerMutationService::deleteForSource($productId, 'ProductionEntries', 501, 'PRODUCTION_IN');
$check($deleted === 1, 'deleteForSource removes exactly the source row', (string)$deleted);
$check($chainOk(), 'balance chain consistent after source deletion');
$remaining = DB::fetchOne("SELECT COUNT(*) AS c, COALESCE(SUM(qty_delta),0) AS bal FROM stock_ledger_entries WHERE product_id=?", [$productId]) ?: [];
$check((int)($remaining['c'] ?? -1) === 1 && abs((float)($remaining['bal'] ?? -1) - 5.0) < 0.001, 'remaining balance is the surviving entry only', json_encode($remaining));

// Foreign source deletes nothing.
$check(\Plugins\Ledger\Services\LedgerMutationService::deleteForSource($productId, 'ProductionEntries', 999, 'PRODUCTION_IN') === 0, 'deleteForSource with unknown source deletes nothing');

// Transaction participation: rollback restores the deleted row.
$conn = DB::conn();
$conn->begin_transaction();
$deletedInTx = \Plugins\Ledger\Services\LedgerMutationService::deleteForSource($productId, 'ProductionEntries', 502, 'PRODUCTION_IN', true);
$rowInTx = DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=502") ?: [];
$conn->rollback();
$rowAfterRollback = DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=502") ?: [];
$check($deletedInTx === 1 && (int)($rowInTx['c'] ?? -1) === 0 && (int)($rowAfterRollback['c'] ?? -1) === 1, 'participating deletion rolls back with caller transaction');

$check(\Plugins\Ledger\Services\LedgerMutationService::recalculateBalancesForProduct(999999) === false, 'recalculate on missing product is false');
$check(\Plugins\Ledger\Services\LedgerMutationService::deleteForSource(999999, 'ProductionEntries', 502, 'PRODUCTION_IN') === 0, 'delete on missing product deletes nothing');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
