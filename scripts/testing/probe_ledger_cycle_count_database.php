<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for slice-1 cycle counting
 * (Pass 464, OH-MFG-INVENTORY-MUTATION-01): frozen expected snapshot with
 * per-line ledger watermarks, capture/review/approve/post state machine
 * with maker separation, stale-count rejection, idempotent per-line
 * ADJUST posting, and the explicit Unlocated bucket. Disposable only.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger cycle count authorization unavailable: {$e->getMessage()}\n";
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
require_once APP_ROOT . '/plugins/Base/Services/UserPathClassificationService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserAccessDefaultsService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserScopeResolutionService.php';
require_once APP_ROOT . '/plugins/Base/Services/SuitePermissionTemplateService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserLifecycleWriteService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserSurfaceOverrideService.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Plugins\Ledger\Services\LedgerMutationService;
use Plugins\Ledger\Services\StockCountService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$throwsContaining = static function (callable $fn, string $needle): bool {
    try {
        $fn();
    } catch (Throwable $e) {
        return str_contains($e->getMessage(), $needle);
    }
    return false;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');

$productsFixture = APP_ROOT . '/storage/cc-products-' . bin2hex(random_bytes(4));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
\Plugins\Ledger\LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['CA-' . $suffix, 'Count Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['CB-' . $suffix, 'Count Org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $name, int $orgId) use ($suffix): array {
    DB::query(
        "INSERT INTO users (email, password_hash, display_name, username, role, authority_role, role_tier, account_status) VALUES (?, 'x', ?, ?, 'Operator', 'app_user', 'editor', 'active')",
        ["{$name}-{$suffix}@example.test", $name, $name]
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query("INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?, ?, 'active', NOW())", [$userId, $orgId]);
    return DB::fetchOne('SELECT * FROM users WHERE id=?', [$userId]);
};
$maker = $makeUser('cc-maker', $orgA);
$approver = $makeUser('cc-approver', $orgA);
$foreign = $makeUser('cc-foreign', $orgB);

DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgA, 'Count Part One', 'CP1-' . $suffix]);
$product1 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgA, 'Count Part Two', 'CP2-' . $suffix]);
$product2 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'CC-A1', 'Count Aisle', 'bin']);
$locA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgB, 'CC-B1', 'Foreign Aisle', 'bin']);
$locB = (int)DB::conn()->insert_id;

// Seed balances: P1 @locA +10, P1 unlocated +4; P2 @locA +7.
LedgerMutationService::post($product1, 'IN', 10.0, 'SEED-1', 'Ledger', 7001, 'seed located', null, false, null, null, null, null, null, null, false, $locA, $maker);
LedgerMutationService::post($product1, 'IN', 4.0, 'SEED-2', 'Ledger', 7002, 'seed unlocated', null, false, null, null, null, null, null, null, false, null, $maker);
LedgerMutationService::post($product2, 'IN', 7.0, 'SEED-3', 'Ledger', 7003, 'seed p2 located', null, false, null, null, null, null, null, null, false, $locA, $maker);

$adjustmentsFor = static fn (int $countId): array => DB::fetchAll(
    "SELECT * FROM stock_ledger_entries WHERE source_module='StockCounts' AND source_id IN (SELECT id FROM stock_count_lines WHERE count_id=?) ORDER BY id ASC",
    [$countId]
) ?: [];
$statusOf = static fn (int $countId): string => (string)(DB::fetchOne('SELECT status FROM stock_counts WHERE id=?', [$countId])['status'] ?? '');

// 1) Happy path: create -> start (frozen expected) -> capture -> submit -> approve (maker denied) -> post by maker denied -> post by approver posts variance exactly once.
$count1 = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA, 'reference_no' => 'CC-HAPPY'], $maker);
StockCountService::startCount($count1, $maker);
$lines1 = DB::fetchAll('SELECT * FROM stock_count_lines WHERE count_id=? ORDER BY product_id ASC', [$count1]) ?: [];
$expectedByProduct = [];
foreach ($lines1 as $line) {
    $expectedByProduct[(int)$line['product_id']] = (float)$line['expected_qty'];
}
$check(abs(($expectedByProduct[$product1] ?? -1) - 10.0) < 0.001 && abs(($expectedByProduct[$product2] ?? -1) - 7.0) < 0.001 && $statusOf($count1) === 'counting',
    'start freezes expected quantities per scoped product (located balances only)', json_encode($expectedByProduct));
