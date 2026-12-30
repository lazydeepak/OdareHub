<?php
declare(strict_types=1);
// Pass 477 ops smoke ON DISPOSABLE COPY ONLY. Usage: php rehearsal_ops_477.php <APP_ROOT>
define('APP_ROOT', rtrim((string)($argv[1] ?? ''), '/'));
require_once APP_ROOT . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    $map = ['Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/', 'Plugins\\' => '/plugins/'];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) { require_once $file; }
            return;
        }
    }
});
$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use Plugins\Ledger\Services\LedgerMutationService;
use Plugins\Ledger\Services\StockCountService;
use Plugins\Ledger\Services\StockTransferService;

$results = [];
$suffix = bin2hex(random_bytes(3));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['RC-' . $suffix, 'Rehearsal Org']);
$orgId = (int)DB::conn()->insert_id;
$makeUser = static function (string $name) use ($suffix, $orgId): array {
    DB::query(
        "INSERT INTO users (email, password_hash, display_name, username, role, authority_role, role_tier) VALUES (?, 'x', ?, ?, 'Operator', 'app_user', 'editor')",
        ["{$name}-{$suffix}@example.test", $name, $name]
    );
    $id = (int)DB::conn()->insert_id;
    DB::query("INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?, ?, 'active', NOW())", [$id, $orgId]);
    return DB::fetchOne('SELECT * FROM users WHERE id=?', [$id]);
};
$maker = $makeUser('rc-maker');
$approver = $makeUser('rc-approver');
DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgId, 'Rehearsal Part', 'RP-' . $suffix]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgId, 'RC-A', 'Aisle A', 'bin']);
$locA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgId, 'RC-B', 'Aisle B', 'bin']);
$locB = (int)DB::conn()->insert_id;

$balances = static function () use ($productId): array {
    $map = [];
    foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($productId) as $e) {
        $map[$e['location_id'] === null ? 'NULL' : (string)$e['location_id']] = $e['balance'];
    }
    return $map;
};

LedgerMutationService::post($productId, 'IN', 10.0, 'RC-SEED-A', 'Ledger', 9101, 'seed', null, false, null, null, null, null, null, null, false, $locA, $maker);
LedgerMutationService::post($productId, 'IN', 3.0, 'RC-SEED-N', 'Ledger', 9102, 'seed null', null, false, null, null, null, null, null, null, false, null, $maker);

// Transfer A->B 4, then reverse it: balances must restore exactly.
$t = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 4, 'from_location_id' => $locA, 'to_location_id' => $locB], $maker);
StockTransferService::post($t, $maker);
$mid = $balances();
StockTransferService::reversePosted($t, $maker);
$afterRev = $balances();
$results['transfer_then_reverse'] = [
    'mid' => $mid,
    'after_reverse' => $afterRev,
    'restored' => abs(($afterRev[(string)$locA] ?? -1) - 10.0) < 0.001 && abs(($afterRev[(string)$locB] ?? -99) - 0.0) < 0.001 && abs(($afterRev['NULL'] ?? -1) - 3.0) < 0.001,
];

// Cycle count on locA: counted 8 vs expected 10 -> ADJUST -2 lands on counted.
$count = StockCountService::createCount(['organization_id' => $orgId, 'location_id' => $locA], $maker);
StockCountService::startCount($count, $maker);
StockCountService::captureLine($count, $productId, 8.0, $maker);
StockCountService::submitForReview($count, $maker);
StockCountService::approve($count, $approver);
$post = StockCountService::postCount($count, $approver);
$afterCount = $balances();
$results['cycle_count'] = [
    'post' => $post,
    'after' => $afterCount,
    'landed_on_counted' => abs(($afterCount[(string)$locA] ?? -1) - 8.0) < 0.001 && abs(($afterCount['NULL'] ?? -1) - 3.0) < 0.001,
];

echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
