<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for procurement receipt
 * stock posting (Pass 211, T4/D5 under OWNER-DEC-20261228T095030Z-01).
 * Exercises the real ProcurementOverviewService receipt lifecycle
 * against disposable tables: posting on create-as-posted and on
 * transition into posted, idempotency on re-post, line-less receipts
 * posting nothing, and stock balance convergence through the owning
 * LedgerMutationService. Pass 460 adds optional receipt location
 * capture/posting/reversal (original-movement resolution).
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

// 7) Pass 460: optional receipt location capture, posting and reversal.
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
foreach (['20261031_000001_add_request_organization_ownership.sql', '20261031_000002_add_purchase_order_organization_ownership.sql'] as $orgMigrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Procurement/migrations/' . $orgMigrationFile)))) as $statement) {
        DB::query($statement);
    }
}
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['RA-' . $suffix, 'Receipt Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['RB-' . $suffix, 'Receipt Org B']);
$orgB = (int)DB::conn()->insert_id;
$makeLocActor = static function (string $name, int $orgId) use ($suffix): array {
    DB::query(
        "INSERT INTO users (email, password_hash, display_name, username, role, authority_role, role_tier, account_status) VALUES (?, 'x', ?, ?, 'Operator', 'app_user', 'editor', 'active')",
        ["{$name}-{$suffix}@example.test", $name, $name]
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?, ?, \'active\', NOW())', [$userId, $orgId]);
    return DB::fetchOne('SELECT * FROM users WHERE id=?', [$userId]);
};
$locActorA = $makeLocActor('loc-a', $orgA);
$locActorB = $makeLocActor('loc-b', $orgB);
if (DB::fetchOne("SHOW COLUMNS FROM products LIKE 'organization_id'") === null) {
    DB::query('ALTER TABLE products ADD COLUMN organization_id INT NULL');
}
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Located Part', 'LP-' . $suffix, $orgA]);
$ownedProductId = (int)DB::conn()->insert_id;
if (DB::fetchOne("SHOW COLUMNS FROM procurement_purchase_orders LIKE 'organization_id'") === null) {
    DB::query('ALTER TABLE procurement_purchase_orders ADD COLUMN organization_id INT NULL');
}
DB::query("INSERT INTO procurement_purchase_orders (organization_id, po_ref, po_status) VALUES (?, ?, 'issued')", [$orgA, 'PO-LOC-' . $suffix]);
$poLocId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poLocId, $ownedProductId, 'open']);
$poLocLineId = (int)DB::conn()->insert_id;
\Plugins\Ledger\LedgerMaintenance::ensureSchema();
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'RCV-A1', 'Receiving A1', 'bin']);
$locAId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'RCV-A2', 'Receiving A2', 'bin']);
$locA2Id = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgB, 'RCV-B1', 'Foreign Aisle', 'bin']);
$locBId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 0)', [$orgA, 'RCV-OFF', 'Inactive Aisle', 'bin']);
$locInactiveId = (int)DB::conn()->insert_id;

$throwsMsg = static function (callable $fn, string $needle): bool {
    try {
        $fn();
    } catch (Throwable $e) {
        return str_contains($e->getMessage(), $needle);
    }
    return false;
};

// 7a) Located receipt: capture -> post IN at location -> tamper receipt field -> reversal still targets original location.
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 8, 'location_id' => $locAId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe located receipt',
], (string)$locActorA['email']);
$locatedReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe located receipt' ORDER BY id DESC LIMIT 1", [$poLocId]);
$check(is_array($locatedReceipt) && $ledgerFor((int)$locatedReceipt['id']) === [], 'located received receipt posts no stock before posting');
ProcurementOverviewService::setReceiptStatus((int)$locatedReceipt['id'], 'posted', (string)$locActorA['email'], 'probe located post');
$locLedger = $ledgerFor((int)$locatedReceipt['id']);
$check(count($locLedger) === 1 && (int)($locLedger[0]['location_id'] ?? 0) === $locAId, 'located receipt posts IN to selected location', json_encode($locLedger));
DB::query('UPDATE procurement_receipts SET location_id=? WHERE id=?', [$locA2Id, (int)$locatedReceipt['id']]);
ProcurementOverviewService::setReceiptStatus((int)$locatedReceipt['id'], 'cancelled', (string)$locActorA['email'], 'probe located cancel');
$locLedgerAfter = $ledgerFor((int)$locatedReceipt['id']);
$locOut = array_values(array_filter($locLedgerAfter, static fn ($r): bool => ($r['movement_type'] ?? '') === 'OUT'));
$check(count($locOut) === 1 && (int)($locOut[0]['location_id'] ?? 0) === $locAId && abs((float)($locOut[0]['qty_delta'] ?? 0) + 8.0) < 0.001,
    'reversal compensates the ORIGINAL posted location (receipt-field tamper cannot redirect it)', json_encode($locLedgerAfter));