StockCountService::captureLine($count1, $product1, 8.0, $maker);
StockCountService::captureLine($count1, $product2, 7.0, $maker);
StockCountService::submitForReview($count1, $maker);
$check($statusOf($count1) === 'review', 'submit moves count to review');
$check($throwsContaining(static fn () => StockCountService::approve($count1, $maker), 'cannot approve their own count') && $statusOf($count1) === 'review',
    'maker self-approval denied without writes');
StockCountService::approve($count1, $approver);
$check($statusOf($count1) === 'approved', 'separate approver approves the count');
$check($throwsContaining(static fn () => StockCountService::postCount($count1, $maker), 'cannot post their own count'), 'maker posting denied even after approval');
$postResult = StockCountService::postCount($count1, $approver);
$adj1 = $adjustmentsFor($count1);
$locBalanceP1 = null;
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($product1) as $entry) {
    if ($entry['location_id'] === $locA) {
        $locBalanceP1 = $entry['balance'];
    }
}
$check(($postResult['posted'] ?? false) === true && ($postResult['adjustments'] ?? -1) === 1 && count($adj1) === 1
    && abs((float)($adj1[0]['qty_delta'] ?? 0) + 2.0) < 0.001 && (int)($adj1[0]['location_id'] ?? 0) === $locA
    && abs(($locBalanceP1 ?? -1) - 8.0) < 0.001 && $statusOf($count1) === 'posted',
    'approved posting adjusts only the varied line to the counted quantity (zero-variance line posts nothing)', json_encode([$postResult, $adj1, $locBalanceP1]));

// 2) Replay: re-posting a posted count is a no-op (no duplicate adjustments).
$replay = StockCountService::postCount($count1, $approver);
$check(($replay['replayed'] ?? false) === true && count($adjustmentsFor($count1)) === 1, 'replayed posting duplicates no adjustment');

// 3) Stale count: movement after snapshot invalidates posting atomically.
$count2 = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA], $maker);
StockCountService::startCount($count2, $maker);
StockCountService::captureLine($count2, $product1, 20.0, $maker);
StockCountService::captureLine($count2, $product2, 7.0, $maker);
LedgerMutationService::post($product1, 'IN', 1.0, 'STALE-MOVE', 'Ledger', 7004, 'intervening movement', null, false, null, null, null, null, null, null, false, $locA, $maker);
StockCountService::submitForReview($count2, $maker);
StockCountService::approve($count2, $approver);
$check($throwsContaining(static fn () => StockCountService::postCount($count2, $approver), 'Stale stock count') && $adjustmentsFor($count2) === [] && $statusOf($count2) === 'approved',
    'stale count rejected at posting with zero adjustment writes');

// 4) Foreign-org actor cannot create/start counts for org A.
$check($throwsContaining(static fn () => StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA], $foreign), 'organization scope denied'), 'foreign-org actor count creation denied');
$countForeign = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA], $maker);
$check($throwsContaining(static fn () => StockCountService::startCount($countForeign, $foreign), 'organization scope denied'), 'foreign-org actor count start denied');

// 5) Unlocated bucket count: NULL-scope count adjusts only unlocated stock.
$countNull = StockCountService::createCount(['organization_id' => $orgA], $maker);
StockCountService::startCount($countNull, $maker);
$nullLines = DB::fetchAll('SELECT * FROM stock_count_lines WHERE count_id=? ORDER BY product_id ASC', [$countNull]) ?: [];
$nullExpected = [];
foreach ($nullLines as $line) {
    $nullExpected[(int)$line['product_id']] = (float)$line['expected_qty'];
}
StockCountService::captureLine($countNull, $product1, 2.0, $maker);
StockCountService::captureLine($countNull, $product2, 0.0, $maker);
StockCountService::submitForReview($countNull, $maker);
StockCountService::approve($countNull, $approver);
StockCountService::postCount($countNull, $approver);
$nullAdjustments = $adjustmentsFor($countNull);
$nullBucketBalance = null;
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($product1) as $entry) {
    if ($entry['location_id'] === null) {
        $nullBucketBalance = $entry['balance'];
    }
}
$check(abs(($nullExpected[$product1] ?? -1) - 4.0) < 0.001 && count($nullAdjustments) === 1
    && array_key_exists('location_id', $nullAdjustments[0]) && $nullAdjustments[0]['location_id'] === null
    && abs((float)($nullAdjustments[0]['qty_delta'] ?? 0) + 2.0) < 0.001 && abs(($nullBucketBalance ?? -1) - 2.0) < 0.001,
    'unlocated-bucket count freezes, adjusts NULL bucket only, located stock untouched', json_encode([$nullExpected, $nullAdjustments, $nullBucketBalance]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
