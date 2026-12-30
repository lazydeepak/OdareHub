<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for multi-line stock transfer
 * documents (Pass 488, OH-MFG-STOCK-TRANSFER-MULTILINE-01): header+lines
 * atomic posting with ascending product locks and per-line
 * (StockTransferDocuments, line_id, OUT|IN) identities, full-document
 * reversal, concurrency and rollback. Disposable database only.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: ledger transfer document authorization unavailable: {$e->getMessage()}\n";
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

// Child workers (concurrency cases): post-document-child / reverse-document-child <documentId> <actorUserId> <resultFile>
if (($argv[1] ?? '') === 'post-document-child' || ($argv[1] ?? '') === 'reverse-document-child') {
    $childDocumentId = (int)($argv[2] ?? 0);
    $childActorId = (int)($argv[3] ?? 0);
    $childOut = (string)($argv[4] ?? '');
    $childActor = DB::fetchOne('SELECT * FROM users WHERE id=? LIMIT 1', [$childActorId]);
    try {
        $childResult = ($argv[1] === 'post-document-child')
            ? StockTransferService::postDocument($childDocumentId, is_array($childActor) ? $childActor : [])
            : StockTransferService::reverseDocument($childDocumentId, is_array($childActor) ? $childActor : []);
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

$productsFixture = APP_ROOT . '/storage/td-products-' . bin2hex(random_bytes(4));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
foreach (['001_stock_ledger_entries.sql', '002_ledger_unique_source.sql', '003_stock_locations.sql', '004_stock_transfers.sql', '005_stock_counts.sql', '007_stock_transfer_reversals.sql', '008_stock_transfer_documents.sql'] as $migrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/' . $migrationFile)))) as $statement) {
        DB::query($statement);
    }
}
\Plugins\Ledger\LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['DA-' . $suffix, 'Doc Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['DB-' . $suffix, 'Doc Org B']);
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
$actorA = $makeUser('td-a', $orgA);
$actorB = $makeUser('td-b', $orgB);

$makeProduct = static function (int $orgId, string $name, string $number) use ($suffix): int {
    DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active, cycle_time) VALUES (?, ?, ?, 1, 60)', [$orgId, $name, $number . '-' . $suffix]);
    return (int)DB::conn()->insert_id;
};
$p1 = $makeProduct($orgA, 'Doc Part One', 'DP1');
$p2 = $makeProduct($orgA, 'Doc Part Two', 'DP2');
$p3 = $makeProduct($orgA, 'Doc Part Three', 'DP3');
$p4 = $makeProduct($orgA, 'Doc Part Four', 'DP4');
$pForeign = $makeProduct($orgB, 'Foreign Part', 'DPF');

$makeLocation = static function (int $orgId, string $code, string $name, int $active) use ($suffix): int {
    DB::query('INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, ?)', [$orgId, $code . '-' . $suffix, $name, 'bin', $active]);
    return (int)DB::conn()->insert_id;
};
$locA1 = $makeLocation($orgA, 'TD-A1', 'Aisle A1', 1);
$locA2 = $makeLocation($orgA, 'TD-A2', 'Aisle A2', 1);
$locB1 = $makeLocation($orgB, 'TD-B1', 'Foreign Aisle', 1);
$locOff = $makeLocation($orgA, 'TD-OFF', 'Inactive Aisle', 0);

$seed = static function (int $productId, float $qty, ?int $locationId, int $sourceId) use ($actorA): void {
    LedgerMutationService::post($productId, 'IN', $qty, 'TD-SEED-' . $sourceId, 'Ledger', $sourceId, 'seed', null, false, null, null, null, null, null, null, false, $locationId, $actorA);
};
$seed($p1, 10.0, $locA1, 9101);
$seed($p1, 3.0, null, 9102);
$seed($p2, 8.0, $locA1, 9103);
$seed($p3, 6.0, $locA1, 9104);
$seed($p4, 5.0, $locA1, 9105);
$seed($p2, 4.0, null, 9106);

$balancesOf = static function (int $productId): array {
    $map = [];
    foreach (\Plugins\Ledger\LedgerMaintenance::balancesByLocation($productId) as $entry) {
        $map[$entry['location_id'] === null ? 'NULL' : (string)$entry['location_id']] = $entry['balance'];
    }
    return $map;
};
$legsOfDocument = static function (int $documentId): array {
    return DB::fetchAll(
        "SELECT e.* FROM stock_ledger_entries e INNER JOIN stock_transfer_document_lines l ON l.id = e.source_id WHERE e.source_module='StockTransferDocuments' AND l.document_id=? ORDER BY e.id ASC",
        [$documentId]
    ) ?: [];
};
$linesOf = static fn (int $documentId): array => DB::fetchAll('SELECT * FROM stock_transfer_document_lines WHERE document_id=? ORDER BY id ASC', [$documentId]) ?: [];
$docCount = static fn (): int => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_transfer_documents')['c'] ?? 0);
$approx = static fn (float $a, float $b): bool => abs($a - $b) < 0.001;

// 1) Three-line creation: header + lines atomic, zero ledger movements.
$docA = StockTransferService::createDocumentDraft([
    'from_location_id' => $locA1, 'to_location_id' => $locA2, 'reference_no' => 'TD-OK',
    'lines' => [
        ['product_id' => $p1, 'qty' => 2],
        ['product_id' => $p2, 'qty' => 3],
        ['product_id' => $p3, 'qty' => 1],
    ],
], $actorA);
$check(count($linesOf($docA)) === 3 && $legsOfDocument($docA) === [], 'three-line document created with zero ledger movements');

// 2) Posting: six correct per-line legs with per-line identities.
$postA = StockTransferService::postDocument($docA, $actorA);
$legsA = $legsOfDocument($docA);
$lineIdsA = array_map(static fn (array $l): int => (int)$l['id'], $linesOf($docA));
$legKeys = array_map(static fn (array $l): string => $l['source_module'] . ':' . (int)$l['source_id'] . ':' . $l['movement_type'], $legsA);
sort($legKeys);
$expectedKeys = [];
foreach ($lineIdsA as $lid) {
    $expectedKeys[] = 'StockTransferDocuments:' . $lid . ':IN';
    $expectedKeys[] = 'StockTransferDocuments:' . $lid . ':OUT';
}
sort($expectedKeys);
$b1 = $balancesOf($p1); $b2 = $balancesOf($p2); $b3 = $balancesOf($p3);
$check(($postA['posted'] ?? false) === true && count($legsA) === 6 && $legKeys === $expectedKeys
    && $approx($b1[(string)$locA1] ?? -1, 8.0) && $approx($b1[(string)$locA2] ?? -99, 2.0) && $approx($b1['NULL'] ?? -1, 3.0)
    && $approx($b2[(string)$locA1] ?? -1, 5.0) && $approx($b2[(string)$locA2] ?? -99, 3.0)
    && $approx($b3[(string)$locA1] ?? -1, 5.0) && $approx($b3[(string)$locA2] ?? -99, 1.0),
    'valid posting writes six per-line legs with stable identities and exact balances', json_encode([$postA, $legsA, $b1, $b2, $b3]));

// 3) Replay: no duplicate legs.
$replayA = StockTransferService::postDocument($docA, $actorA);
$check(($replayA['replayed'] ?? false) === true && count($legsOfDocument($docA)) === 6, 'replayed document post creates no duplicate legs');

// 4) Creation rejections: duplicate product, foreign product, foreign location, inactive, missing destination, identical locations.
$docsBefore = $docCount();
$rejects = [
    static fn () => StockTransferService::createDocumentDraft(['to_location_id' => $locA2, 'lines' => [['product_id' => $p1, 'qty' => 1], ['product_id' => $p1, 'qty' => 1]]], $actorA),
    static fn () => StockTransferService::createDocumentDraft(['to_location_id' => $locA2, 'lines' => [['product_id' => $pForeign, 'qty' => 1]]], $actorA),
    static fn () => StockTransferService::createDocumentDraft(['to_location_id' => $locB1, 'lines' => [['product_id' => $p1, 'qty' => 1]]], $actorA),
    static fn () => StockTransferService::createDocumentDraft(['to_location_id' => $locOff, 'lines' => [['product_id' => $p1, 'qty' => 1]]], $actorA),
    static fn () => StockTransferService::createDocumentDraft(['lines' => [['product_id' => $p1, 'qty' => 1]]], $actorA),
    static fn () => StockTransferService::createDocumentDraft(['from_location_id' => $locA1, 'to_location_id' => $locA1, 'lines' => [['product_id' => $p1, 'qty' => 1]]], $actorA),
];
$allRejected = true;
foreach ($rejects as $attempt) {
    try {
        $attempt();
        $allRejected = false;
    } catch (Throwable) {
    }
}
$check($allRejected && $docCount() === $docsBefore, 'duplicate/foreign/inactive/missing-destination/identical-location creations all rejected with zero new documents');

// 5) Insufficient stock on one line: posting denied atomically, draft intact, zero legs.
$docIns = StockTransferService::createDocumentDraft([
    'from_location_id' => $locA1, 'to_location_id' => $locA2,
    'lines' => [['product_id' => $p4, 'qty' => 99], ['product_id' => $p1, 'qty' => 1]],
], $actorA);
$insThrew = $throwsContaining(static fn () => StockTransferService::postDocument($docIns, $actorA), 'Insufficient stock');
$insStatus = DB::fetchOne('SELECT status FROM stock_transfer_documents WHERE id=?', [$docIns])['status'] ?? '';
$check($insThrew && $legsOfDocument($docIns) === [] && $insStatus === 'draft', 'insufficient stock on one line denies whole posting atomically (draft intact, zero legs)');

// 6) Injected failure after first line: every movement rolls back; retry after trigger drop succeeds.
$docB = StockTransferService::createDocumentDraft([
    'from_location_id' => $locA1, 'to_location_id' => $locA2,
    'lines' => [['product_id' => $p1, 'qty' => 1], ['product_id' => $p2, 'qty' => 1], ['product_id' => $p3, 'qty' => 1]],
], $actorA);
$docBLines = $linesOf($docB);
$lastLineId = (int)$docBLines[count($docBLines) - 1]['id'];
DB::query("CREATE TRIGGER trg_td_fail BEFORE INSERT ON stock_ledger_entries FOR EACH ROW BEGIN IF NEW.source_module='StockTransferDocuments' AND NEW.source_id={$lastLineId} AND NEW.movement_type='IN' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='injected multi-line IN-leg failure'; END IF; END");
$failThrew = false;
try {
    StockTransferService::postDocument($docB, $actorA);
} catch (Throwable) {
    $failThrew = true;
}
DB::query('DROP TRIGGER IF EXISTS trg_td_fail');
$check($failThrew && $legsOfDocument($docB) === [], 'injected failure on later line rolls back every earlier movement');
StockTransferService::postDocument($docB, $actorA);
$check(count($legsOfDocument($docB)) === 6, 'posting succeeds after injected failure removed (recovery)');

// 7) Concurrent overlapping documents: exactly one wins, no overdraw/partial.
$spawn = static function (string $mode, int $documentId, string $outFile) use ($actorA): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, $mode, (string)$documentId, (string)$actorA['id'], $outFile], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    return ['process' => $process, 'pipes' => $pipes, 'out' => $outFile];
};
$finish = static function (array $worker): array {
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    $exit = proc_close($worker['process']);
    $data = json_decode((string)@file_get_contents($worker['out']), true);
    return ['exit' => $exit, 'out' => $out, 'err' => $err, 'data' => is_array($data) ? $data : []];
};
$p1BeforeConc = $balancesOf($p1);
$concBalance = (float)($p1BeforeConc[(string)$locA1] ?? 0);
$docC1 = StockTransferService::createDocumentDraft(['from_location_id' => $locA1, 'to_location_id' => $locA2, 'lines' => [['product_id' => $p1, 'qty' => $concBalance]]], $actorA);
$docC2 = StockTransferService::createDocumentDraft(['from_location_id' => $locA1, 'to_location_id' => $locA2, 'lines' => [['product_id' => $p1, 'qty' => $concBalance]]], $actorA);
$wC1 = $spawn('post-document-child', $docC1, APP_ROOT . '/storage/td-conc1-' . $suffix . '.json');
$wC2 = $spawn('post-document-child', $docC2, APP_ROOT . '/storage/td-conc2-' . $suffix . '.json');
$rC1 = $finish($wC1);
$rC2 = $finish($wC2);
$concWins = (int)(($rC1['data']['ok'] ?? false) === true && (($rC1['data']['result']['posted'] ?? false) === true))
    + (int)(($rC2['data']['ok'] ?? false) === true && (($rC2['data']['result']['posted'] ?? false) === true));