// 7b) Foreign-org and inactive locations are refused at capture with no receipt row.
$foreignThrew = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 1, 'location_id' => $locBId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe foreign location',
], (string)$locActorA['email']), 'organization does not match');
$foreignRow = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe foreign location'", [$poLocId]);
$check($foreignThrew && $foreignRow === null, 'foreign-org location capture refused with no receipt row');
$inactiveThrew = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 1, 'location_id' => $locInactiveId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe inactive location',
], (string)$locActorA['email']), 'not found or inactive');
$check($inactiveThrew, 'inactive location capture refused');

// 7c) Pass 483: pre-existing NULL-location draft (direct fixture, as created
// before the rule) remains postable and lands in the NULL bucket.
DB::query(
    "INSERT INTO procurement_receipts (receipt_ref, po_id, po_line_id, location_id, received_qty, receipt_date, receipt_status, note, created_by) VALUES (?, ?, ?, NULL, 3, ?, 'received', 'probe grandfathered draft', ?)",
    ['RCV-GF-' . $suffix, $poLocId, $poLocLineId, date('Y-m-d'), (string)$locActorA['email']]
);
$unlocatedReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe grandfathered draft' ORDER BY id DESC LIMIT 1", [$poLocId]);
ProcurementOverviewService::setReceiptStatus((int)$unlocatedReceipt['id'], 'posted', (string)$locActorA['email'], 'probe grandfathered post');
$unlocatedLedger = $ledgerFor((int)$unlocatedReceipt['id']);
$check(count($unlocatedLedger) === 1 && array_key_exists('location_id', $unlocatedLedger[0]) && $unlocatedLedger[0]['location_id'] === null, 'grandfathered NULL-location draft still posts to NULL bucket', json_encode($unlocatedLedger));

// 7d) Pass 483 required-location rule at creation.
$ownedLedgerBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE product_id=?', [$ownedProductId])['c'] ?? 0);
$missingReceivedThrew = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 1,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe owned missing location received',
], (string)$locActorA['email']), 'Stock location is required');
$missingReceivedRow = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe owned missing location received'", [$poLocId]);
$check($missingReceivedThrew && $missingReceivedRow === null, 'owned product + missing location (received) rejected with zero receipt rows');
$missingPostedThrew = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 1,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe owned missing location posted',
], (string)$locActorA['email']), 'Stock location is required');
$missingPostedRow = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe owned missing location posted'", [$poLocId]);
$ownedLedgerAfter = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE product_id=?', [$ownedProductId])['c'] ?? 0);
$check($missingPostedThrew && $missingPostedRow === null && $ownedLedgerAfter === $ownedLedgerBefore, 'owned product + missing location (directly posted) rejected with zero receipt/stock effects');

// Legacy NULL-org product: NULL location remains permitted and posts unlocated.
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,NULL,1)', ['Legacy Part', 'LG-' . $suffix]);
$legacyProductId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poLocId, $legacyProductId, 'open']);
$legacyLineId = (int)DB::conn()->insert_id;
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $legacyLineId, 'received_qty' => 2,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe legacy null-org receipt',
], (string)$locActorA['email']);
$legacyReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe legacy null-org receipt' ORDER BY id DESC LIMIT 1", [$poLocId]);
$legacyLedger = $ledgerFor((int)$legacyReceipt['id']);
$check(count($legacyLedger) === 1 && array_key_exists('location_id', $legacyLedger[0]) && $legacyLedger[0]['location_id'] === null, 'legacy NULL-org product + NULL location preserves unlocated posting', json_encode($legacyLedger));

// No-line receipt on the owned PO: exempt, procurement-only, no stock movement.
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'received_qty' => 5,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe no-line owned receipt',
], (string)$locActorA['email']);
$noLineReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe no-line owned receipt' ORDER BY id DESC LIMIT 1", [$poLocId]);
$check(is_array($noLineReceipt) && $ledgerFor((int)$noLineReceipt['id']) === [], 'no-line receipt on owned PO accepted with no stock movement');

// Product/PO organization mismatch with a named PO-org location: rejected at creation.
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Foreign Part', 'FP-' . $suffix, $orgB]);
$foreignProductId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poLocId, $foreignProductId, 'open']);
$mismatchLineId = (int)DB::conn()->insert_id;
$mismatchThrew = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $mismatchLineId, 'received_qty' => 1, 'location_id' => $locAId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe product-po mismatch',
], (string)$locActorA['email']), 'does not match the product organization');
$mismatchRow = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe product-po mismatch'", [$poLocId]);
$check($mismatchThrew && $mismatchRow === null, 'product/PO organization mismatch with named location rejected at creation with zero rows');

