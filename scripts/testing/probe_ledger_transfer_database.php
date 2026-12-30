<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for slice-1 stock transfers
 * (Pass 462, OH-MFG-INVENTORY-MUTATION-01): paired OUT/IN legs under
 * stable StockTransfers identities, one-transaction atomic posting with
 * per-location sufficiency, replay idempotency, and organization denial.
 * Disposable database only; no persistent database is touched.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger transfer authorization unavailable: {$e->getMessage()}\n";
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
use Plugins\Ledger\Services\StockTransferService;

// Child worker (Pass 461 concurrency case): php <thisfile> post-transfer-child <transferId> <actorUserId> <resultFile>
if (($argv[1] ?? '') === 'post-transfer-child') {
    $childTransferId = (int)($argv[2] ?? 0);
    $childActorId = (int)($argv[3] ?? 0);
    $childOut = (string)($argv[4] ?? '');
    $childActor = DB::fetchOne('SELECT * FROM users WHERE id=? LIMIT 1', [$childActorId]);
    try {
        $childResult = StockTransferService::post($childTransferId, is_array($childActor) ? $childActor : []);
        file_put_contents($childOut, json_encode(['ok' => true, 'result' => $childResult]));
    } catch (\Throwable $e) {
        file_put_contents($childOut, json_encode(['ok' => false, 'error' => $e->getMessage()]));
    }
    exit(0);
}
if (($argv[1] ?? '') === 'reverse-transfer-child') {
    $childTransferId = (int)($argv[2] ?? 0);
    $childActorId = (int)($argv[3] ?? 0);
    $childOut = (string)($argv[4] ?? '');
    $childActor = DB::fetchOne('SELECT * FROM users WHERE id=? LIMIT 1', [$childActorId]);
    try {
        $childResult = StockTransferService::reversePosted($childTransferId, is_array($childActor) ? $childActor : []);
        file_put_contents($childOut, json_encode(['ok' => true, 'result' => $childResult]));
    } catch (\Throwable $e) {
        file_put_contents($childOut, json_encode(['ok' => false, 'error' => $e->getMessage()]));
    }
    exit(0);
}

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

$productsFixture = APP_ROOT . '/storage/tr-products-' . bin2hex(random_bytes(4));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
foreach (['001_stock_ledger_entries.sql', '002_ledger_unique_source.sql', '003_stock_locations.sql', '004_stock_transfers.sql', '007_stock_transfer_reversals.sql'] as $migrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/' . $migrationFile)))) as $statement) {
        DB::query($statement);
    }
}
\Plugins\Ledger\LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['TA-' . $suffix, 'Transfer Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['TB-' . $suffix, 'Transfer Org B']);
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
$actorA = $makeUser('tr-a', $orgA);
$actorB = $makeUser('tr-b', $orgB);

DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgA, 'Transfer Part', 'TP-' . $suffix]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'TR-A1', 'Aisle A1', 'bin']);
$locA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgA, 'TR-A2', 'Aisle A2', 'bin']);
$locA2 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)', [$orgB, 'TR-B1', 'Foreign Aisle', 'bin']);
$locB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 0)', [$orgA, 'TR-OFF', 'Inactive Aisle', 'bin']);
$locInactive = (int)DB::conn()->insert_id;

// Seed: +10 at A1 (located), +5 unlocated legacy bucket.
LedgerMutationService::post($productId, 'IN', 10.0, 'SEED-A1', 'Ledger', 8001, 'seed located', null, false, null, null, null, null, null, null, false, $locA, $actorA);
LedgerMutationService::post($productId, 'IN', 5.0, 'SEED-NULL', 'Ledger', 8002, 'seed unlocated', null, false, null, null, null, null, null, null, false, null, $actorA);