$p1AfterConc = $balancesOf($p1);
$check($concWins === 1 && $approx($p1AfterConc[(string)$locA1] ?? -99, 0.0) && count($legsOfDocument($docC1)) + count($legsOfDocument($docC2)) === 2,
    'concurrent overlapping documents: exactly one posts, source never overdrawn, no partial legs', json_encode([$rC1['data'], $rC2['data'], $p1AfterConc]));

// 8) Full reversal of docA restores every line; replay adds nothing.
$beforeRevA = [$balancesOf($p1), $balancesOf($p2), $balancesOf($p3)];
$revA = StockTransferService::reverseDocument($docA, $actorA);
$revDocA = DB::fetchOne('SELECT * FROM stock_transfer_documents WHERE reversal_of_id=? LIMIT 1', [$docA]);
$afterRevA = [$balancesOf($p1), $balancesOf($p2), $balancesOf($p3)];
$restored = ($revA['posted'] ?? false) === true && is_array($revDocA)
    && count($legsOfDocument((int)$revDocA['id'])) === 6 && count($legsOfDocument($docA)) === 6;
$docAQtys = [$p1 => 2.0, $p2 => 3.0, $p3 => 1.0];
foreach ([$p1, $p2, $p3] as $idx => $pid) {
    $before = $beforeRevA[$idx];
    $after = $afterRevA[$idx];
    $restored = $restored && $approx($after[(string)$locA1] ?? -99, ($before[(string)$locA1] ?? 0) + $docAQtys[$pid])
        && $approx($after[(string)$locA2] ?? -99, ($before[(string)$locA2] ?? 0) - $docAQtys[$pid]);
}
$revReplayA = StockTransferService::reverseDocument($docA, $actorA);
$check($restored && ($revReplayA['replayed'] ?? false) === true, 'full-document reversal restores all line balances; replay duplicates nothing', json_encode([$revA, $revDocA, $beforeRevA, $afterRevA]));

