<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for organization-selector
 * isolation in ProductionPlansController (products()/machines() helpers
 * used by index filter, add form and edit form).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: selector isolation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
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

if (($argv[1] ?? '') === 'qcindexworker') {
    $workerUserId = (int)($argv[2] ?? 0);
    $workerGet = json_decode((string)base64_decode((string)($argv[3] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $workerUserId;
    $_GET = is_array($workerGet) ? $workerGet : [];
    $layoutDir = APP_ROOT . '/public/views/layouts';
    if (!is_dir($layoutDir)) {
        mkdir($layoutDir, 0700, true);
    }
    file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
    file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Controllers/QCPlansController.php';
    $workerView = new \App\Core\View(APP_ROOT . '/public/views');
    $workerView->addNamespace('QCPlans', APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Views');
    \Plugins\QCPlans\Controllers\QCPlansController::index($workerView);
    exit(0);
}
if (($argv[1] ?? '') === 'order360worker') {
    $workerUserId = (int)($argv[2] ?? 0);
    $workerOrderId = (int)($argv[3] ?? 0);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $workerUserId;
    $layoutDir = APP_ROOT . '/public/views/layouts';
    if (!is_dir($layoutDir)) {
        mkdir($layoutDir, 0700, true);
    }
    file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
    file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode(['err' => $_SESSION['daily_orders_flash_err'] ?? $_SESSION['flash_err'] ?? null]) . "\n";
    });
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Controllers/DailyOrdersController.php';
    $workerView = new \App\Core\View(APP_ROOT . '/public/views');
    $workerView->addNamespace('DailyOrders', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Views');
    \Plugins\DailyOrders\Controllers\DailyOrdersController::order360($workerView, $workerOrderId);
    echo "WORKER_RETURNED\n";
    exit(0);
}
if (($argv[1] ?? '') === 'queueworker') {
    $workerUserId = (int)($argv[2] ?? 0);
    $workerGet = json_decode((string)base64_decode((string)($argv[3] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $workerUserId;
    $_GET = is_array($workerGet) ? $workerGet : [];
    $layoutDir = APP_ROOT . '/public/views/layouts';
    if (!is_dir($layoutDir)) {
        mkdir($layoutDir, 0700, true);
    }
    file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
    file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/Controllers/QueueBoardService.php';
    echo 'WORKER_DIAG memberships=' . json_encode(\Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser()) . "\n";
    $workerView = new \App\Core\View(APP_ROOT . '/public/views');
    $workerView->addNamespace('manufacturing', APP_ROOT . '/apps/Manufacturing/Views');
    \Plugins\ProductionQueue\Controllers\QueueBoardService::render($workerView, 'manufacturing::production_plans/queue.php');
    exit(0);
}
if (($argv[1] ?? '') === 'preeditworker') {
    $workerUserId = (int)($argv[2] ?? 0);
    $workerOrderId = (int)($argv[3] ?? 0);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $workerUserId;
    $layoutDir = APP_ROOT . '/public/views/layouts';
    if (!is_dir($layoutDir)) {
        mkdir($layoutDir, 0700, true);
    }
    file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
    file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode($_SESSION['pre_orders_flash_err'] ?? $_SESSION['flash_err'] ?? null) . "\n";
    });
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Controllers/PreOrdersController.php';
    $workerView = new \App\Core\View(APP_ROOT . '/public/views');
    $workerView->addNamespace('PreOrders', APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Views');
    \Plugins\PreOrders\Controllers\PreOrdersController::editForm($workerView, $workerOrderId);
    echo "WORKER_RETURNED\n";
    exit(3);
}
if (($argv[1] ?? '') === 'editworker') {
    $workerUserId = (int)($argv[2] ?? 0);
    $workerOrderId = (int)($argv[3] ?? 0);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $workerUserId;
    $layoutDir = APP_ROOT . '/public/views/layouts';
    if (!is_dir($layoutDir)) {
        mkdir($layoutDir, 0700, true);
    }
    file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
    file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode($_SESSION['daily_orders_flash_err'] ?? $_SESSION['flash_err'] ?? null) . "\n";
        echo 'WORKER_SESSION_KEYS ' . json_encode(array_keys($_SESSION)) . "\n";
    });
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Controllers/DailyOrdersController.php';
    $workerView = new \App\Core\View(APP_ROOT . '/public/views');
    $workerView->addNamespace('DailyOrders', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Views');
    \Plugins\DailyOrders\Controllers\DailyOrdersController::editForm($workerView, $workerOrderId);
    echo "WORKER_RETURNED\n";
    exit(3);
}

require_once APP_ROOT . '/apps/Manufacturing/Controllers/ProductionPlansController.php';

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
$productsFixture = APP_ROOT . '/storage/orgsel-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.pre_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PreOrders/migrations');
$migration->runMigrations('manufacturing.qc_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
foreach (['003_handoff_tracking.sql', '007_workflow_runtime_tables.sql'] as $baseFile) {
    $baseSql = (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/' . $baseFile);
    foreach (array_filter(array_map('trim', explode(';', $baseSql))) as $stmt) {
        if (preg_match('/^(CREATE TABLE|ALTER TABLE|CREATE INDEX|INSERT)/i', $stmt)) {
            try {
                DB::query($stmt);
            } catch (Throwable $e) {
                echo "base fixture note {$baseFile}: {$e->getMessage()}\n";
            }
        }
    }
}

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'OrgSel ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');

$makeUser = static function (string $label, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['orgsel-' . $label . '-' . $suffix . '@example.test', 'not-used', 'orgsel' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    return $id;
};
$userA = $makeUser('a', [$orgA]);
$userAB = $makeUser('ab', [$orgA, $orgB]);
$userNone = $makeUser('none', []);

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$insertProduct = static function (?int $organizationId, string $label, int $active = 1) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,?)',
        [$label, $label . '-' . $suffix, $organizationId, $active]);
    return (int)DB::conn()->insert_id;
};
$insertMachine = static function (?int $organizationId, string $label, int $active = 1) use ($suffix): int {
    DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)',
        [$label . '-' . $suffix, $label, $organizationId, 'Available', $active]);
    return (int)DB::conn()->insert_id;
};
$pA = $insertProduct($orgA, 'OrgSel Alpha Part');
$pB = $insertProduct($orgB, 'OrgSel Beta Part');
$pNull = $insertProduct(null, 'OrgSel Legacy Part');
$pInactive = $insertProduct($orgA, 'OrgSel Inactive Part', 0);
$mA = $insertMachine($orgA, 'OrgSel Alpha Machine');
$mB = $insertMachine($orgB, 'OrgSel Beta Machine');
$mNull = $insertMachine(null, 'OrgSel Legacy Machine');
$mInactive = $insertMachine($orgA, 'OrgSel Inactive Machine', 0);

