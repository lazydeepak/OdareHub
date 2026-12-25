<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for PreOrders mutation
 * isolation: controller update/delete conditional admission, coverage
 * recalculation gating/rollback, and completion-ordered + lock-held
 * product-reassignment contention.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: PreOrders mutation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Coverage\\' => '/apps/Manufacturing/modules/Coverage/',
        'Plugins\\DailyOrders\\' => '/apps/Manufacturing/modules/DailyOrders/',
        'Plugins\\PreOrders\\' => '/apps/Manufacturing/modules/PreOrders/',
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
require_once APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Controllers/PreOrdersController.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode === 'worker-update' || $mode === 'worker-delete' || $mode === 'worker-reassign' || $mode === 'worker-reassign-tx') {
    $actAs((int)($argv[2] ?? 0));
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'err' => $_SESSION['pre_orders_flash_err'] ?? null,
            'ok' => $_SESSION['pre_orders_flash_ok'] ?? null,
        ]) . "\n";
    });
    if ($mode === 'worker-reassign-tx') {
        $orderId = (int)$argv[3];
        $productId = (int)$argv[4];
        $orgId = (int)$argv[5];
        $readyMarker = (string)$argv[6];
        $releaseMarker = (string)$argv[7];
        $alsoLockOrder = ($argv[8] ?? '') === 'order';
        $conn = DB::conn();
        $conn->begin_transaction();
        if ($alsoLockOrder) {
            DB::fetchOne('SELECT id FROM pre_orders WHERE id=? FOR UPDATE', [$orderId]);
        }
        DB::fetchOne('SELECT id FROM products WHERE id=? FOR UPDATE', [$productId]);
        DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgId, $productId]);
        echo 'WORKER_REASSIGN_TX_LOCKS_HELD_AT ' . microtime(true) . "\n";
        file_put_contents($readyMarker, 'ready');
        $deadline = time() + 30;
        while (!file_exists($releaseMarker) && time() < $deadline) {
            usleep(100000);
        }
        $conn->commit();
        echo "WORKER_REASSIGN_TX_OK\n";
        exit(0);
    }
    if ($mode === 'worker-reassign') {
        DB::query('UPDATE products SET organization_id=? WHERE id=?', [(int)$argv[3], (int)$argv[4]]);
        echo "WORKER_REASSIGN_OK\n";
        exit(0);
    }
    if ($mode === 'worker-update') {
        echo 'WORKER_UPDATE_START_AT ' . microtime(true) . "\n";
        \Plugins\PreOrders\Controllers\PreOrdersController::update([
            'id' => (int)$argv[3],
            'forecast_type' => 'Forecast',
            'planning_priority' => 'Normal',
            'product_id' => (int)$argv[4],
            'planned_qty' => (float)$argv[5],
            'balance_qty' => (float)$argv[5],
            'required_date' => date('Y-m-d'),
            'notes' => (string)$argv[6],
        ]);
        echo "WORKER_UPDATE_RETURNED\n";
        exit(0);
    }
    \Plugins\PreOrders\Controllers\PreOrdersController::delete((int)$argv[3]);
    echo "WORKER_DELETE_RETURNED\n";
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
$productsFixture = APP_ROOT . '/storage/premut-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.pre_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PreOrders/migrations');

