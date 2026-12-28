<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the OPERATOR-CONFINED
 * ProductionEntry posting path (OH-MFG-POSTING-AUTHORITY-01 slice agreed
 * by Planner 2026-12-28 under OWNER-DEC-20261225T120006Z-01 +
 * OWNER-DEC-20261225T124536Z-01 disposable conditions).
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1] = worker):
 * independent PHP process resolving the operator assignment scope through
 * ProductionOperationService::operatorAssignmentScope (the same call the
 * Shell operator route makes) and invoking the production lifecycle
 * executor ProductionEntriesController::lifecycleAction with that scope,
 * exactly as apps/Shell/routes.php does for /u/production/entry/lifecycle
 * (route CSRF/redirect wrapper excluded; executor identical).
 *
 * Covers: authorized sequential Draft->Open->Posted, Draft->Posted skip
 * denial, denied access without post grant, foreign-organization denial,
 * assignment-scope denial, denied-sentinel scope, concurrent post race
 * (exactly one Posted + one ledger effect), ledger-boundary rollback +
 * successful retry. Disposable DB only; no production data touched.
 */

ob_start();
$required = ['OH_MFG_REPO', 'OH_MFG_APP_ROOT', 'OH_MFG_DB_SOCKET', 'OH_MFG_DB_DATADIR', 'OH_MFG_DB_RESOURCE_ROOT', 'OH_MFG_DB_PORT', 'OH_MFG_DB_NAME', 'OH_MFG_DB_USER'];
$env = static function (string $key): string {
    $value = getenv($key);
    return $value === false ? '' : trim((string)$value);
};
foreach ($required as $key) {
    if ($env($key) === '') {
        fwrite(STDERR, "Missing explicit test input: {$key}\n");
        exit(2);
    }
}
$repo = $env('OH_MFG_REPO');
$appRoot = $env('OH_MFG_APP_ROOT');
require_once $repo . '/scripts/testing/DisposableDbTestConfigurationGuard.php';
require_once $repo . '/scripts/testing/DisposableDbExecutionAuthorizer.php';
$configuration = DisposableDbTestConfigurationGuard::authorize([
    'repo' => $repo, 'app_root' => $appRoot, 'resource_root' => $env('OH_MFG_DB_RESOURCE_ROOT'),
    'host' => '127.0.0.1', 'port' => $env('OH_MFG_DB_PORT'), 'name' => $env('OH_MFG_DB_NAME'), 'user' => $env('OH_MFG_DB_USER'),
]);
$authorization = DisposableDbExecutionAuthorizer::authorize(
    (int)$env('OH_MFG_DB_PID'), $env('OH_MFG_DB_SOCKET'), $env('OH_MFG_DB_DATADIR'),
    $env('OH_MFG_DB_RESOURCE_ROOT'), (int)$env('OH_MFG_DB_PORT')
);
if (!$authorization['authorized']) {
    fwrite(STDERR, "Disposable database authorization failed\n");
    exit(2);
}
DisposableDbTestConfigurationGuard::assertUnchanged($configuration);

define('APP_ROOT', $appRoot);
require $appRoot . '/vendor/autoload.php';

// Operator assignment-context contracts: stub only the shape (admission
// suite pattern) so ProductionOperationService::operatorScope exercises
// its real normalization/guards against the per-worker seeded context.
$GLOBALS['postingOperatorContext'] = ['scope' => ['machine_ids' => [], 'part_ids' => [], 'task_types' => []]];
if (!function_exists('platform_user_access_policy_contract')) {
    function platform_user_access_policy_contract(): object
    {
        return new class {
            public function isAppEnabled(string $app): bool
            {
                return $app === 'manufacturing';
            }
            public function canAccessModule(?array $user, string $module): bool
            {
                return in_array(strtolower($module), ['assembly', 'qc', 'production'], true);
            }
        };
    }
}
if (!function_exists('platform_user_context_contract')) {
    function platform_user_context_contract(): object
    {
        return new class {
            public function resolveUserContext(?array $user): array
            {
                return $GLOBALS['postingOperatorContext'];
            }
        };
    }
}

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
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

$isWorker = ($argv[1] ?? '') === 'worker';