$callHelper = static function (string $method): array {
    $ref = new ReflectionMethod(\Apps\Manufacturing\Controllers\ProductionPlansController::class, $method);
    $rows = $ref->invoke(null);
    return array_map(static fn (array $r): int => (int)$r['id'], is_array($rows) ? $rows : []);
};
$idsOf = static function (array $ids): string {
    sort($ids);
    return implode(',', $ids);
};
$expected = static function (array $ids): string {
    sort($ids);
    return implode(',', $ids);
};

// QCPlans fixtures: orders + entries per organization (incl. orphan product).
$insertOrder = static function (int $productId, string $customer) use ($suffix): int {
    DB::query(
        'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, usable_stock_qty, coverage_last_recalculated_at, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), date('Y-m-d'), $customer, $productId, '5.00', '80.00', 'Low', '1.00', '4.00', date('Y-m-d H:i:s'), 'Open']
    );
    return (int)DB::conn()->insert_id;
};
$orderA = $insertOrder($pA, 'OrgSel Customer Alpha');
$orderB = $insertOrder($pB, 'OrgSel Customer Beta');
$orderNull = $insertOrder($pNull, 'OrgSel Customer Legacy');
$orderOrphan = $insertOrder(999999, 'OrgSel Customer Orphan');
$insertEntry = static function (?int $organizationId, int $productId, float $qty): int {
    DB::query(
        'INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id) VALUES (?,?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), 'Day', 1, $productId, $qty, 0, $qty, 'Open', $organizationId]
    );
    return (int)DB::conn()->insert_id;
};
$entryA = $insertEntry($orgA, $pA, 3.0);
$entryB = $insertEntry($orgB, $pB, 4.0);
$entryNull = $insertEntry(null, $pNull, 5.0);

$countsBefore = [
    'products' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM products')['c'] ?? 0),
    'machines' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM machines')['c'] ?? 0),
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
    'entries' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_entries')['c'] ?? 0),
];