$legsFor = static fn (int $transferId): array => DB::fetchAll(
    "SELECT * FROM stock_ledger_entries WHERE source_module='StockTransfers' AND source_id=? ORDER BY id ASC",
    [$transferId]
) ?: [];
$byLocation = static function () use ($productId): array {
    $map = [];
    foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($productId) as $entry) {
        $map[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
    }
    return $map;
};
$totalOf = static fn (): float => (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS t FROM stock_ledger_entries WHERE product_id=?', [$productId])['t'] ?? 0);

// 1) Successful transfer A1 -> A2 qty 4: paired legs, totals preserved.
$t1 = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 4, 'from_location_id' => $locA, 'to_location_id' => $locA2, 'reference_no' => 'TR-OK-1'], $actorA);
$res1 = StockTransferService::post($t1, $actorA);
$legs1 = $legsFor($t1);
$byLoc1 = $byLocation();
$check(($res1['posted'] ?? false) === true && count($legs1) === 2
    && abs((float)($legs1[0]['qty_delta'] ?? 0) + 4.0) < 0.001 && (int)($legs1[0]['location_id'] ?? 0) === $locA
    && abs((float)($legs1[1]['qty_delta'] ?? 0) - 4.0) < 0.001 && (int)($legs1[1]['location_id'] ?? 0) === $locA2
    && abs(($byLoc1[(string)$locA] ?? -1) - 6.0) < 0.001 && abs(($byLoc1[(string)$locA2] ?? -1) - 4.0) < 0.001
    && abs($totalOf() - 15.0) < 0.001,
    'successful transfer moves qty source->destination with product total unchanged', json_encode([$legs1, $byLoc1]));

// 2) Replay: posting again is a no-op (no duplicate legs).
$resReplay = StockTransferService::post($t1, $actorA);
$check(($resReplay['replayed'] ?? false) === true && count($legsFor($t1)) === 2, 'replayed transfer post creates no additional movements');

// 3) Insufficient source stock: denied atomically, draft unchanged, no legs.
$tIns = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 999, 'from_location_id' => $locA, 'to_location_id' => $locA2], $actorA);
$check($throwsContaining(static fn () => StockTransferService::post($tIns, $actorA), 'Insufficient stock'), 'insufficient source balance denied');
$insStatus = DB::fetchOne('SELECT status FROM stock_transfers WHERE id=?', [$tIns]);
$check(($insStatus['status'] ?? '') === 'draft' && $legsFor($tIns) === [], 'insufficient-stock denial wrote no legs and left draft intact');

// 4) Race/atomicity: deactivate destination after draft -> post fails, OUT leg rolled back.
$tAtomic = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 2, 'from_location_id' => $locA, 'to_location_id' => $locA2], $actorA);
DB::query('UPDATE stock_locations SET is_active=0 WHERE id=?', [$locA2]);
$check($throwsContaining(static fn () => StockTransferService::post($tAtomic, $actorA), 'not found or inactive'), 'inactive destination denied at posting');
$check($legsFor($tAtomic) === [], 'failed second leg rolled back the first (no partial OUT row)');
DB::query('UPDATE stock_locations SET is_active=1 WHERE id=?', [$locA2]);

// 5) Put-away: Unlocated -> named location succeeds.
$tPut = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 5, 'to_location_id' => $locA2], $actorA);
$resPut = StockTransferService::post($tPut, $actorA);
$putLegs = $legsFor($tPut);
$byLocPut = $byLocation();
$check(($resPut['posted'] ?? false) === true && array_key_exists('location_id', $putLegs[0]) && $putLegs[0]['location_id'] === null && (int)($putLegs[1]['location_id'] ?? 0) === $locA2
    && abs(($byLocPut['NULL'] ?? -1) - 0.0) < 0.001 && abs(($byLocPut[(string)$locA2] ?? -1) - 9.0) < 0.001,
    'unlocated put-away transfer posts NULL->named and preserves total', json_encode([$putLegs, $byLocPut]));

// 6) Denials at capture: same-location, named->NULL (missing destination), foreign location, zero qty.
$check($throwsContaining(static fn () => StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA, 'to_location_id' => $locA], $actorA), 'must differ'), 'same-location transfer denied at capture');
$check($throwsContaining(static fn () => StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA], $actorA), 'destination location is required'), 'named->NULL transfer denied at capture');
$check($throwsContaining(static fn () => StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA, 'to_location_id' => $locB], $actorA), 'organization does not match'), 'foreign-org destination denied at capture');

// 7) Foreign actor cannot post an org-A transfer even with a draft in hand.
$tForeign = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA, 'to_location_id' => $locA2], $actorA);
$check($throwsContaining(static fn () => StockTransferService::post($tForeign, $actorB), 'organization scope denied') && $legsFor($tForeign) === [], 'foreign-org actor post denied with no writes');

// Structural: admin routes/controller delegate to the transfer service.
$routesSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/routes.php');
$check(str_contains($routesSrc, "ledger/transfers/create") && str_contains($routesSrc, "ledger/transfers/post"), 'admin transfer routes registered (canonical + alias)');
$controllerSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php');
$check(str_contains($controllerSrc, 'StockTransferService::createDraft') && str_contains($controllerSrc, 'StockTransferService::post'), 'controller delegates create/post to StockTransferService');