// 9) Insufficient reversal stock on one line denies the whole reversal.
$docE = StockTransferService::createDocumentDraft([
    'from_location_id' => $locA1, 'to_location_id' => $locA2,
    'lines' => [['product_id' => $p1, 'qty' => 1], ['product_id' => $p2, 'qty' => 1]],
], $actorA);
StockTransferService::postDocument($docE, $actorA);
LedgerMutationService::post($p2, 'OUT', -2.0, 'TD-DRAIN-P2', 'Ledger', 9301, 'drain destination', null, false, null, null, null, null, null, null, false, $locA2, $actorA);
$revEThrew = $throwsContaining(static fn () => StockTransferService::reverseDocument($docE, $actorA), 'Insufficient stock at the original destination');
$revEDoc = DB::fetchOne('SELECT id FROM stock_transfer_documents WHERE reversal_of_id=? LIMIT 1', [$docE]);
$check($revEThrew && $revEDoc === null, 'insufficient reversal stock on one line denies whole-document reversal with zero writes');

// 10) Concurrent reversals: exactly one reversal document.
$docF = StockTransferService::createDocumentDraft([
    'from_location_id' => $locA1, 'to_location_id' => $locA2,
    'lines' => [['product_id' => $p3, 'qty' => 1], ['product_id' => $p4, 'qty' => 1]],
], $actorA);
StockTransferService::postDocument($docF, $actorA);
$wF1 = $spawn('reverse-document-child', $docF, APP_ROOT . '/storage/td-rev1-' . $suffix . '.json');
$wF2 = $spawn('reverse-document-child', $docF, APP_ROOT . '/storage/td-rev2-' . $suffix . '.json');
$rF1 = $finish($wF1);
$rF2 = $finish($wF2);
$revFDocs = DB::fetchAll('SELECT * FROM stock_transfer_documents WHERE reversal_of_id=? ORDER BY id ASC', [$docF]) ?: [];
$revWins = (int)(($rF1['data']['ok'] ?? false) === true && (($rF1['data']['result']['posted'] ?? false) === true))
    + (int)(($rF2['data']['ok'] ?? false) === true && (($rF2['data']['result']['posted'] ?? false) === true));