$actAs($userA);
$check($idsOf($callHelper('products')) === $expected([$pA, $pNull]), 'A-only: products = admitted A + legacy NULL', $idsOf($callHelper('products')));
$check($idsOf($callHelper('machines')) === $expected([$mA, $mNull]), 'A-only: machines = admitted A + legacy NULL', $idsOf($callHelper('machines')));

$actAs($userAB);
$check($idsOf($callHelper('products')) === $expected([$pA, $pB, $pNull]), 'A+B: products = admitted union + legacy NULL', $idsOf($callHelper('products')));
$check($idsOf($callHelper('machines')) === $expected([$mA, $mB, $mNull]), 'A+B: machines = admitted union + legacy NULL', $idsOf($callHelper('machines')));

$actAs($userNone);
$check($idsOf($callHelper('products')) === $expected([$pNull]), 'no membership: products fail closed to legacy NULL only', $idsOf($callHelper('products')));
$check($idsOf($callHelper('machines')) === $expected([$mNull]), 'no membership: machines fail closed to legacy NULL only', $idsOf($callHelper('machines')));

$actAs($userAB);
$allProductIds = $callHelper('products');
$allMachineIds = $callHelper('machines');
$check(!in_array($pInactive, $allProductIds, true) && !in_array($mInactive, $allMachineIds, true), 'inactive records remain excluded');

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Controllers/ProductionPlansController.php';
$callModuleHelper = static function (string $method): array {
    $ref = new ReflectionMethod(\Plugins\ProductionPlans\Controllers\ProductionPlansController::class, $method);
    $rows = $ref->invoke(null);
    return array_map(static fn (array $r): int => (int)$r['id'], is_array($rows) ? $rows : []);
};
$actAs($userA);
$check($idsOf($callModuleHelper('products')) === $expected([$pA, $pNull]), 'module controller: A-only products = admitted A + legacy NULL', $idsOf($callModuleHelper('products')));
$check($idsOf($callModuleHelper('machines')) === $expected([$mA, $mNull]), 'module controller: A-only machines = admitted A + legacy NULL', $idsOf($callModuleHelper('machines')));

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
$callEntryHelper = static function (string $method): array {
    $ref = new ReflectionMethod(\Plugins\ProductionEntries\Controllers\ProductionEntriesController::class, $method);
    $rows = $ref->invoke(null);
    return array_map(static fn (array $r): int => (int)$r['id'], is_array($rows) ? $rows : []);
};
$check($idsOf($callEntryHelper('products')) === $expected([$pA, $pNull]), 'production entries: A-only products = admitted A + legacy NULL', $idsOf($callEntryHelper('products')));
$check($idsOf($callEntryHelper('machines')) === $expected([$mA, $mNull]), 'production entries: A-only machines = admitted A + legacy NULL', $idsOf($callEntryHelper('machines')));
$actAs($userNone);
$check($idsOf($callEntryHelper('products')) === $expected([$pNull]) && $idsOf($callEntryHelper('machines')) === $expected([$mNull]),
    'production entries: no membership fails closed to legacy NULL only');
$entrySource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(substr_count($entrySource, 'self::machines()') >= 3 && substr_count($entrySource, 'self::products()') >= 2,
    'production entries: index/add/edit/report selector paths use corrected helpers');

$controllerSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$check(substr_count($controllerSource, 'self::machines()') >= 3 && substr_count($controllerSource, 'self::products()') >= 2,
    'index/add/edit selector paths all use the corrected helpers');

require_once APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Controllers/QCPlansController.php';
$callQcHelper = static function (string $method): array {
    $ref = new ReflectionMethod(\Plugins\QCPlans\Controllers\QCPlansController::class, $method);
    $rows = $ref->invoke(null);
    return is_array($rows) ? $rows : [];
};
$namesOf = static function (array $rows, string $key): string {
    $names = array_map(static fn (array $r): string => (string)($r[$key] ?? ''), $rows);
    sort($names);
    return implode('|', $names);
};

$rowIds = static function (array $rows): array {
    return array_map(static fn (array $r): int => (int)($r['id'] ?? 0), $rows);
};

