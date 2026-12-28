<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for procurement receipt
 * stock posting (Pass 211, T4/D5 under OWNER-DEC-20261228T095030Z-01).
 * Exercises the real ProcurementOverviewService receipt lifecycle
 * against disposable tables: posting on create-as-posted and on
 * transition into posted, idempotency on re-post, line-less receipts
 * posting nothing, and stock balance convergence through the owning
 * LedgerMutationService.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: procurement receipt stock authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Procurement\Services\ProcurementOverviewService;
use Plugins\Ledger\LedgerMaintenance;

require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOverviewService.php';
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
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Procurement/migrations/20260426_0001_procurement_core.sql')))) as $statement) {
    DB::query($statement);
}
DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,NULL,1)', ['Receipt Part', 'RP-' . $suffix]);
$productId = (int)DB::conn()->insert_id;
DB::query("INSERT INTO procurement_purchase_orders (po_ref, po_status) VALUES (?, 'issued')", ['PO-' . $suffix]);
$poId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poId, $productId, 'open']);
$poLineId = (int)DB::conn()->insert_id;

$ledgerFor = static fn(int $sourceId): array => DB::fetchAll(
    "SELECT * FROM stock_ledger_entries WHERE source_module = 'ProcurementReceipts' AND source_id = ? ORDER BY id ASC",
    [$sourceId]
) ?: [];

// 1) Create directly as posted -> stock posts once.
ProcurementOverviewService::createReceipt([
    'po_id' => $poId, 'po_line_id' => $poLineId, 'received_qty' => 25,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe posted create',
], 'probe-actor');
$receipt1 = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id = ? AND receipt_status = 'posted' ORDER BY id DESC LIMIT 1", [$poId]);
$ledger1 = $ledgerFor((int)$receipt1['id']);
$check(count($ledger1) === 1 && abs((float)($ledger1[0]['qty_delta'] ?? -1) - 25.0) < 0.001 && abs((float)($ledger1[0]['balance_after'] ?? -1) - 25.0) < 0.001, 'create-as-posted receipt posts stock once with balance', json_encode($ledger1));

// 2) Create as received -> no stock; transition to posted -> stock posts.
ProcurementOverviewService::createReceipt([
    'po_id' => $poId, 'po_line_id' => $poLineId, 'received_qty' => 10,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe received create',
], 'probe-actor');
$receipt2 = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id = ? AND receipt_status = 'received' ORDER BY id DESC LIMIT 1", [$poId]);
$check($ledgerFor((int)$receipt2['id']) === [], 'received (unposted) receipt posts no stock');
ProcurementOverviewService::setReceiptStatus((int)$receipt2['id'], 'posted', 'probe-actor', 'probe post');
$ledger2 = $ledgerFor((int)$receipt2['id']);
$check(count($ledger2) === 1 && abs((float)($ledger2[0]['balance_after'] ?? -1) - 35.0) < 0.001, 'transition into posted posts stock and balance converges', json_encode($ledger2));

// 3) Re-posting same status is idempotent (no duplicate ledger row).
ProcurementOverviewService::setReceiptStatus((int)$receipt2['id'], 'posted', 'probe-actor', 'probe repost');
$ledger2Again = $ledgerFor((int)$receipt2['id']);
$check(count($ledger2Again) === 1, 're-posting an already-posted receipt does not duplicate stock');

// 4) Line-less receipt posts procurement-side only.
ProcurementOverviewService::createReceipt([
    'po_id' => $poId, 'received_qty' => 5,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe line-less',
], 'probe-actor');
$receipt4 = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id = ? AND po_line_id IS NULL ORDER BY id DESC LIMIT 1", [$poId]);
$check(is_array($receipt4) && $ledgerFor((int)$receipt4['id']) === [], 'line-less posted receipt creates no stock row (no fabricated product)');

// 5) Cancelling after posting posts a compensating OUT reversal (Pass 216).
ProcurementOverviewService::setReceiptStatus((int)$receipt2['id'], 'cancelled', 'probe-actor', 'probe cancel');
$ledgerAfterCancel = $ledgerFor((int)$receipt2['id']);
$outRows = array_values(array_filter($ledgerAfterCancel, static fn ($r): bool => ($r['movement_type'] ?? '') === 'OUT'));
$check(count($ledgerAfterCancel) === 2 && count($outRows) === 1 && abs((float)($outRows[0]['qty_delta'] ?? 0) + 10.0) < 0.001 && abs((float)($outRows[0]['balance_after'] ?? -1) - 25.0) < 0.001, 'cancel after posting posts compensating OUT reversal restoring balance', json_encode($ledgerAfterCancel));

// 6) Re-cancelling does not double-reverse.
ProcurementOverviewService::setReceiptStatus((int)$receipt2['id'], 'cancelled', 'probe-actor', 'probe re-cancel');
$ledgerAfterRecancel = $ledgerFor((int)$receipt2['id']);
$check(count($ledgerAfterRecancel) === 2, 're-cancel does not double-reverse stock');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