$check($OneRev = ($revWins === 1 && count($revFDocs) === 1 && count($legsOfDocument((int)$revFDocs[0]['id'])) === 4),
    'concurrent reversals produce exactly one reversal document', json_encode([$rF1['data'], $rF2['data'], $revFDocs]));

// 12) Pass 489: multi-line NULL-source put-away posts, then full reversal
// returns every quantity to the NULL bucket (reversal header keeps the
// original endpoints; to_location_id stays NOT NULL-satisfying).
$beforePut = [$balancesOf($p1), $balancesOf($p2)];
$docPut = StockTransferService::createDocumentDraft([
    'from_location_id' => '', 'to_location_id' => $locA2,
    'lines' => [['product_id' => $p1, 'qty' => 2], ['product_id' => $p2, 'qty' => 1]],
], $actorA);
StockTransferService::postDocument($docPut, $actorA);
$putLegs = $legsOfDocument($docPut);
$putOutNull = array_values(array_filter($putLegs, static fn ($r): bool => ($r['movement_type'] ?? '') === 'OUT' && ($r['location_id'] ?? null) === null));
$revPut = StockTransferService::reverseDocument($docPut, $actorA);
$revPutDoc = DB::fetchOne('SELECT * FROM stock_transfer_documents WHERE reversal_of_id=? LIMIT 1', [$docPut]);
$afterPutRev = [$balancesOf($p1), $balancesOf($p2)];
$putRestored = ($revPut['posted'] ?? false) === true && is_array($revPutDoc)
    && array_key_exists('from_location_id', $revPutDoc) && $revPutDoc['from_location_id'] === null
    && (int)$revPutDoc['to_location_id'] === $locA2
    && count($putOutNull) === 2
    && $approx($afterPutRev[0]['NULL'] ?? -99, $beforePut[0]['NULL'] ?? -98)
    && $approx($afterPutRev[1]['NULL'] ?? -99, $beforePut[1]['NULL'] ?? -98)
    && $approx($afterPutRev[0][(string)$locA2] ?? -99, ($beforePut[0][(string)$locA2] ?? 0))
    && $approx($afterPutRev[1][(string)$locA2] ?? -99, ($beforePut[1][(string)$locA2] ?? 0));