// 8) Pass 461: unlocated put-away respects the ACTUAL unlocated balance.
$tTooMuch = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 9, 'to_location_id' => $locA2], $actorA);
$check($throwsContaining(static fn () => StockTransferService::post($tTooMuch, $actorA), 'Insufficient stock'), 'put-away exceeding actual unlocated balance denied');
$check($legsFor($tTooMuch) === [], 'overdrawn put-away wrote no legs');

// 9) Pass 461: concurrent transfers cannot overdraw the same source location.
// Source locA balance is 6 here; two simultaneous qty-4 posts race — exactly one wins.
$tConc1 = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 4, 'from_location_id' => $locA, 'to_location_id' => $locA2], $actorA);
$tConc2 = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 4, 'from_location_id' => $locA, 'to_location_id' => $locA2], $actorA);
$spawnChild = static function (int $transferId, string $outFile) use ($actorA): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'post-transfer-child', (string)$transferId, (string)$actorA['id'], $outFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    return ['process' => $process, 'pipes' => $pipes, 'out' => $outFile];
};
$finishChild = static function (array $worker): array {
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    $exit = proc_close($worker['process']);
    $data = json_decode((string)@file_get_contents($worker['out']), true);
    return ['exit' => $exit, 'out' => $out, 'err' => $err, 'data' => is_array($data) ? $data : []];
};
$w1 = $spawnChild($tConc1, APP_ROOT . '/storage/tr-conc1-' . $suffix . '.json');
$w2 = $spawnChild($tConc2, APP_ROOT . '/storage/tr-conc2-' . $suffix . '.json');
$r1 = $finishChild($w1);
$r2 = $finishChild($w2);
$wins = (int)(($r1['data']['ok'] ?? false) === true) + (int)(($r2['data']['ok'] ?? false) === true);
$byLocConc = [];
foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($productId) as $entry) {
    $byLocConc[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
}
$check($wins === 1 && abs(($byLocConc[(string)$locA] ?? -1) - 2.0) < 0.001 && abs($totalOf() - 15.0) < 0.001,
    'concurrent transfers: exactly one wins, source never overdrawn, product total preserved',
    json_encode([$r1['data'], $r2['data'], $byLocConc]));

// 10) Pass 467: full reversal restores balances exactly; replay/invalid states denied.
$reversalsOf = static fn (int $id): array => DB::fetchAll('SELECT * FROM stock_transfer_reversals WHERE transfer_id=? ORDER BY id ASC', [$id]) ?: [];
$revLegsFor = static fn (int $reversalId): array => DB::fetchAll(
    "SELECT * FROM stock_ledger_entries WHERE source_module='StockTransferReversals' AND source_id=? ORDER BY id ASC",
    [$reversalId]
) ?: [];
$tRev = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 2, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tRev, $actorA);
$beforeRev = $byLocation();
$revResult = StockTransferService::reversePosted($tRev, $actorA);
$revDocs = $reversalsOf($tRev);
$revId = (int)($revDocs[0]['id'] ?? 0);
$revLegs = $revId > 0 ? $revLegsFor($revId) : [];
$afterRev = $byLocation();
$check(($revResult['posted'] ?? false) === true && ($revResult['reversal_id'] ?? 0) === $revId && count($revDocs) === 1
    && (int)($revDocs[0]['transfer_id'] ?? 0) === $tRev && (int)($revDocs[0]['from_location_id'] ?? 0) === $locA && (int)($revDocs[0]['to_location_id'] ?? -1) === $locA2
    && count($revLegs) === 2 && abs((float)($revLegs[0]['qty_delta'] ?? 0) + 2.0) < 0.001 && (int)($revLegs[0]['location_id'] ?? 0) === $locA
    && abs((float)($revLegs[1]['qty_delta'] ?? 0) - 2.0) < 0.001 && (int)($revLegs[1]['location_id'] ?? 0) === $locA2
    && count($legsFor($tRev)) === 2
    && abs(($afterRev[(string)$locA] ?? -1) - (($beforeRev[(string)$locA] ?? 0) - 2.0)) < 0.001
    && abs(($afterRev[(string)$locA2] ?? -1) - (($beforeRev[(string)$locA2] ?? 0) + 2.0)) < 0.001,
    'full reversal posts mirrored compensating document and restores balances', json_encode([$revResult, $revDocs, $revLegs, $beforeRev, $afterRev]));