echo 'DIAG isolation=' . json_encode(DB::fetchOne('SELECT @@transaction_isolation AS iso')) . "\n";

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'PreMut ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
$makeUser = static function (string $label, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['premut-' . $label . '-' . $suffix . '@example.test', 'not-used', 'premut' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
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
$productA = $insertProduct($orgA, 'PreMut Alpha Part');
$productA2 = $insertProduct($orgA, 'PreMut Alpha Part2');
$productB = $insertProduct($orgB, 'PreMut Beta Part');
$productNull = $insertProduct(null, 'PreMut Legacy Part');

$insertPreOrder = static function (int $productId, float $qty, string $notes = 'orig'): int {
    DB::query(
        'INSERT INTO pre_orders (product_id, forecast_type, planning_priority, planned_qty, balance_qty, required_date, notes) VALUES (?,?,?,?,?,?,?)',
        [$productId, 'Forecast', 'Normal', $qty, $qty, date('Y-m-d'), $notes]
    );
    return (int)DB::conn()->insert_id;
};
$orderRow = static fn (int $id): ?array => DB::fetchOne('SELECT * FROM pre_orders WHERE id=?', [$id]) ?: null;

// Daily order for productA to observe coverage recalculation effects.
DB::query(
    'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, coverage_last_recalculated_at, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
    [date('Y-m-d'), date('Y-m-d'), 'PreMut Customer', $productA, '10.00', '1.00', 'Low', '9.00', '1.00', '2000-01-01 00:00:00', 'Open']
);
$dailyOrderA = (int)DB::conn()->insert_id;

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
$updateBy = static function (int $userId, int $orderId, int $targetProductId, float $qty, string $notes = 'updated') use ($spawn, $finish): array {
    // Controller update() flashes+returns on success, exits on denial:
    // worker outcome is read from flash output.
    $w = $finish($spawn(['worker-update', (string)$userId, (string)$orderId, (string)$targetProductId, (string)$qty, $notes]));
    $ok = str_contains($w['out'], '"ok":"') && !str_contains($w['out'], '"err":"') && str_contains($w['out'], 'Pre order updated');
    $deniedFlash = str_contains($w['out'], 'WORKER_FLASH');
    return ['ok' => $ok, 'deniedFlash' => $deniedFlash, 'out' => $w['out'], 'err' => $w['err'], 'exit' => $w['exit']];
};
$deleteBy = static function (int $userId, int $orderId) use ($spawn, $finish): array {
    $w = $finish($spawn(['worker-delete', (string)$userId, (string)$orderId]));
    $ok = str_contains($w['out'], 'Pre order deleted');
    return ['ok' => $ok, 'out' => $w['out'], 'err' => $w['err'], 'exit' => $w['exit']];
};

// 1. Same-org update succeeds + coverage recalculated.
$orderA1 = $insertPreOrder($productA, 5.0);
$r = $updateBy($userA, $orderA1, $productA, 42.0, 'updated-ok');
$row = $orderRow($orderA1);
$dailyAfter = DB::fetchOne('SELECT coverage_last_recalculated_at FROM daily_orders WHERE id=?', [$dailyOrderA]);
$check($r['ok'] && (float)($row['planned_qty'] ?? 0) === 42.0, 'same-org update succeeds with new values', json_encode($r));
$check(($dailyAfter['coverage_last_recalculated_at'] ?? '') !== '2000-01-01 00:00:00', 'authorized update recalculates coverage', json_encode($dailyAfter));

// 2. Same-org delete succeeds.
$orderA2 = $insertPreOrder($productA, 6.0);
$r = $deleteBy($userA, $orderA2);
$check($r['ok'] && $orderRow($orderA2) === null, 'same-org delete succeeds', json_encode($r));

// 3. Foreign update/delete denied, rows intact.
$orderB1 = $insertPreOrder($productB, 7.0);
$beforeB = $orderRow($orderB1);
$r = $updateBy($userA, $orderB1, $productB, 99.0, 'hijack');
$check(!$r['ok'] && $orderRow($orderB1) === $beforeB, 'foreign update denied, row byte-identical', json_encode($r));
$r = $deleteBy($userA, $orderB1);
$check(!$r['ok'] && $orderRow($orderB1) === $beforeB, 'foreign delete denied, row intact', json_encode($r));

// 4. NULL-owned / orphaned source denied.
$orderNull = $insertPreOrder($productNull, 8.0);
$r = $updateBy($userA, $orderNull, $productNull, 1.0, 'hijack');
$check(!$r['ok'], 'NULL-owned source update denied (strict)', json_encode($r));
$orderOrphan = $insertPreOrder(999999, 9.0);
$r = $deleteBy($userA, $orderOrphan);
$check(!$r['ok'] && $orderRow($orderOrphan) !== null, 'orphaned order delete denied', json_encode($r));

// 5. Foreign/NULL target product denied (current admitted, target not).
$orderA3 = $insertPreOrder($productA, 5.0);
$beforeA3 = $orderRow($orderA3);
$r = $updateBy($userA, $orderA3, $productB, 12.0, 'move-foreign');
$check(!$r['ok'] && $orderRow($orderA3) === $beforeA3, 'foreign target product denied, row unchanged', json_encode($r));
$r = $updateBy($userA, $orderA3, $productNull, 12.0, 'move-null');
$check(!$r['ok'] && $orderRow($orderA3) === $beforeA3, 'NULL-owned target product denied', json_encode($r));
$r = $updateBy($userA, $orderA3, $productA2, 12.0, 'move-same-org');
$check($r['ok'] && (int)($orderRow($orderA3)['product_id'] ?? 0) === $productA2, 'same-org target product admitted', json_encode($r));

// 6. No-membership denied.
$r = $updateBy($userNone, $orderA3, $productA2, 1.0, 'hijack');
$check(!$r['ok'], 'no-membership update denied fail-closed', json_encode($r));

// 7. Unchanged-value update succeeds distinctly from denial.
$cur = $orderRow($orderA3);
$r = $updateBy($userA, $orderA3, $productA2, (float)$cur['planned_qty'], (string)$cur['notes']);
$check($r['ok'], 'unchanged-value update succeeds (not treated as denial)', json_encode($r));

// 8. Forced coverage failure rolls back mutation.
DB::query("CREATE TRIGGER trg_premut_fail BEFORE UPDATE ON daily_orders FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced recalc failure'");
$orderA4 = $insertPreOrder($productA, 5.0);
$beforeA4 = $orderRow($orderA4);
$r = $updateBy($userA, $orderA4, $productA, 77.0, 'rollback-check');
DB::query('DROP TRIGGER IF EXISTS trg_premut_fail');
$check(!$r['ok'] && $orderRow($orderA4) === $beforeA4, 'coverage failure rolls back pre-order mutation', json_encode($r));

// 9. Completion-ordered: reassignment commits first, then A update denied.
$orderRace = $insertPreOrder($productA, 5.0);
$w = $spawn(['worker-reassign', '0', (string)$orgB, (string)$productA]);
$wr = $finish($w);
$check(str_contains($wr['out'], 'WORKER_REASSIGN_OK'), 'race setup: current product reassigned A->B first', $wr['out'] . $wr['err']);
$beforeRace = $orderRow($orderRace);
$r = $updateBy($userA, $orderRace, $productA, 88.0, 'after-reassign');
$check(!$r['ok'] && $orderRow($orderRace) === $beforeRace, 'post-reassignment update denied, row unchanged', json_encode($r));
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);

// 10. Lock-held contention: reassignment tx holds order+product locks.
$orderRaceTx = $insertPreOrder($productA, 5.0);
$readyMarker = APP_ROOT . '/storage/premut-ready-' . $suffix . '.txt';
$releaseMarker = APP_ROOT . '/storage/premut-release-' . $suffix . '.txt';
$wReassign = $spawn(['worker-reassign-tx', '0', (string)$orderRaceTx, (string)$productA, (string)$orgB, $readyMarker, $releaseMarker, 'order']);
$deadline = time() + 30;
while (!file_exists($readyMarker) && time() < $deadline) {
    usleep(100000);
}
$wAttack = $spawn(['worker-update', (string)$userA, (string)$orderRaceTx, (string)$productA, '66', 'RaceTxWin']);
sleep(3);
file_put_contents($releaseMarker, 'go');
$attackResult = $finish($wAttack);
$reassignResult = $finish($wReassign);
$raceTxRow = $orderRow($orderRaceTx);
$raceTxOrg = (int)(DB::fetchOne('SELECT organization_id FROM products WHERE id=?', [$productA])['organization_id'] ?? 0);
$attackSucceeded = str_contains($attackResult['out'], 'Pre order updated');
$check(!$attackSucceeded && (float)($raceTxRow['planned_qty'] ?? 0) === 5.0 && $raceTxOrg === $orgB,
    'lock-held reassignment: concurrent admitted update denied on current ownership',
    json_encode([$attackResult, $reassignResult, $raceTxRow['planned_qty'] ?? null, $raceTxOrg]));
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);