$actAs($userA);
$check($idsOf($rowIds($callQcHelper('products'))) === $expected([$pA, $pNull]), 'qcplans: A-only products = admitted A + legacy NULL', $idsOf($rowIds($callQcHelper('products'))));
$check($namesOf($callQcHelper('dailyOrders'), 'customer_name') === 'OrgSel Customer Alpha', 'qcplans: A-only orders strictly admitted org (no NULL/orphan)', $namesOf($callQcHelper('dailyOrders'), 'customer_name'));
$check($idsOf($rowIds($callQcHelper('productionEntries'))) === $expected([$entryA]), 'qcplans: A-only entries strictly admitted org', $idsOf($rowIds($callQcHelper('productionEntries'))));

$actAs($userAB);
$check($namesOf($callQcHelper('dailyOrders'), 'customer_name') === 'OrgSel Customer Alpha|OrgSel Customer Beta', 'qcplans: A+B orders = admitted union only', $namesOf($callQcHelper('dailyOrders'), 'customer_name'));
$check($idsOf($rowIds($callQcHelper('productionEntries'))) === $expected([$entryA, $entryB]), 'qcplans: A+B entries = admitted union only', $idsOf($rowIds($callQcHelper('productionEntries'))));

$actAs($userNone);
$check($callQcHelper('dailyOrders') === [] && $callQcHelper('productionEntries') === [], 'qcplans: no membership fails closed (orders+entries empty)');
$check($idsOf($rowIds($callQcHelper('products'))) === $expected([$pNull]), 'qcplans: no membership products = legacy NULL only (documented policy)');

require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Controllers/DailyOrdersController.php';
$layoutDir = APP_ROOT . '/public/views/layouts';
if (!is_dir($layoutDir)) {
    mkdir($layoutDir, 0700, true);
}
file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");
$renderDailyIndex = static function (int $userId, array $get = []) use ($actAs): string {
    $actAs($userId);
    $_GET = $get;
    $view = new \App\Core\View(APP_ROOT . '/public/views');
    $view->addNamespace('DailyOrders', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Views');
    ob_start();
    try {
        \Plugins\DailyOrders\Controllers\DailyOrdersController::index($view);
    } catch (Throwable $e) {
        ob_end_clean();
        return 'RENDER_ERROR: ' . $e->getMessage();
    }
    return (string)ob_get_clean();
};
$callDailyProducts = static function (): array {
    $ref = new ReflectionMethod(\Plugins\DailyOrders\Controllers\DailyOrdersController::class, 'products');
    $rows = $ref->invoke(null);
    return array_map(static fn (array $r): int => (int)($r['id'] ?? 0), is_array($rows) ? $rows : []);
};

$actAs($userA);
$check($idsOf($callDailyProducts()) === $expected([$pA, $pNull]), 'dailyorders: A-only products = admitted A + legacy NULL', $idsOf($callDailyProducts()));
$indexA = $renderDailyIndex($userA);
$check(str_contains($indexA, 'OrgSel Customer Alpha'), 'dailyorders index: A user sees A customer', substr($indexA, 0, 120));
$check(!str_contains($indexA, 'OrgSel Customer Beta') && !str_contains($indexA, 'OrgSel Customer Legacy') && !str_contains($indexA, 'OrgSel Customer Orphan'),
    'dailyorders index: foreign/NULL-owned/orphan customers absent for A user');

$actAs($userAB);
$indexAB = $renderDailyIndex($userAB);
$check(str_contains($indexAB, 'OrgSel Customer Alpha') && str_contains($indexAB, 'OrgSel Customer Beta')
    && !str_contains($indexAB, 'OrgSel Customer Legacy') && !str_contains($indexAB, 'OrgSel Customer Orphan'),
    'dailyorders index: A+B sees admitted union only (strict, no NULL/orphan)');

$indexNone = $renderDailyIndex($userNone);
$check(!str_contains($indexNone, 'OrgSel Customer'), 'dailyorders index: no membership yields zero customer records');

$indexSearch = $renderDailyIndex($userA, ['q' => 'Beta']);
$check(!str_contains($indexSearch, 'OrgSel Customer Beta'), 'dailyorders search cannot recover foreign customer identity');

$admittedOrder = static function (int $orderId) use ($actAs): ?array {
    $ref = new ReflectionMethod(\Plugins\DailyOrders\Controllers\DailyOrdersController::class, 'admittedDailyOrder');
    $row = $ref->invoke(null, $orderId);
    return is_array($row) ? $row : null;
};
$actAs($userA);
$check($admittedOrder($orderA) !== null, 'edit admission: A user admitted to own-org order');
$check($admittedOrder($orderB) === null, 'edit admission: foreign B order denied');
$check($admittedOrder($orderNull) === null, 'edit admission: NULL-owned product order denied');
$check($admittedOrder($orderOrphan) === null, 'edit admission: orphaned order denied');
$actAs($userNone);
$check($admittedOrder($orderA) === null, 'edit admission: no-membership denied fail-closed');

$spawnEditWorker = static function (int $userId, int $orderId): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'editworker', (string)$userId, (string)$orderId], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'out' => $out, 'err' => $err];
};
$deniedRender = $spawnEditWorker($userA, $orderB);
$check(!str_contains($deniedRender['out'], 'OrgSel Customer Beta'), 'editForm denial worker leaks no foreign customer data', substr($deniedRender['out'], 0, 120));
$allowedRender = $spawnEditWorker($userA, $orderA);
$check(str_contains($allowedRender['out'], 'OrgSel Customer Alpha'), 'editForm admitted worker renders own customer', substr($allowedRender['out'], 0, 120));

