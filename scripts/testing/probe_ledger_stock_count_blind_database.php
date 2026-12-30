<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for admin-only blind stock
 * counting (Pass 492, OH-MFG-STOCK-COUNT-BLIND-01): immutable blind mode
 * persisted at creation, creator-only capture on blind counts, frozen
 * expected snapshot integrity, and unchanged visible/maker/stale/posting
 * semantics. Disposable database only. (View redaction is qualified by
 * the authenticated HTTP browser checks recorded in the brief.)
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger blind count authorization unavailable: {$e->getMessage()}\n";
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
use App\Services\AppSchemaSyncService;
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

$productsFixture = APP_ROOT . '/storage/blind-products-' . bin2hex(random_bytes(4));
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
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['BA-' . $suffix, 'Blind Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['BB-' . $suffix, 'Blind Org B']);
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
$creator = $makeUser('blind-creator', $orgA);
$approver = $makeUser('blind-approver', $orgA);
$foreign = $makeUser('blind-foreign', $orgB);

DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgA, 'Blind Part', 'BL1-' . $suffix]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'BL-A1', 'Blind Aisle', 'bin']);
$locA = (int)DB::conn()->insert_id;
LedgerMutationService::post($productId, 'IN', 37.0, 'BLIND-SEED', 'Ledger', 9501, 'seed located', null, false, null, null, null, null, null, null, false, $locA, $creator);

$lineOf = static function (int $countId) use ($productId): ?array {
    return DB::fetchOne('SELECT * FROM stock_count_lines WHERE count_id=? AND product_id=? LIMIT 1', [$countId, $productId]);
};
$statusOf = static fn (int $countId): string => (string)(DB::fetchOne('SELECT status FROM stock_counts WHERE id=?', [$countId])['status'] ?? '');
$locBalance = static function () use ($productId, $locA): float {
    foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($productId) as $entry) {
        if ($entry['location_id'] === $locA) {
            return $entry['balance'];
        }
    }
    return -999.0;
};

// 1) Migration 009 executes through the governed additive checker (column
// already present from ensureSchema -> duplicate-column is ignorable).
$mig009Ok = true;
try {
    AppSchemaSyncService::runMigrationSql('manufacturing.ledger', '009_stock_count_blind.sql', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/009_stock_count_blind.sql'));
} catch (Throwable) {
    $mig009Ok = false;
}
$legacyIsBlind = DB::fetchOne("SHOW COLUMNS FROM stock_counts LIKE 'is_blind'");
$check($mig009Ok && is_array($legacyIsBlind), 'migration 009 executes via governed additive checker; is_blind column present');

// 2) Visible default unchanged: no is_blind input -> 0 persisted; non-creator capture still allowed.
$visibleCount = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA], $creator);
$visibleRow = DB::fetchOne('SELECT is_blind FROM stock_counts WHERE id=?', [$visibleCount]);
StockCountService::startCount($visibleCount, $creator);
StockCountService::captureLine($visibleCount, $productId, 37.0, $approver);
$vLine = $lineOf($visibleCount);
$check((int)($visibleRow['is_blind'] ?? -1) === 0 && abs((float)($vLine['counted_qty'] ?? -1) - 37.0) < 0.001 && abs((float)($vLine['expected_qty'] ?? -1) - 37.0) < 0.001,
    'visible default preserved: is_blind=0 persisted, non-creator capture still allowed');
StockCountService::cancel($visibleCount, $creator);

// 3) Blind creation persists mode; creator capture OK; snapshot frozen.
$blindCount = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA, 'is_blind' => '1'], $creator);
$blindRow = DB::fetchOne('SELECT is_blind, created_by FROM stock_counts WHERE id=?', [$blindCount]);
StockCountService::startCount($blindCount, $creator);
StockCountService::captureLine($blindCount, $productId, 35.0, $creator);
$bLine = $lineOf($blindCount);
$check((int)($blindRow['is_blind'] ?? -1) === 1 && abs((float)($bLine['counted_qty'] ?? -1) - 35.0) < 0.001 && abs((float)($bLine['expected_qty'] ?? -1) - 37.0) < 0.001,
    'blind mode persisted at creation; creator capture accepted with frozen expected snapshot');