if ($isWorker) {
    $entryId = (int)($argv[2] ?? 0);
    $userId = (int)($argv[3] ?? 0);
    $expectedStatus = (string)($argv[4] ?? '');
    $targetStatus = (string)($argv[5] ?? '');
    $ctxRaw = trim((string)(getenv('OH_POSTING_CTX_JSON') ?: ''));
    $ctxDecoded = $ctxRaw !== '' ? json_decode($ctxRaw, true) : null;
    if (is_array($ctxDecoded)) {
        $GLOBALS['postingOperatorContext'] = $ctxDecoded;
    }
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
    echo "WORKER_START entry={$entryId} user={$userId} {$expectedStatus}->{$targetStatus}\n";
    register_shutdown_function(static function (): void {
        echo 'WORKER_SESSION ' . json_encode($_SESSION) . "\n";
        $last = error_get_last();
        if ($last !== null) {
            echo 'WORKER_LAST_ERROR ' . json_encode($last) . "\n";
        }
    });
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
    \Plugins\ProductionEntries\register_production_entry_entity();
    require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
    $user = \App\Core\Auth::user();
    $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope(is_array($user) ? $user : null);
    echo 'WORKER_DIAG scope=' . json_encode($scope) . "\n";
    \Plugins\ProductionEntries\Controllers\ProductionEntriesController::lifecycleAction(
        [
            'id' => $entryId,
            'expected_status' => $expectedStatus,
            'target_status' => $targetStatus,
        ],
        is_array($scope) ? $scope : ['denied' => true],
        '/u/worker/production'
    );
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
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
$productsFixture = APP_ROOT . '/storage/posting-operator-probe-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$createLedgerTable = static function (): void {
    $sql = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations/001_stock_ledger_entries.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        DB::query($statement);
    }
};
$createLedgerTable();
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PO-' . $suffix, 'Posting operator probe org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PB-' . $suffix, 'Posting operator probe org B']);
$orgB = (int)DB::conn()->insert_id;

require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
\Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();

$makeUser = static function (string $name, int $orgId, string $permissions) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$name . '-' . $suffix . '@example.test', 'not-used', $name . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions) VALUES (?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', $permissions]
    );
    return $id;
};
$bothCaps = 'manufacturing.production_entry.post,manufacturing.production_entry.review';
$posterId = $makeUser('opposter', $orgA, $bothCaps);
$reviewOnlyId = $makeUser('opreviewer', $orgA, 'manufacturing.production_entry.review');
$foreignId = $makeUser('opforeign', $orgB, $bothCaps);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['Posting Operator Probe Product', 'POP-' . $suffix, $orgA]);
$productId = (int)DB::conn()->insert_id;

$makeEntry = static function (string $status, float $goodQty) use ($productId, $orgA): int {
    DB::query(
        'INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id) VALUES (?,?,?,?,?,?,?,?,?)',
        ['2026-12-25', 'Day', 1, $productId, $goodQty, 0, $goodQty, $status, $orgA]
    );
    return (int)DB::conn()->insert_id;
};

$ctxFor = static function (array $machineIds, array $partIds) use ($productId): array {
    return [
        'active_assigned_apps' => ['manufacturing'],
        'assigned_apps' => ['manufacturing'],
        'scope' => ['machine_ids' => $machineIds, 'part_ids' => $partIds, 'task_types' => []],
        'access_profiles' => ['production_operations'],
        'duty_codes' => '',
        'app_roles' => [],
    ];
};
$spawnWorker = static function (int $entryId, int $userId, string $expected, string $target, array $ctx) use ($repo): array {
    $command = [PHP_BINARY, __FILE__, 'worker', (string)$entryId, (string)$userId, $expected, $target];
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $envAll['OH_MFG_REPO'] = $repo;
    $envAll['OH_POSTING_CTX_JSON'] = (string)json_encode($ctx);
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['process' => null, 'pipes' => [], 'spawn_failed' => true];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finishWorker = static function (array $worker): array {
    if (($worker['spawn_failed'] ?? false) || !is_resource($worker['process'] ?? null)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    $p1 = $worker['pipes'][1];
    $p2 = $worker['pipes'][2];
    $out = (string)stream_get_contents($p1);
    $err = (string)stream_get_contents($p2);
    fclose($p1);
    fclose($p2);
    $exit = proc_close($worker['process']);
    return ['exit' => $exit, 'out' => $out, 'err' => $err];
};
$runWorker = static function (int $entryId, int $userId, string $expected, string $target, array $ctx) use ($spawnWorker, $finishWorker): array {
    return $finishWorker($spawnWorker($entryId, $userId, $expected, $target, $ctx));
};
$ledgerCount = static fn (int $entryId): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryId])['c'] ?? 0);
$ledgerSum = static fn (int $entryId): float => (float)(DB::fetchOne("SELECT COALESCE(SUM(qty_delta),0) AS s FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?", [$entryId])['s'] ?? 0.0);
$entryStatus = static fn (int $entryId): string => (string)(DB::fetchOne('SELECT status FROM production_entries WHERE id=?', [$entryId])['status'] ?? '');

$ctxInScope = $ctxFor([1], [$productId]);

// --- Sequential lifecycle: Draft -> Open -> Posted by authorized actor ---
$entrySeq = $makeEntry('Draft', 4.0);
$r = $runWorker($entrySeq, $posterId, 'Draft', 'Open', $ctxInScope);
echo 'seq-open worker: ' . trim($r['out']) . ' ' . trim($r['err']) . "\n";
$check($entryStatus($entrySeq) === 'Open', 'sequential: authorized Draft->Open succeeds', $entryStatus($entrySeq));
$r = $runWorker($entrySeq, $posterId, 'Open', 'Posted', $ctxInScope);
echo 'seq-post worker: ' . trim($r['out']) . ' ' . trim($r['err']) . "\n";
$check($entryStatus($entrySeq) === 'Posted', 'sequential: authorized Open->Posted succeeds', $entryStatus($entrySeq));
$check($ledgerCount($entrySeq) === 1 && abs($ledgerSum($entrySeq) - 4.0) < 0.001, 'sequential: exactly one ledger effect of good qty', $ledgerCount($entrySeq) . '/' . $ledgerSum($entrySeq));

