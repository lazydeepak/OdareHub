<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the additive stock
 * location foundation (Pass 457 slice 1, OH-MFG-INVENTORY-MUTATION-01):
 *  - ensureSchema adds stock_locations + nullable location_id without
 *    rewriting historical rows (they stay in the Unlocated bucket);
 *  - LedgerMutationService located postings validate product/location/
 *    actor organization alignment and fail closed otherwise;
 *  - per-location balances (incl. Unlocated) reconcile to product total;
 *  - unlocated callers remain fully compatible.
 * Disposable database only; no persistent database is touched.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger location foundation authorization unavailable: {$e->getMessage()}\n";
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
use Plugins\Ledger\Services\LedgerMutationService;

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

// Products schema via fixture copy (exclude 007 like governed probes).
$productsFixture = APP_ROOT . '/storage/loc-products-' . bin2hex(random_bytes(4));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
// Ledger pre-location schema only (001+002): historical rows exist before 003.
foreach (['001_stock_ledger_entries.sql', '002_ledger_unique_source.sql'] as $migrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/' . $migrationFile)))) as $statement) {
        DB::query($statement);
    }
}

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['LA-' . $suffix, 'Location Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['LB-' . $suffix, 'Location Org B']);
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
$actorA = $makeUser('loc-a', $orgA);
$actorB = $makeUser('loc-b', $orgB);

DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgA, 'Location Owned Part', 'LOP-' . $suffix]);
$productOwned = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (NULL, ?, ?, 1, 60)', ['Location Legacy Part', 'LLP-' . $suffix]);
$productLegacy = (int)DB::conn()->insert_id;

// Historical (pre-location) row: inserted before ensureSchema adds the column.
DB::query(
    "INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'IN', 10, 10, 'HIST-1', 'Ledger', 9001, 'historical')",
    [$productOwned]
);
$historicalId = (int)DB::conn()->insert_id;

\Plugins\Ledger\LedgerMaintenance::ensureSchema();
$check(DB::fetchOne("SHOW TABLES LIKE 'stock_locations'") !== null, 'ensureSchema creates stock_locations');
$check(DB::fetchOne("SHOW COLUMNS FROM stock_ledger_entries LIKE 'location_id'") !== null, 'ensureSchema adds nullable location_id');
$hist = DB::fetchOne('SELECT location_id, qty_delta FROM stock_ledger_entries WHERE id=?', [$historicalId]);
$check(array_key_exists('location_id', $hist) && $hist['location_id'] === null && abs((float)($hist['qty_delta'] ?? 0) - 10.0) < 0.001, 'historical row preserved with NULL location (Unlocated bucket)');

DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'WH1-A1', 'Main Aisle A1', 'bin']);
$locA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgB, 'WH1-B1', 'Foreign Aisle', 'bin']);
$locB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 0)', [$orgA, 'WH1-OFF', 'Inactive Aisle', 'bin']);
$locInactive = (int)DB::conn()->insert_id;

$post = static fn (int $productId, float $qty, int $sourceId, ?int $loc, ?array $actor): array => LedgerMutationService::post(
    $productId, 'IN', $qty, 'LOC-' . $sourceId, 'Ledger', $sourceId, 'location probe', null, false, null, null, null, null, null, null, false, $loc, $actor
);

// Valid located posting by member actor.
$result = $post($productOwned, 5.0, 9101, $locA, $actorA);
$row = DB::fetchOne('SELECT location_id, qty_delta, balance_after FROM stock_ledger_entries WHERE id=?', [(int)$result['ledger_id']]);
$check(($result['posted'] ?? false) === true && (int)($row['location_id'] ?? 0) === $locA && abs((float)($row['balance_after'] ?? 0) - 15.0) < 0.001, 'valid located posting persists with location and correct balance');

// Unlocated posting remains compatible.
$result2 = $post($productOwned, 2.0, 9102, null, $actorA);
$row2 = DB::fetchOne('SELECT location_id FROM stock_ledger_entries WHERE id=?', [(int)$result2['ledger_id']]);
$check(($result2['posted'] ?? false) === true && array_key_exists('location_id', $row2) && $row2['location_id'] === null, 'unlocated posting remains compatible (NULL bucket)');