$check($statusOf($blindCount) === 'counting', 'blind count in counting state after creator capture');

// 4) Non-creator capture on blind denied with zero changes.
$nonCreatorThrew = $throwsContaining(static fn () => StockCountService::captureLine($blindCount, $productId, 1.0, $approver), 'Only the count creator');
$bLineAfter = $lineOf($blindCount);
$check($nonCreatorThrew && abs((float)($bLineAfter['counted_qty'] ?? -1) - 35.0) < 0.001 && abs((float)($bLineAfter['expected_qty'] ?? -1) - 37.0) < 0.001,
    'non-creator capture on blind count denied; counted and expected unchanged');

// 5) Cross-org capture denied before any change.
$foreignThrew = $throwsContaining(static fn () => StockCountService::captureLine($blindCount, $productId, 1.0, $foreign), 'organization scope denied');
$check($foreignThrew && abs((float)($lineOf($blindCount)['counted_qty'] ?? -1) - 35.0) < 0.001, 'cross-org capture on blind count denied with zero changes');

// 6) Maker separation + posting preserved on blind count.
StockCountService::submitForReview($blindCount, $creator);
$selfApproveThrew = $throwsContaining(static fn () => StockCountService::approve($blindCount, $creator), 'cannot approve their own count');
StockCountService::approve($blindCount, $approver);
$makerPostThrew = $throwsContaining(static fn () => StockCountService::postCount($blindCount, $creator), 'cannot post their own count');
$blindPost = StockCountService::postCount($blindCount, $approver);
$check($selfApproveThrew && $makerPostThrew && ($blindPost['posted'] ?? false) === true && abs($locBalance() - 35.0) < 0.001 && $statusOf($blindCount) === 'posted',
    'blind posting: maker denials preserved, approver posts exactly to counted quantity', json_encode($blindPost));

// 7) Reject -> recount stays blind for creator; non-creator capture still denied; cancel terminal.
$blind2 = StockCountService::createCount(['organization_id' => $orgA, 'location_id' => $locA, 'is_blind' => 1], $creator);
StockCountService::startCount($blind2, $creator);
StockCountService::captureLine($blind2, $productId, 34.0, $creator);
StockCountService::submitForReview($blind2, $creator);
StockCountService::reject($blind2, $approver, 'recount please');
$recountBlind = $statusOf($blind2) === 'counting' && (int)(DB::fetchOne('SELECT is_blind FROM stock_counts WHERE id=?', [$blind2])['is_blind'] ?? -1) === 1;
StockCountService::captureLine($blind2, $productId, 35.0, $creator);
$recountDenied = $throwsContaining(static fn () => StockCountService::captureLine($blind2, $productId, 1.0, $approver), 'Only the count creator');
StockCountService::cancel($blind2, $creator);
$check($recountBlind && $recountDenied && abs((float)($lineOf($blind2)['counted_qty'] ?? -1) - 35.0) < 0.001 && $statusOf($blind2) === 'cancelled',
    'rejected blind count returns to counting blind; creator recounts, non-creator still denied, cancel terminal');

// Structural: controller redaction + view checkbox present.
$controllerSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php');
$check(str_contains($controllerSrc, 'expected_redacted') && str_contains($controllerSrc, "unset(\$lines[\$lineIndex]['snapshot_ledger_max_id'])"), 'controller redacts expected and watermark server-side for blind payloads');
$viewSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Views/counts.php');
$check(str_contains($viewSrc, 'name="is_blind"') && str_contains($viewSrc, 'expected_redacted'), 'view has blind creation checkbox and redacted expected/variance rendering');

// Structural (Pass 493): countsPage enforces organization admission before
// loading detail/list data.
$check(str_contains($controllerSrc, 'admittedOrgIds') && str_contains($controllerSrc, 'detailDenied') && str_contains($controllerSrc, 'Stock count not available.'), 'countsPage scopes list and detail by admitted active memberships with generic denial');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