// Delete contention: lock-held reassignment commits while A-delete waits.
DB::query("UPDATE daily_orders SET coverage_last_recalculated_at='2000-01-01 00:00:00' WHERE id=?", [$dailyOrderA]);
$orderDelRace = $insertPreOrder($productA, 5.0);
$readyMarker2 = APP_ROOT . '/storage/premut-del-ready-' . $suffix . '.txt';
$releaseMarker2 = APP_ROOT . '/storage/premut-del-release-' . $suffix . '.txt';
$wReassign2 = $spawn(['worker-reassign-tx', '0', (string)$orderDelRace, (string)$productA, (string)$orgB, $readyMarker2, $releaseMarker2, 'order']);
$deadline = time() + 30;
while (!file_exists($readyMarker2) && time() < $deadline) {
    usleep(100000);
}
$wDel = $spawn(['worker-delete', (string)$userA, (string)$orderDelRace]);
sleep(3);
file_put_contents($releaseMarker2, 'go');
$delResult = $finish($wDel);
$reassign2Result = $finish($wReassign2);
$delRaceRow = $orderRow($orderDelRace);
$dailyAfterDelRace = DB::fetchOne('SELECT coverage_last_recalculated_at FROM daily_orders WHERE id=?', [$dailyOrderA]);
$check(!str_contains($delResult['out'], 'Pre order deleted') && $delRaceRow !== null
    && ($dailyAfterDelRace['coverage_last_recalculated_at'] ?? '') === '2000-01-01 00:00:00',
    'lock-held reassignment: concurrent admitted delete denied, row+coverage unchanged',
    json_encode([$delResult, $reassign2Result, $delRaceRow['id'] ?? null, $dailyAfterDelRace]));
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);

// Delete executes before reassignment: serialized-delete wins, consistent final state.
$orderDelFirst = $insertPreOrder($productA, 5.0);
$r = $deleteBy($userA, $orderDelFirst);
$check($r['ok'] && $orderRow($orderDelFirst) === null, 'delete-before-reassignment ordering: admitted delete applied first', json_encode($r));
$w = $spawn(['worker-reassign', '0', (string)$orgB, (string)$productA]);
$wr = $finish($w);
$check(str_contains($wr['out'], 'WORKER_REASSIGN_OK') && $orderRow($orderDelFirst) === null,
    'delete-before-reassignment: later reassignment leaves deleted state consistent', $wr['out'] . $wr['err']);
DB::query('UPDATE products SET organization_id=? WHERE id=?', [$orgA, $productA]);

$countsAfter = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM pre_orders')['c'] ?? 0);
$check($countsAfter === 9, 'denied operations created/deleted no pre-orders beyond fixtures (11 inserted, 2 deleted)', (string)$countsAfter);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