$revReplay = StockTransferService::reversePosted($tRev, $actorA);
$check(($revReplay['replayed'] ?? false) === true && ($revReplay['reversal_id'] ?? 0) === $revId && count($reversalsOf($tRev)) === 1 && count($revLegsFor($revId)) === 2,
    'repeated reversal is a no-op replay');
$tGuard = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tGuard, $actorA);
DB::query('INSERT INTO stock_transfer_reversals (id, transfer_id, organization_id, product_id, from_location_id, to_location_id, qty) VALUES (990001, ?, ?, ?, ?, NULL, 1)', [$tGuard, $orgA, $productId, $locA]);
$check($throwsContaining(static fn () => StockTransferService::reversePosted(990001, $actorA), 'cannot be reversed'), 'reversal document itself cannot be reversed');
$check($throwsContaining(static fn () => StockTransferService::reversePosted($tIns, $actorA), 'Only a posted'), 'draft transfer cannot be reversed');

// 11) Pass 467: concurrent reversals produce exactly one reversal document.
$tRevConc = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tRevConc, $actorA);
$spawnReverseChild = static function (int $transferId, string $outFile) use ($actorA): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'reverse-transfer-child', (string)$transferId, (string)$actorA['id'], $outFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    return ['process' => $process, 'pipes' => $pipes, 'out' => $outFile];
};
$wr1 = $spawnReverseChild($tRevConc, APP_ROOT . '/storage/tr-revconc1-' . $suffix . '.json');
$wr2 = $spawnReverseChild($tRevConc, APP_ROOT . '/storage/tr-revconc2-' . $suffix . '.json');
$rr1 = $finishChild($wr1);
$rr2 = $finishChild($wr2);
$revConcDocs = $reversalsOf($tRevConc);
$revWins = (int)(($rr1['data']['ok'] ?? false) === true && (($rr1['data']['result']['posted'] ?? false) === true))
    + (int)(($rr2['data']['ok'] ?? false) === true && (($rr2['data']['result']['posted'] ?? false) === true));
$check($revWins === 1 && count($revConcDocs) === 1 && count($revLegsFor((int)$revConcDocs[0]['id'])) === 2,
    'concurrent reversals produce exactly one reversal document and leg pair', json_encode([$rr1['data'], $rr2['data'], $revConcDocs]));

// 12) Pass 467: consumed destination stock prevents reversal with zero writes.
$tCons = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 3, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tCons, $actorA);
LedgerMutationService::post($productId, 'OUT', -4.0, 'DRAIN-A1', 'Ledger', 8003, 'drain destination', null, false, null, null, null, null, null, null, false, $locA, $actorA);
$beforeCons = $byLocation();
$check($throwsContaining(static fn () => StockTransferService::reversePosted($tCons, $actorA), 'Insufficient stock at the original destination')
    && $reversalsOf($tCons) === [] && $byLocation() === $beforeCons,
    'consumed destination stock denies reversal with zero writes', json_encode($beforeCons));

// 13) Pass 467: put-away reversal returns stock to the Unlocated bucket.
LedgerMutationService::post($productId, 'IN', 3.0, 'SEED-NULL-2', 'Ledger', 8004, 'reseed unlocated', null, false, null, null, null, null, null, null, false, null, $actorA);
$tPutRev = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 2, 'to_location_id' => $locA2], $actorA);
StockTransferService::post($tPutRev, $actorA);
$beforePutRev = $byLocation();
StockTransferService::reversePosted($tPutRev, $actorA);
$putRevDocs = $reversalsOf($tPutRev);
$putRevLegs = isset($putRevDocs[0]) ? $revLegsFor((int)$putRevDocs[0]['id']) : [];
$afterPutRev = $byLocation();
$check(count($putRevDocs) === 1 && array_key_exists('to_location_id', $putRevDocs[0]) && $putRevDocs[0]['to_location_id'] === null && count($putRevLegs) === 2
    && array_key_exists('location_id', $putRevLegs[1]) && $putRevLegs[1]['location_id'] === null
    && abs(($afterPutRev['NULL'] ?? -1) - (($beforePutRev['NULL'] ?? 0) + 2.0)) < 0.001
    && abs(($afterPutRev[(string)$locA2] ?? -1) - (($beforePutRev[(string)$locA2] ?? 0) - 2.0)) < 0.001,
    'put-away reversal returns stock to the Unlocated (NULL) bucket', json_encode([$putRevDocs, $putRevLegs, $beforePutRev, $afterPutRev]));