// Foreign-org location for owned product is denied, no row written.
$before = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_id=9103')['c'] ?? 0);
$check($throwsContaining(static fn () => $post($productOwned, 1.0, 9103, $locB, $actorA), 'organization does not match'), 'foreign-org location denied for owned product');
$check((int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_id=9103')['c'] ?? 0) === $before, 'denied foreign-location posting wrote no row');

// Non-member actor with both tokens-equivalent context is denied by org admission.
$check($throwsContaining(static fn () => $post($productOwned, 1.0, 9104, $locA, $actorB), 'organization scope denied'), 'non-member actor denied for located posting');

// Legacy NULL-org product cannot acquire a named location.
$check($throwsContaining(static fn () => $post($productLegacy, 1.0, 9105, $locA, $actorA), 'organization-owned product'), 'legacy NULL-org product denied named location');

// Missing / inactive location denied.
$check($throwsContaining(static fn () => $post($productOwned, 1.0, 9106, $locInactive, $actorA), 'not found or inactive'), 'inactive location denied');
$check($throwsContaining(static fn () => $post($productOwned, 1.0, 9107, 999999, $actorA), 'not found or inactive'), 'missing location denied');

// Per-location balances (incl. Unlocated) reconcile exactly to product total.
$byLocation = \Plugins\Ledger\LedgerMaintenance::balancesByLocation($productOwned);
$byLocMap = [];
foreach ($byLocation as $entry) {
    $byLocMap[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
}
$total = (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS t FROM stock_ledger_entries WHERE product_id=?', [$productOwned])['t'] ?? 0);
$sumByLoc = array_sum($byLocMap);
$check(abs($sumByLoc - $total) < 0.001 && abs(($byLocMap['NULL'] ?? -1) - 12.0) < 0.001 && abs(($byLocMap[(string)$locA] ?? -1) - 5.0) < 0.001,
    'per-location balances incl. Unlocated reconcile to product total', json_encode([$byLocMap, $total]));

// Replay with a DIFFERENT valid location cannot move stock or duplicate: identity replay wins.
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'WH1-A2', 'Main Aisle A2', 'bin']);
$locA2 = (int)DB::conn()->insert_id;
$firstPost = $post($productOwned, 4.0, 9201, $locA, $actorA);
$replay = $post($productOwned, 4.0, 9201, $locA2, $actorA);
$identityRows = DB::fetchAll('SELECT id, location_id FROM stock_ledger_entries WHERE source_module=? AND source_id=9201', ['Ledger']);
$check(($firstPost['posted'] ?? false) === true && ($replay['replayed'] ?? false) === true && count($identityRows) === 1 && (int)($identityRows[0]['location_id'] ?? 0) === $locA,
    'replay with different location replays original row (no silent move, no duplicate)', json_encode([$firstPost, $replay, $identityRows]));

// Existing caller compatibility: controller postEntry without a location posts unlocated.
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php';
\Plugins\Ledger\Controllers\LedgerController::postEntry($productOwned, 'IN', 3.0, 'EXIST-1', 'Ledger', null, 'existing caller compat');
$compatRow = DB::fetchOne("SELECT location_id FROM stock_ledger_entries WHERE reference_no='EXIST-1' LIMIT 1");
$afterCompat = \Plugins\Ledger\LedgerMaintenance::balancesByLocation($productOwned);
$compatTotal = 0.0;
foreach ($afterCompat as $entry) { $compatTotal += (float)$entry['balance']; }
$dbTotal = (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS t FROM stock_ledger_entries WHERE product_id=?', [$productOwned])['t'] ?? 0);
$check(array_key_exists('location_id', $compatRow) && $compatRow['location_id'] === null && abs($compatTotal - $dbTotal) < 0.001,
    'existing unlocated caller remains compatible and per-location sums still reconcile to product total', json_encode([$compatRow, $afterCompat, $dbTotal]));

// Location-master management through the existing admin controller surface.
\Plugins\Ledger\Controllers\LedgerController::createLocation(['organization_id' => $orgB, 'code' => 'WH1-B2', 'name' => 'Foreign Aisle 2', 'location_type' => 'zone']);
$createdLoc = DB::fetchOne("SELECT id FROM stock_locations WHERE organization_id=? AND code='WH1-B2'", [$orgB]);
$check(is_array($createdLoc), 'admin createLocation persists org-scoped location');
$_SESSION = [];
\Plugins\Ledger\Controllers\LedgerController::createLocation(['organization_id' => $orgB, 'code' => 'WH1-B2', 'name' => 'Duplicate', 'location_type' => 'bin']);
$dupCount = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_locations WHERE organization_id=? AND code='WH1-B2'", [$orgB])['c'] ?? 0);
$check($dupCount === 1, 'duplicate location code per organization rejected (single row retained)');
$_SESSION = [];
\Plugins\Ledger\Controllers\LedgerController::createLocation(['organization_id' => 999999, 'code' => 'WH1-X', 'name' => 'Nowhere', 'location_type' => 'bin']);
$check(DB::fetchOne("SELECT id FROM stock_locations WHERE code='WH1-X'") === null, 'location create for unknown organization rejected');
\Plugins\Ledger\Controllers\LedgerController::setLocationActive((int)$createdLoc['id'], false);
$afterToggle = DB::fetchOne('SELECT is_active FROM stock_locations WHERE id=?', [(int)$createdLoc['id']]);
$check((int)($afterToggle['is_active'] ?? 1) === 0, 'admin deactivate toggles location inactive');

// Structural: manual entry path threads location + actor into the mutation service.
$controllerSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php');
$check(str_contains($controllerSrc, "location_id") && str_contains($controllerSrc, 'Auth::user()'), 'manual Ledger create threads location and authenticated actor');
$addView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Views/add.php');
$check(str_contains($addView, 'name="location_id"'), 'manual entry form offers optional location select');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