// Missing referenced product row: creation preserved (received, no stock
// movement); posting a positive missing product ID rejects at the Ledger
// product lock (existing behavior — not silent omission, not NULL-org).
// (reported case — not classified as a legitimate NULL-org product).
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poLocId, 999999, 'open']);
$missingProductLineId = (int)DB::conn()->insert_id;
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $missingProductLineId, 'received_qty' => 1,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe missing product receipt',
], (string)$locActorA['email']);
$missingProductReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe missing product receipt' ORDER BY id DESC LIMIT 1", [$poLocId]);
$check(is_array($missingProductReceipt) && $ledgerFor((int)$missingProductReceipt['id']) === [], 'missing referenced product row: creation admitted without stock movement; posting rejects at Ledger lock (reported case)');
$byLoc = [];
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($ownedProductId) as $entry) {
    $byLoc[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
}
$check(abs(($byLoc[(string)$locAId] ?? -1) - 0.0) < 0.001 && abs(($byLoc['NULL'] ?? -1) - 3.0) < 0.001,
    'per-location balances reflect located reversal + unlocated post exactly', json_encode($byLoc));

// 8) Pass 461 bounded verification: multi-line distinct movements + deactivated-location reversal.
// Second owned product + second line on the located PO.
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Located Part Two', 'LP2-' . $suffix, $orgA]);
$ownedProduct2Id = (int)DB::conn()->insert_id;
DB::query('INSERT INTO procurement_purchase_order_lines (po_id, product_id, ordered_qty, unit_price, line_status) VALUES (?,?,100,1,?)', [$poLocId, $ownedProduct2Id, 'open']);
$poLocLine2Id = (int)DB::conn()->insert_id;

ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 6, 'location_id' => $locAId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe multi-line A',
], (string)$locActorA['email']);
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLine2Id, 'received_qty' => 4, 'location_id' => $locA2Id,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'posted', 'note' => 'probe multi-line B',
], (string)$locActorA['email']);
$multiA = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe multi-line A' ORDER BY id DESC LIMIT 1", [$poLocId]);
$multiB = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe multi-line B' ORDER BY id DESC LIMIT 1", [$poLocId]);
$multiALedger = $ledgerFor((int)$multiA['id']);
$multiBLedger = $ledgerFor((int)$multiB['id']);
$check(count($multiALedger) === 1 && count($multiBLedger) === 1
    && (int)($multiALedger[0]['product_id'] ?? 0) === $ownedProductId && (int)($multiALedger[0]['location_id'] ?? 0) === $locAId
    && (int)($multiBLedger[0]['product_id'] ?? 0) === $ownedProduct2Id && (int)($multiBLedger[0]['location_id'] ?? 0) === $locA2Id,
    'multi-line receipts preserve distinct product/location stock movements under source uniqueness', json_encode([$multiALedger, $multiBLedger]));
$byLocP1 = [];
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($ownedProductId) as $entry) {
    $byLocP1[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
}
$byLocP2 = [];
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($ownedProduct2Id) as $entry) {
    $byLocP2[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
}
$check(abs(($byLocP1[(string)$locAId] ?? -1) - 6.0) < 0.001 && abs(($byLocP1['NULL'] ?? -1) - 3.0) < 0.001
    && abs(($byLocP2[(string)$locA2Id] ?? -1) - 4.0) < 0.001,
    'per-product per-location balances stay distinct across lines', json_encode([$byLocP1, $byLocP2]));

// Deactivated-location reversal: post to locA, deactivate it, then cancel —
// compensating OUT must still land on the original (now inactive) location.
ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 3, 'location_id' => $locAId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe deactivate reversal',
], (string)$locActorA['email']);
$deactReceipt = DB::fetchOne("SELECT id FROM procurement_receipts WHERE po_id=? AND note='probe deactivate reversal' ORDER BY id DESC LIMIT 1", [$poLocId]);
ProcurementOverviewService::setReceiptStatus((int)$deactReceipt['id'], 'posted', (string)$locActorA['email'], 'probe post before deactivation');
DB::query('UPDATE stock_locations SET is_active=0 WHERE id=?', [$locAId]);
ProcurementOverviewService::setReceiptStatus((int)$deactReceipt['id'], 'cancelled', (string)$locActorA['email'], 'probe cancel after deactivation');
$deactLedger = $ledgerFor((int)$deactReceipt['id']);
$deactOut = array_values(array_filter($deactLedger, static fn ($r): bool => ($r['movement_type'] ?? '') === 'OUT'));
$check(count($deactOut) === 1 && (int)($deactOut[0]['location_id'] ?? 0) === $locAId,
    'reversal into since-deactivated original location succeeds without redirecting stock', json_encode($deactLedger));
// Replay protection in the same flow: re-cancel adds nothing.
ProcurementOverviewService::setReceiptStatus((int)$deactReceipt['id'], 'cancelled', (string)$locActorA['email'], 'probe re-cancel');
$check(count($ledgerFor((int)$deactReceipt['id'])) === 2, 're-cancel after deactivated reversal does not duplicate movement');
// New placements into the deactivated location remain denied at capture.
$inactiveThrew2 = $throwsMsg(static fn () => ProcurementOverviewService::createReceipt([
    'po_id' => $poLocId, 'po_line_id' => $poLocLineId, 'received_qty' => 1, 'location_id' => $locAId,
    'receipt_date' => date('Y-m-d'), 'receipt_status' => 'received', 'note' => 'probe inactive placement',
], (string)$locActorA['email']), 'not found or inactive');
$check($inactiveThrew2, 'new receipt capture into deactivated location remains denied');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