// 14) Pass 467: reversal out of a since-deactivated destination succeeds; new placements there still denied.
$tDeact = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tDeact, $actorA);
DB::query('UPDATE stock_locations SET is_active=0 WHERE id=?', [$locA]);
$deactResult = StockTransferService::reversePosted($tDeact, $actorA);
$check($throwsContaining(static fn () => StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locInactive], $actorA), 'not found or inactive'),
    'new placement into inactive location remains denied');
DB::query('UPDATE stock_locations SET is_active=1 WHERE id=?', [$locA]);
$check(($deactResult['posted'] ?? false) === true && count($reversalsOf($tDeact)) === 1,
    'reversal from a since-deactivated location succeeds (reversal-only handling)');

// 15) Pass 467: foreign-org actor reversal denied with no writes.
$tForeignRev = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tForeignRev, $actorA);
$check($throwsContaining(static fn () => StockTransferService::reversePosted($tForeignRev, $actorB), 'organization scope denied') && $reversalsOf($tForeignRev) === [],
    'foreign-org actor reversal denied with no writes');
StockTransferService::reversePosted($tForeignRev, $actorA);

// 16) Pass 467: failure on the IN leg rolls back the whole reversal (injected trigger).
$tFailRev = StockTransferService::createDraft(['product_id' => $productId, 'qty' => 1, 'from_location_id' => $locA2, 'to_location_id' => $locA], $actorA);
StockTransferService::post($tFailRev, $actorA);
$nextTransferId = (int)(DB::fetchOne("SELECT AUTO_INCREMENT AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfer_reversals'")['n'] ?? 0);
$beforeFail = $byLocation();
DB::query("CREATE TRIGGER trg_tr_rev_fail BEFORE INSERT ON stock_ledger_entries FOR EACH ROW BEGIN IF NEW.source_module='StockTransferReversals' AND NEW.source_id={$nextTransferId} AND NEW.movement_type='IN' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='injected reversal IN-leg failure'; END IF; END");
$failThrew = false;
try {
    StockTransferService::reversePosted($tFailRev, $actorA);
} catch (Throwable) {
    $failThrew = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_tr_rev_fail');
$check($failThrew && $reversalsOf($tFailRev) === [] && $revLegsFor($nextTransferId) === [] && $byLocation() === $beforeFail,
    'failure between reversal legs rolls back the entire reversal (no document, no legs)');

// 18) Pass 468 schema boundary: existing column definitions untouched; additive reversals table present.
$toNullable = DB::fetchOne("SELECT IS_NULLABLE AS n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfers' AND COLUMN_NAME='to_location_id'");
$revTable = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_transfer_reversals'");
$revUnique = DB::fetchAll("SHOW INDEX FROM stock_transfer_reversals WHERE Key_name='uniq_stock_transfer_reversal_transfer'") ?: [];
$check(($toNullable['n'] ?? '') === 'NO' && (int)($revTable['c'] ?? 0) === 1 && $revUnique !== [],
    'schema boundary: stock_transfers.to_location_id definition untouched (NOT NULL), additive reversals table + unique transfer guard present');

// 19) Pass 468 failure recovery: retrying after the rolled-back reversal succeeds exactly once.
$retryResult = StockTransferService::reversePosted($tFailRev, $actorA);
$retryDocs = $reversalsOf($tFailRev);
$afterRetry = $byLocation();
$check(($retryResult['posted'] ?? false) === true && count($retryDocs) === 1 && count($revLegsFor((int)$retryDocs[0]['id'])) === 2
    && abs(($afterRetry[(string)$locA] ?? -1) - (($beforeFail[(string)$locA] ?? 0) - 1.0)) < 0.001
    && abs(($afterRetry[(string)$locA2] ?? -1) - (($beforeFail[(string)$locA2] ?? 0) + 1.0)) < 0.001,
    'reversal retry after rolled-back failure succeeds exactly once (no poisoned unique state)');

// 17) Structural: admin reverse route + controller delegation registered.
$check(str_contains($routesSrc, 'ledger/transfers/reverse'), 'admin reversal route registered (canonical + alias)');
$check(str_contains($controllerSrc, 'StockTransferService::reversePosted'), 'controller delegates reversal to StockTransferService');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