$revPutReplay = StockTransferService::reverseDocument($docPut, $actorA);
$revPutCount = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_transfer_documents WHERE reversal_of_id=?', [$docPut])['c'] ?? -1);
$check($putRestored && ($revPutReplay['replayed'] ?? false) === true && $revPutCount === 1,
    'NULL-source multi-line put-away reversal returns quantities to NULL bucket with valid stored endpoints; replay duplicates nothing', json_encode([$revPut, $revPutDoc, $beforePut, $afterPutRev]));

// 13) Pass 489: foreign actor cannot replay an already-posted document.
$legsBeforeForeignReplay = count($legsOfDocument($docA));
$foreignReplayThrew = $throwsContaining(static fn () => StockTransferService::postDocument($docA, $actorB), 'organization scope denied');
$check($foreignReplayThrew && count($legsOfDocument($docA)) === $legsBeforeForeignReplay, 'foreign actor replay of posted document denied before replay return, zero writes');

// Structural: admin document routes + controller delegation registered.
$routesSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/routes.php');
$check(str_contains($routesSrc, 'ledger/transfer-documents/create') && str_contains($routesSrc, 'ledger/transfer-documents/post') && str_contains($routesSrc, 'ledger/transfer-documents/reverse'), 'admin multi-line document routes registered (canonical + alias)');
$controllerSrc = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Controllers/LedgerController.php');
$check(str_contains($controllerSrc, 'StockTransferService::createDocumentDraft') && str_contains($controllerSrc, 'StockTransferService::postDocument') && str_contains($controllerSrc, 'StockTransferService::reverseDocument'), 'controller delegates document create/post/reverse to StockTransferService');
$docG = StockTransferService::createDocumentDraft(['from_location_id' => $locA1, 'to_location_id' => $locA2, 'lines' => [['product_id' => $p3, 'qty' => 1]]], $actorA);
$check($throwsContaining(static fn () => StockTransferService::postDocument($docG, $actorB), 'organization scope denied') && $legsOfDocument($docG) === [], 'foreign-org actor document post denied with zero writes');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