// PreOrders fixtures + read-surface cases.
$insertPreOrder = static function (int $productId, string $notes): int {
    DB::query(
        'INSERT INTO pre_orders (product_id, forecast_type, planning_priority, planned_qty, balance_qty, required_date, notes) VALUES (?,?,?,?,?,?,?)',
        [$productId, 'Forecast', 'Normal', 10, 10, date('Y-m-d'), $notes]
    );
    return (int)DB::conn()->insert_id;
};
$preA = $insertPreOrder($pA, 'OrgSel Pre Alpha Note');
$preB = $insertPreOrder($pB, 'OrgSel Pre Beta Note');
$preNull = $insertPreOrder($pNull, 'OrgSel Pre Legacy Note');
$preOrphan = $insertPreOrder(999999, 'OrgSel Pre Orphan Note');

require_once APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Controllers/PreOrdersController.php';
$callPreHelper = static function (string $method, array $args = []): mixed {
    $ref = new ReflectionMethod(\Plugins\PreOrders\Controllers\PreOrdersController::class, $method);
    return $ref->invoke(null, ...$args);
};
$renderPreIndex = static function (int $userId, array $get = []) use ($actAs): string {
    $actAs($userId);
    $_GET = $get;
    $view = new \App\Core\View(APP_ROOT . '/public/views');
    $view->addNamespace('PreOrders', APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Views');
    ob_start();
    try {
        \Plugins\PreOrders\Controllers\PreOrdersController::index($view);
    } catch (Throwable $e) {
        ob_end_clean();
        return 'RENDER_ERROR: ' . $e->getMessage();
    }
    return (string)ob_get_clean();
};

$actAs($userA);
$preProductsA = $callPreHelper('products');
$preProductIdsA = array_map(static fn (array $r): int => (int)$r['id'], is_array($preProductsA) ? $preProductsA : []);
$check($idsOf($preProductIdsA) === $expected([$pA, $pNull]), 'preorders: A-only products = admitted A + legacy NULL', $idsOf($preProductIdsA));
$check($callPreHelper('admittedPreOrder', [$preA]) !== null, 'preorders edit admission: A order admitted');
$check($callPreHelper('admittedPreOrder', [$preB]) === null, 'preorders edit admission: foreign B denied');
$check($callPreHelper('admittedPreOrder', [$preNull]) === null, 'preorders edit admission: NULL-owned denied (strict)');
$check($callPreHelper('admittedPreOrder', [$preOrphan]) === null, 'preorders edit admission: orphaned denied');

$indexPreA = $renderPreIndex($userA);
$check(str_contains($indexPreA, 'OrgSel Alpha Part') && !str_contains($indexPreA, 'OrgSel Beta Part')
    && !str_contains($indexPreA, 'OrgSel Legacy Part'),
    'preorders index: A user sees admitted only (foreign/NULL/orphan absent)', substr($indexPreA, 0, 120));

$spawnPreWorker = static function (int $userId, int $orderId): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'preeditworker', (string)$userId, (string)$orderId], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'out' => $out, 'err' => $err];
};
$preDenied = $spawnPreWorker($userA, $preB);
$check(!str_contains($preDenied['out'], 'OrgSel Pre Beta Note'), 'preorders editForm denial worker leaks no foreign notes', substr($preDenied['out'], 0, 120));
$preAllowed = $spawnPreWorker($userA, $preA);
$check(str_contains($preAllowed['out'], 'OrgSel Pre Alpha Note'), 'preorders editForm admitted worker renders own record', substr($preAllowed['out'], 0, 120));