// --- Skip-review denial: Draft -> Posted is not authorized ---
$entrySkip = $makeEntry('Draft', 3.0);
$r = $runWorker($entrySkip, $posterId, 'Draft', 'Posted', $ctxInScope);
$check($entryStatus($entrySkip) === 'Draft' && $ledgerCount($entrySkip) === 0, 'skip: Draft->Posted denied, entry untouched, no ledger', $entryStatus($entrySkip) . '/' . $ledgerCount($entrySkip));

// --- Denied access: reviewer-only actor cannot post ---
$entryDenyCap = $makeEntry('Open', 5.0);
$r = $runWorker($entryDenyCap, $reviewOnlyId, 'Open', 'Posted', $ctxInScope);
$check($entryStatus($entryDenyCap) === 'Open' && $ledgerCount($entryDenyCap) === 0, 'denied: reviewer-only actor cannot post', $entryStatus($entryDenyCap) . '/' . $ledgerCount($entryDenyCap));

// --- Organization isolation: foreign-org actor cannot post org-A entry ---
$entryForeign = $makeEntry('Open', 5.0);
$r = $runWorker($entryForeign, $foreignId, 'Open', 'Posted', $ctxInScope);
$check($entryStatus($entryForeign) === 'Open' && $ledgerCount($entryForeign) === 0, 'denied: foreign-organization actor cannot post', $entryStatus($entryForeign) . '/' . $ledgerCount($entryForeign));

// --- Assignment isolation: machine outside scope denied ---
$entryScope = $makeEntry('Open', 5.0);
$r = $runWorker($entryScope, $posterId, 'Open', 'Posted', $ctxFor([999], [$productId]));
$check($entryStatus($entryScope) === 'Open' && $ledgerCount($entryScope) === 0, 'denied: machine outside assignment scope cannot post', $entryStatus($entryScope) . '/' . $ledgerCount($entryScope));

// --- Denied sentinel scope denied ---
$entrySentinel = $makeEntry('Open', 5.0);
$r = $runWorker($entrySentinel, $posterId, 'Open', 'Posted', $ctxFor([], [-1]));
$check($entryStatus($entrySentinel) === 'Open' && $ledgerCount($entrySentinel) === 0, 'denied: -1 sentinel scope cannot post', $entryStatus($entrySentinel) . '/' . $ledgerCount($entrySentinel));

// --- Concurrent attempts: exactly one Posted + one ledger effect ---
$entryRace = $makeEntry('Open', 6.0);
$w1 = $spawnWorker($entryRace, $posterId, 'Open', 'Posted', $ctxInScope);
$w2 = $spawnWorker($entryRace, $posterId, 'Open', 'Posted', $ctxInScope);
$r1 = $finishWorker($w1);
$r2 = $finishWorker($w2);
echo 'race1: ' . trim($r1['out']) . ' ' . trim($r1['err']) . "\n";
echo 'race2: ' . trim($r2['out']) . ' ' . trim($r2['err']) . "\n";
$check($entryStatus($entryRace) === 'Posted', 'race: entry ends Posted exactly once', $entryStatus($entryRace));
$check($ledgerCount($entryRace) === 1 && abs($ledgerSum($entryRace) - 6.0) < 0.001, 'race: exactly one ledger effect of good qty', $ledgerCount($entryRace) . '/' . $ledgerSum($entryRace));

// --- Rollback: ledger-boundary failure leaves entry Open; retry posts once ---
$entryRollback = $makeEntry('Open', 7.0);
DB::query('DROP TABLE IF EXISTS stock_ledger_entries');
DB::query('CREATE TABLE stock_ledger_entries (id INT AUTO_INCREMENT PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$r = $runWorker($entryRollback, $posterId, 'Open', 'Posted', $ctxInScope);
echo 'rollback worker: ' . trim($r['out']) . ' ' . trim($r['err']) . "\n";
$check($entryStatus($entryRollback) === 'Open', 'rollback: failed ledger boundary leaves entry Open', $entryStatus($entryRollback));
DB::query('DROP TABLE IF EXISTS stock_ledger_entries');
$createLedgerTable();
$r = $runWorker($entryRollback, $posterId, 'Open', 'Posted', $ctxInScope);
echo 'rollback-retry worker: ' . trim($r['out']) . ' ' . trim($r['err']) . "\n";
$check($entryStatus($entryRollback) === 'Posted', 'rollback: valid retry after restore posts entry', $entryStatus($entryRollback));
$check($ledgerCount($entryRollback) === 1 && abs($ledgerSum($entryRollback) - 7.0) < 0.001, 'rollback: retry produces exactly one ledger effect', $ledgerCount($entryRollback) . '/' . $ledgerSum($entryRollback));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
