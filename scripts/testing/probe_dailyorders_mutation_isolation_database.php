<?php
declare(strict_types=1);

ob_start();

/**
 * Governed disposable-database qualification for DailyOrders mutation
 * isolation: DBDailyOrderGateway conditional-SQL org admission for
 * update/delete, exercised through DailyOrderService directly (bypass
 * attempts) and completion-ordered concurrent reassignment workers.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: mutation isolation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\DailyOrders\\' => '/apps/Manufacturing/modules/DailyOrders/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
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

require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/DailyOrderService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/DailyOrderHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/DailyOrderPolicies.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode === 'worker-reassign-tx') {
    // Hold order+product locks, reassign product org inside tx, wait for
    // release marker, then commit. Parent runs attacker update meanwhile.
    $orderId = (int)$argv[2];
    $productId = (int)$argv[3];
    $orgId = (int)$argv[4];
    $readyMarker = (string)$argv[5];
    $releaseMarker = (string)$argv[6];
    $conn = DB::conn();
    $conn->begin_transaction();
    DB::fetchOne('SELECT id FROM daily_orders WHERE id=? FOR UPDATE', [$orderId]);
    DB::fetchOne('SELECT id FROM products WHERE id=? FOR UPDATE', [$productId]);
    DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgId, $productId]);
    file_put_contents($readyMarker, 'ready');
    $deadline = time() + 30;
    while (!file_exists($releaseMarker) && time() < $deadline) {
        usleep(100000);
    }
    $conn->commit();
    echo "WORKER_REASSIGN_TX_OK\n";
    exit(0);
}
if ($mode === 'worker-update' || $mode === 'worker-delete' || $mode === 'worker-reassign') {
    $actAs((int)($argv[2] ?? 0));
    $user = \App\Core\Auth::user();
    $context = \App\Core\EntityContext::fromUser(is_array($user) ? $user : []);
    try {
        if ($mode === 'worker-update') {
            $result = \Plugins\DailyOrders\DailyOrderService::update(
                (int)$argv[3],
                ['qty' => (float)$argv[4], 'customer_name' => (string)$argv[5]],
                $context
            );
            echo 'WORKER_UPDATE_OK ' . json_encode($result) . "\n";
        } elseif ($mode === 'worker-delete') {
            $result = \Plugins\DailyOrders\DailyOrderService::delete((int)$argv[3], $context);
            echo 'WORKER_DELETE_OK ' . json_encode($result) . "\n";
        } else {
            DB::query('UPDATE products SET organization_id=? WHERE id=?', [(int)$argv[3], (int)$argv[4]]);
            echo "WORKER_REASSIGN_OK\n";
        }
    } catch (Throwable $e) {
        echo 'WORKER_DENIED ' . $e->getMessage() . "\n";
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
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/mutiso-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');

echo 'DIAG isolation=' . json_encode(DB::fetchOne('SELECT @@transaction_isolation AS iso')) . "\n";

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'MutIso ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
$makeUser = static function (string $label, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['mutiso-' . $label . '-' . $suffix . '@example.test', 'not-used', 'mutiso' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    return $id;
};
$userA = $makeUser('a', [$orgA]);
$userNone = $makeUser('none', []);

$insertProduct = static function (?int $organizationId, string $label) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$label, $label . '-' . $suffix, $organizationId]);
    return (int)DB::conn()->insert_id;
};
$productA = $insertProduct($orgA, 'MutIso Alpha Part');
$productB = $insertProduct($orgB, 'MutIso Beta Part');
$productNull = $insertProduct(null, 'MutIso Legacy Part');

$insertOrder = static function (int $productId, float $qty, string $status = 'Open'): int {
    DB::query(
        'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, coverage_last_recalculated_at, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), date('Y-m-d'), 'MutIso Customer', $productId, $qty, '80.00', 'Low', '1.00', '4.00', date('Y-m-d H:i:s'), $status]
    );
    return (int)DB::conn()->insert_id;
};
$orderA = $insertOrder($productA, 5.0);
$orderA2 = $insertOrder($productA, 6.0);
$orderB = $insertOrder($productB, 7.0);
$orderNull = $insertOrder($productNull, 8.0);
$orderOrphan = $insertOrder(999999, 9.0);
$orderFulfilled = $insertOrder($productA, 11.0, 'Fulfilled');

$orderRow = static fn (int $id): ?array => DB::fetchOne('SELECT * FROM daily_orders WHERE id=?', [$id]) ?: null;
$serviceUpdate = static function (int $userId, int $orderId, float $qty, string $customer) use ($actAs): array {
    $actAs($userId);
    $user = \App\Core\Auth::user();
    $context = \App\Core\EntityContext::fromUser(is_array($user) ? $user : []);
    try {
        $result = \Plugins\DailyOrders\DailyOrderService::update($orderId, ['qty' => $qty, 'customer_name' => $customer], $context);
        return ['ok' => true, 'result' => $result];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
};
$serviceDelete = static function (int $userId, int $orderId) use ($actAs): array {
    $actAs($userId);
    $user = \App\Core\Auth::user();
    $context = \App\Core\EntityContext::fromUser(is_array($user) ? $user : []);
    try {
        $result = \Plugins\DailyOrders\DailyOrderService::delete($orderId, $context);
        return ['ok' => true, 'result' => $result];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
};

$before = $orderRow($orderA);
$r = $serviceUpdate($userA, $orderA, 42.0, 'MutIso Updated');
$after = $orderRow($orderA);
$check($r['ok'] === true && (float)($after['qty'] ?? 0) === 42.0, 'same-org direct service update succeeds', json_encode($r));

$r = $serviceUpdate($userA, $orderA2, 43.0, 'MutIso Updated'); // unchanged-value style no-op on fresh row below
$check($r['ok'] === true, 'same-org update (repeat) succeeds', json_encode($r));

$beforeB = $orderRow($orderB);
$r = $serviceUpdate($userA, $orderB, 99.0, 'Hijacked');
$check($r['ok'] === false && $orderRow($orderB) === $beforeB, 'foreign update denied, row byte-identical', json_encode($r));

$r = $serviceDelete($userA, $orderB);
$check($r['ok'] === false && $orderRow($orderB) === $beforeB, 'foreign delete denied, row intact', json_encode($r));

$orderDelA = $insertOrder($productA, 3.0);
$r = $serviceDelete($userA, $orderDelA);
$check($r['ok'] === true && $orderRow($orderDelA) === null, 'same-org delete succeeds and removes exactly that order', json_encode($r));

$r = $serviceDelete($userA, $orderNull);
$check($r['ok'] === false && $orderRow($orderNull) !== null, 'NULL-owned order delete denied', json_encode($r));
$r = $serviceDelete($userA, $orderOrphan);
$check($r['ok'] === false && $orderRow($orderOrphan) !== null, 'orphaned order delete denied', json_encode($r));
$r = $serviceDelete($userNone, $orderA2);
$check($r['ok'] === false && $orderRow($orderA2) !== null, 'no-membership delete denied fail-closed', json_encode($r));

$r = $serviceUpdate($userA, $orderNull, 1.0, 'Hijacked');
$check($r['ok'] === false, 'NULL-owned product order update denied (strict)', json_encode($r));
$r = $serviceUpdate($userA, $orderOrphan, 1.0, 'Hijacked');
$check($r['ok'] === false, 'orphaned order update denied', json_encode($r));

$r = $serviceUpdate($userNone, $orderA, 1.0, 'Hijacked');
$check($r['ok'] === false, 'no-membership update denied fail-closed', json_encode($r));

$currentA = $orderRow($orderA);
$r = $serviceUpdate($userA, $orderA, (float)$currentA['qty'], (string)$currentA['customer_name']);
$check($r['ok'] === true && $orderRow($orderA) === $currentA, 'unchanged-value update distinguished from denial (success, identical row)', json_encode($r));

$r = $serviceUpdate($userA, $orderFulfilled, 1.0, 'MutIso Updated');
$check($r['ok'] === false, 'status policy preserved (Fulfilled not editable)', json_encode($r));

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

// Completion-ordered: reassignment commits first, then A-updater must be denied.
$orderRace = $insertOrder($productA, 5.0);
$w = $spawn(['worker-reassign', '0', (string)$orgB, (string)$productA]);
$wr = $finish($w);
$check(str_contains($wr['out'], 'WORKER_REASSIGN_OK'), 'race setup: product reassigned A->B first', $wr['out'] . $wr['err']);
$beforeRace = $orderRow($orderRace);
$r = $serviceUpdate($userA, $orderRace, 77.0, 'AfterReassign');
$check($r['ok'] === false && $orderRow($orderRace) === $beforeRace, 'post-reassignment update denied, row unchanged', json_encode($r));
// Restore product A for simultaneous invariant round.
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);
$orderRace2 = $insertOrder($productA, 5.0);
$wu = $spawn(['worker-update', (string)$userA, (string)$orderRace2, '66', 'RaceWin']);
$wr2 = $spawn(['worker-reassign', '0', (string)$orgB, (string)$productA]);
$ru = $finish($wu);
$rr = $finish($wr2);
$finalRow = $orderRow($orderRace2);
$fullyOld = (float)($finalRow['qty'] ?? 0) === 5.0 && ($finalRow['customer_name'] ?? '') === 'MutIso Customer';
$fullyNew = (float)($finalRow['qty'] ?? 0) === 66.0 && ($finalRow['customer_name'] ?? '') === 'RaceWin';
$check($fullyOld || $fullyNew, 'simultaneous reassign-vs-update: final row never torn', json_encode([$ru, $rr, $finalRow]));

// Contention experiment: reassignment tx holds order+product locks and
// changes product org A->B (uncommitted); admitted-A attacker update runs
// concurrently. Authorization must be evaluated against committed ownership
// at/after the serialization point — update must NOT succeed on stale org.
$orderRaceTx = $insertOrder($productA, 5.0);
$readyMarker = APP_ROOT . '/storage/mutiso-ready-' . $suffix . '.txt';
$releaseMarker = APP_ROOT . '/storage/mutiso-release-' . $suffix . '.txt';
$wReassign = $spawn(['worker-reassign-tx', (string)$orderRaceTx, (string)$productA, (string)$orgB, $readyMarker, $releaseMarker]);
$deadline = time() + 30;
while (!file_exists($readyMarker) && time() < $deadline) {
    usleep(100000);
}
$wAttack = $spawn(['worker-update', (string)$userA, (string)$orderRaceTx, '88', 'RaceTxWin']);
$attackResult = $finish($wAttack);
file_put_contents($releaseMarker, 'go');
$reassignResult = $finish($wReassign);
$raceTxRow = $orderRow($orderRaceTx);
$raceTxProductOrg = (int)(DB::fetchOne('SELECT organization_id FROM products WHERE id=?', [$productA])['organization_id'] ?? 0);
$attackSucceeded = str_contains($attackResult['out'], 'WORKER_UPDATE_OK');
$check($attackSucceeded === false && (float)($raceTxRow['qty'] ?? 0) === 5.0 && $raceTxProductOrg === $orgB,
    'lock-held reassignment: concurrent admitted-A update denied on current ownership (no stale snapshot authorization)',
    json_encode([$attackResult, $reassignResult, $raceTxRow['qty'] ?? null, $raceTxProductOrg]));
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);

$countsAfter = [
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
];
$check($countsAfter['orders'] === 9, 'denied operations created/deleted no orders beyond fixtures', json_encode($countsAfter));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