$actAs($userNone);
$indexPreNone = $renderPreIndex($userNone);
$check(!str_contains($indexPreNone, 'OrgSel Alpha Part') && !str_contains($indexPreNone, 'OrgSel Beta Part'), 'preorders index: no membership yields zero records');
$check($callPreHelper('admittedPreOrder', [$preA]) === null, 'preorders edit admission: no-membership denied fail-closed');

// QueueBoard fixtures + render cases.
$insertPlan = static function (int $machineId, int $productId, ?int $organizationId, float $qty, string $notes): int {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
        [date('Y-m-d'), $machineId, $productId, $organizationId, $qty, 'Planned', $notes]
    );
    return (int)DB::conn()->insert_id;
};
$planA = $insertPlan($mA, $pA, $orgA, 111.0, 'OrgSel Plan Alpha Note');
$planB = $insertPlan($mB, $pB, $orgB, 222.0, 'OrgSel Plan Beta Note');
$planNull = $insertPlan($mNull, $pNull, null, 333.0, 'OrgSel Plan Legacy Note');

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/Controllers/QueueBoardService.php';
$renderQueue = static function (int $userId, array $get = []): string {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $spec = base64_encode((string)json_encode($get));
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'queueworker', (string)$userId, $spec], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return 'RENDER_ERROR: spawn failed';
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    return $exit === 0 ? $out : 'RENDER_ERROR exit=' . $exit . ' ' . $err . ' ' . $out;
};
$plansBeforeQueue = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0);

$queueA = $renderQueue($userA);
preg_match_all('/OrgSel [A-Za-z ]+/', $queueA, $orgselMatches);
echo 'DIAG queueA OrgSel strings: ' . json_encode(array_values(array_unique($orgselMatches[0] ?? []))) . "\n";
$check(str_contains($queueA, 'OrgSel Alpha Part'), 'queueboard: A user sees admitted plan row', substr($queueA, 0, 120));
$check(!str_contains($queueA, 'OrgSel Beta Part') && !str_contains($queueA, 'OrgSel Plan Beta Note') && !str_contains($queueA, '222'),
    'queueboard: foreign B plan/notes/quantities absent for A user');
$check(str_contains($queueA, 'OrgSel Legacy Part'), 'queueboard: legacy NULL-owned plan preserved per index policy');

$queueAB = $renderQueue($userAB);
$check(str_contains($queueAB, 'OrgSel Beta Part'), 'queueboard: A+B sees admitted union');

$queueNone = $renderQueue($userNone);
$check(!str_contains($queueNone, 'OrgSel Alpha Part') && !str_contains($queueNone, 'OrgSel Beta Part'), 'queueboard: no membership sees no owned plans');
$check(str_contains($queueNone, 'OrgSel Legacy Part'), 'queueboard: no membership retains legacy NULL-owned rows only');

$queueForeignMachine = $renderQueue($userA, ['machine_id' => (string)$mB]);
$check(!str_contains($queueForeignMachine, 'OrgSel Beta Part') && !str_contains($queueForeignMachine, 'OrgSel Beta Machine'),
    'queueboard: foreign machine filter cannot bypass row admission');

$check((int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0) === $plansBeforeQueue,
    'queueboard renders mutate no plans');
$countsBefore['plans'] = $plansBeforeQueue;

// Order360 strict admission (service boundary + controller render).
require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Services/Order360Service.php';
$admittedOrder360 = static function (int $orderId): ?array {
    $ref = new ReflectionMethod(\Plugins\DailyOrders\Services\Order360Service::class, 'admittedOrder');
    $row = $ref->invoke(null, $orderId);
    return is_array($row) ? $row : null;
};
$build360 = static function (int $orderId): ?array {
    $payload = \Plugins\DailyOrders\Services\Order360Service::build($orderId);
    return is_array($payload) ? $payload : null;
};

$actAs($userA);
$check($admittedOrder360($orderA) !== null, 'order360 admission: A order admitted');
$check($admittedOrder360($orderB) === null, 'order360 admission: foreign B denied');
$check($admittedOrder360($orderNull) === null, 'order360 admission: NULL-owned denied (strict)');
$check($admittedOrder360($orderOrphan) === null, 'order360 admission: orphaned denied');
$check($build360($orderA) !== null, 'order360 build: admitted payload built');
$check($build360($orderB) === null, 'order360 build: direct service invocation denied for foreign');

$actAs($userNone);
$check($admittedOrder360($orderA) === null, 'order360 admission: no-membership denied fail-closed');
$check($build360($orderA) === null, 'order360 build: no-membership denied');

$spawn360 = static function (int $userId, int $orderId): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'order360worker', (string)$userId, (string)$orderId], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'out' => $out, 'err' => $err];
};
$denied360 = $spawn360($userA, $orderB);
$check(!str_contains($denied360['out'], 'OrgSel Customer Beta') && str_contains($denied360['out'], 'Daily order not found'),
    'order360 denial worker leaks no foreign customer data', substr($denied360['out'], 0, 140));
$allowed360 = $spawn360($userA, $orderA);
$check(str_contains($allowed360['out'], 'OrgSel Customer Alpha'), 'order360 admitted worker renders own customer', substr($allowed360['out'], 0, 140));

// QCPlans index interim foreign-owned exclusion (NULL policy undecided).
$insertQcPlan = static function (int $productId, float $qty, string $notes): int {
    DB::query(
        'INSERT INTO qc_plans (plan_date, required_date, product_id, planned_qty, estimated_time_minutes, priority, status, notes) VALUES (?,?,?,?,?,?,?,?)',
        [date('Y-m-d'), date('Y-m-d'), $productId, $qty, 30, 'Normal', 'Open', $notes]
    );
    return (int)DB::conn()->insert_id;
};
$qcPlanA = $insertQcPlan($pA, 111.0, 'OrgSel QC Alpha Note');
$qcPlanB = $insertQcPlan($pB, 222.0, 'OrgSel QC Beta Note');
$qcPlanNull = $insertQcPlan($pNull, 333.0, 'OrgSel QC Legacy Note');
$qcPlanOrphan = $insertQcPlan(999999, 444.0, 'OrgSel QC Orphan Note');
$qcPlansBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM qc_plans')['c'] ?? 0);

$renderQcIndex = static function (int $userId, array $get = []): string {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $spec = base64_encode((string)json_encode($get));
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'qcindexworker', (string)$userId, $spec], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return 'RENDER_ERROR: spawn failed';
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    return $exit === 0 ? $out : 'RENDER_ERROR exit=' . $exit . ' ' . $err . ' ' . $out;
};

$qcIndexA = $renderQcIndex($userA);
$check(str_contains($qcIndexA, 'OrgSel Alpha Part'), 'qcplans index: A user sees admitted plan row', substr($qcIndexA, 0, 140));
$check(!str_contains($qcIndexA, 'OrgSel Beta Part') && !str_contains($qcIndexA, '222'),
    'qcplans index: foreign/orphan plans absent for A user');
$check(str_contains($qcIndexA, 'OrgSel Legacy Part'), 'qcplans index: NULL-owned plan retains interim legacy visibility');

$qcIndexAB = $renderQcIndex($userAB);
$check(str_contains($qcIndexAB, 'OrgSel Beta Part'), 'qcplans index: A+B sees admitted union');

$qcIndexNone = $renderQcIndex($userNone);
$check(!str_contains($qcIndexNone, 'OrgSel Alpha Part') && !str_contains($qcIndexNone, 'OrgSel Beta Part')
    && str_contains($qcIndexNone, 'OrgSel Legacy Part'),
    'qcplans index: no membership sees no owned rows (legacy NULL only)');

$qcIndexFilter = $renderQcIndex($userA, ['status' => 'Open', 'priority' => 'Normal']);
$check(!str_contains($qcIndexFilter, 'OrgSel Beta Part'), 'qcplans index: status/priority filters cannot bypass admission');

$check((int)(DB::fetchOne('SELECT COUNT(*) AS c FROM qc_plans')['c'] ?? 0) === $qcPlansBefore,
    'qcplans index renders mutate no QC plans');

$qcSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Controllers/QCPlansController.php');
$check(substr_count($qcSource, 'indexOrganizationPredicate') >= 3,
    'qcplans: index and PDF-source queries both use the organization predicate');

$countsAfter = [
    'products' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM products')['c'] ?? 0),
    'machines' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM machines')['c'] ?? 0),
    'plans' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0),
    'orders' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM daily_orders')['c'] ?? 0),
    'entries' => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_entries')['c'] ?? 0),
];
$check($countsBefore === $countsAfter, 'selector reads mutate no business records', json_encode([$countsBefore, $countsAfter]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
