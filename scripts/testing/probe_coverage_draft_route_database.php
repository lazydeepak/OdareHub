<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the confined coverage
 * draft-plan route: POST /u/coverage/draft-plan through the real Shell
 * route closure (apps/Shell/routes.php) into
 * ProductionPlansController::createCoverageDraft.
 *
 * Contract checks encode the REQUIRED outcomes (Planner assignment
 * 2026-12-26 §2): a FAIL line is a measured defect, not a probe error.
 * Labels marked "(measured finding)" assert the observed behavior so the
 * shortage/duplicate/date semantics are recorded exactly.
 *
 * Correction pass (2026-12-26): assertions now encode the corrected
 * contract (admission + creation authority + single-use token + strict
 * supplied-date). The original 10-pass/4-fail run remains preserved in
 * docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md. DB re-execution of this
 * probe is withheld pending Planner confirmation that
 * OWNER-DEC-20261225T124536Z-01 enumeration covers this route.
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1]=worker,
 * argv[2]=base64 JSON {user_id, handle, post, omit_csrf}): authenticated
 * session, CSRF token, real Router dispatch; dumps session flash at
 * shutdown (the closure terminates via redirect exit).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: coverage-draft route authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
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
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    if (!empty($spec['session_id']) && is_string($spec['session_id'])) {
        session_id($spec['session_id']);
    }
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = !empty($spec['omit_csrf']) ? 'invalid-token' : \App\Core\Auth::csrfToken();
    $issuedToken = '';
    $tokenMode = (string)($spec['token_mode'] ?? 'fresh');
    if ($tokenMode === 'fresh') {
        $issuedToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(null, \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_COVERAGE_DRAFT);
        $_POST['submission_token'] = $issuedToken;
    } elseif ($tokenMode === 'preset') {
        $_POST['submission_token'] = (string)($spec['preset_token'] ?? '');
    }
    unset($tokenMode);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/coverage/draft-plan';
    register_shutdown_function(static function () use ($issuedToken): void {
        echo 'WORKER_FLASH ' . json_encode([
            'err' => $_SESSION['operator_production_flash_err'] ?? null,
            'ok' => $_SESSION['operator_production_flash_ok'] ?? null,
            'session_id' => session_id(),
            'issued_token' => $issuedToken,
            'created_plan_id' => $_SESSION['operator_coverage_created_plan_id'] ?? null,
        ]) . "\n";
        $last = error_get_last();
        if ($last !== null && $last['type'] === E_ERROR) {
            echo 'WORKER_FATAL ' . json_encode($last) . "\n";
        }
    });
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
    \Plugins\ProductionPlans\register_production_plan_entity();
    require APP_ROOT . '/apps/Shell/routes.php';
    $routes = $router->listRoutes();
    echo 'WORKER_DIAG route_registered=' . json_encode(isset($routes['POST']['/u/coverage/draft-plan'])) . "\n";
    $diagUser = \App\Core\Auth::user();
    echo 'WORKER_DIAG logged_in=' . json_encode(\App\Core\Auth::isLoggedIn()) . "\n";
    try {
        $diagRow = DB::fetchOne('SELECT * FROM user_dashboard_assignments WHERE user_id=? LIMIT 1', [(int)($spec['user_id'] ?? 0)]) ?: [];
        echo 'WORKER_DIAG operator_views_resolved=' . json_encode(
            \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews(is_array($diagRow) ? $diagRow : [])
        ) . "\n";
    } catch (Throwable $e) {
        echo 'WORKER_DIAG views_error=' . $e->getMessage() . "\n";
    }
    unset($diagUser);
    $router->dispatch('POST', '/u/coverage/draft-plan');
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
}

if (($argv[1] ?? '') === 'builder') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    try {
        $draftId = \Apps\Manufacturing\Controllers\ProductionPlansController::createCoverageDraft($spec['post'] ?? [], \App\Core\Auth::user());
        echo 'BUILDER_CREATED ' . $draftId . "\n";
        exit(0);
    } catch (\Throwable $e) {
        echo 'BUILDER_REJECTED ' . $e->getMessage() . "\n";
        exit(4);
    }
}

$passed = 0;
$failed = 0;
$diags = [];
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $name, mixed $value) use (&$diags): void {
    $diags[$name] = $value;
    echo 'DIAG ' . $name . '=' . json_encode($value) . "\n";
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
$productsFixture = APP_ROOT . '/storage/covdraft-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.part_machine_map', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations');
$migration->runMigrations('manufacturing.injection_molding', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
$migration->runMigrations('manufacturing.bom', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Bom/migrations');
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/009_user_surface_overrides.sql')))) as $stmt) {
    DB::query($stmt);
}
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("CREATE TABLE IF NOT EXISTS core_apps (id INT AUTO_INCREMENT PRIMARY KEY, app_key VARCHAR(80) NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'disabled', UNIQUE KEY uniq_core_apps_app_key (app_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['CVD-A-' . $suffix, 'CovDraft org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['CVD-B-' . $suffix, 'CovDraft org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $handle, int $orgId, string $operatorViews, string $assignedApps, string $permissions, string $moduleVisibility, string $accessProfiles) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', $assignedApps, $permissions, $operatorViews, $moduleVisibility, $accessProfiles]
    );
    return $id;
};

$leaderA = $makeUser('covleader', $orgA, 'coverage,production', 'manufacturing', '', 'production,coverage', 'production_operations');
$viewerCov = $makeUser('covviewer', $orgA, 'coverage', 'manufacturing', '', 'coverage', '');
$noMfg = $makeUser('covnomfg', $orgA, 'coverage', 'platform', '', 'coverage', '');
$noCoverageView = $makeUser('covnocov', $orgA, 'production', 'manufacturing', '', 'production', 'production_operations');

$makeProduct = static function (string $name, string $code, int $orgId) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$name, $code . '-' . $suffix, $orgId]);
    return (int)DB::conn()->insert_id;
};
$productA = $makeProduct('CovDraft Product A', 'CVDA', $orgA);
$productA2 = $makeProduct('CovDraft Product A2', 'CVDA2', $orgA);
$productB = $makeProduct('CovDraft Product B', 'CVDB', $orgB);

$makeMachine = static function (string $code, int $orgId, int $productId) use ($suffix): int {
    DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', [$code . '-' . $suffix, 'Machine ' . $code, $orgId, 'Available']);
    $mid = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productId, $mid, $orgId]);
    return $mid;
};
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,NULL)', ['CovDraft Product NULL', 'CVDN-' . $suffix]);
$productNull = (int)DB::conn()->insert_id;
$makeMachine('CVDMA', $orgA, $productA);
$makeMachine('CVDMA2', $orgA, $productA2);
$makeMachine('CVDMB', $orgB, $productB);
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['CVDN-informed' . $suffix, 'Machine NULL', null, 'Available']);
$machineNullId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,NULL,1)', [$productNull, $machineNullId]);

$dailyOrderHasOrg = DB::fetchOne("SELECT COUNT(*) AS n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='daily_orders' AND COLUMN_NAME='organization_id'");
$makeOrder = static function (int $productId, ?int $orgId, string $customer) use ($dailyOrderHasOrg): int {
    if ((int)($dailyOrderHasOrg['n'] ?? 0) > 0 && $orgId !== null) {
        DB::query('INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, organization_id) VALUES (CURDATE(), CURDATE(), ?, ?, 100, ?)', [$customer, $productId, $orgId]);
    } else {
        DB::query('INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty) VALUES (CURDATE(), CURDATE(), ?, ?, 100)', [$customer, $productId]);
    }
    return (int)DB::conn()->insert_id;
};
$orderA = $makeOrder($productA, $orgA, 'CovDraft A');
$orderA2 = $makeOrder($productA2, $orgA, 'CovDraft A2');
$orderB = $makeOrder($productB, $orgB, 'CovDraft B');

$today = date('Y-m-d');
$handles = [
    $leaderA => 'covleader' . $suffix,
    $viewerCov => 'covviewer' . $suffix,
    $noMfg => 'covnomfg' . $suffix,
    $noCoverageView => 'covnocov' . $suffix,
];

$runWorker = static function (int $userId, array $post, bool $omitCsrf = false, array $opts = []) use ($handles): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'handle' => $handles[$userId],
        'post' => $post,
        'omit_csrf' => $omitCsrf,
        'token_mode' => $opts['token_mode'] ?? 'fresh',
        'preset_token' => $opts['preset_token'] ?? '',
        'session_id' => $opts['session_id'] ?? '',
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};

$runBuilder = static function (int $userId, array $post): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId, 'post' => $post]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' builder ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    return ['out' => $out, 'created' => preg_match('/BUILDER_CREATED (\d+)/', $out, $mm) === 1 ? (int)$mm[1] : 0];
};

$draftCount = static function (int $productId): int {
    $row = DB::fetchOne("SELECT COUNT(*) AS n FROM production_plans WHERE product_id=? AND notes LIKE 'Coverage recovery draft created from dashboard.%'", [$productId]);
    return (int)($row['n'] ?? 0);
};
$latestDraft = static function (int $productId): array {
    return DB::fetchOne("SELECT * FROM production_plans WHERE product_id=? AND notes LIKE 'Coverage recovery draft created from dashboard.%' ORDER BY id DESC LIMIT 1", [$productId]) ?: [];
};

// S1: authorized production leader (manufacturing assigned + coverage view)
$before = $draftCount($productA);
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s1_worker', trim($r['out']));
$row = $latestDraft($productA);
$check($draftCount($productA) === $before + 1 && ($row['status'] ?? '') === 'Draft'
    && ($row['plan_type'] ?? '') === 'Recovery' && ($row['reference_doctype'] ?? '') === 'DailyOrder'
    && (int)($row['organization_id'] ?? 0) === $orgA
    && abs(((float)($row['planned_qty'] ?? -1)) - 12.0) < 0.001 && !$r['fatal'],
    'S1 authorized leader valid submission creates Draft recovery plan with product organization attribution', json_encode($row));
$check(is_array($r['flash']) && ($r['flash']['ok'] ?? null) !== null && (int)($r['flash']['created_plan_id'] ?? 0) > 0,
    'S1b successful creation hands persisted plan identity to coverage continuity (session, server-side)');
$check(is_array($r['flash']) && ($r['flash']['ok'] ?? null) !== null,
    'S1 valid submission returns authorized user to /u/coverage with success flash (redirect header not capturable in CLI; flash + persistence measured)',
    json_encode($r['flash']));

// S2: coverage viewer without production-plan creation permission
$before = $draftCount($productA);
$r = $runWorker($viewerCov, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s2_worker', trim($r['out']));
$check($draftCount($productA) === $before && !$r['fatal'],
    'S2 coverage viewer without creation permission rejected, no plan persisted (REQUIRED contract)');

// S3: unauthorized operator (no manufacturing assignment)
$before = $draftCount($productA);
$r = $runWorker($noMfg, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s3_worker', trim($r['out']));
$check($draftCount($productA) === $before && !$r['fatal'],
    'S3 operator without manufacturing assignment rejected, no plan persisted');

// S4: manufacturing-assigned user without coverage view token
$before = $draftCount($productA);
$r = $runWorker($noCoverageView, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s4_worker', trim($r['out']));
$check($draftCount($productA) === $before && !$r['fatal'],
    'S4 user without coverage view rejected at view gate, no plan persisted');

// S5: foreign-organization product
$before = $draftCount($productB);
$r = $runWorker($leaderA, ['product_id' => $productB, 'daily_order_id' => $orderB, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s5_worker', trim($r['out']));
$check($draftCount($productB) === $before && !$r['fatal'],
    'S5 foreign-organization product rejected (REQUIRED contract)');

// S6: foreign-organization DailyOrder reference (own product, foreign order)
$before = $draftCount($productA);
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderB, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s6_row', $latestDraft($productA));
$check($draftCount($productA) === $before,
    'S6 foreign-organization DailyOrder reference rejected (REQUIRED contract)');

// S7: product/order mismatch (order belongs to another admitted-org product)
$before = $draftCount($productA);
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA2, 'shortage_qty' => 12, 'required_date' => $today]);
$diag('s7_row', $latestDraft($productA));
$check($draftCount($productA) === $before,
    'S7 product/order mismatch rejected (REQUIRED contract)');

// S8/S9: malformed and negative quantity
$before = $draftCount($productA);
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 'abc', 'required_date' => $today]);
$check($draftCount($productA) === $before && !$r['fatal'],
    'S8 malformed shortage_qty rejected, no plan persisted');
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => -5, 'required_date' => $today]);
$check($draftCount($productA) === $before && !$r['fatal'],
    'S9 negative shortage_qty rejected, no plan persisted');

// S10: missing/invalid CSRF
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 12, 'required_date' => $today], true);
$diag('s10_worker', trim($r['out']));
$check($draftCount($productA) === $before,
    'S10 invalid CSRF rejected, no plan persisted');

// S11 (corrected contract): malformed supplied required_date rejected;
// omitted date keeps established today default (asserted in S11b via builder).
$before = $draftCount($productA2);
$r = $runWorker($leaderA, ['product_id' => $productA2, 'daily_order_id' => $orderA2, 'shortage_qty' => 5, 'required_date' => 'not-a-date']);
$check($draftCount($productA2) === $before && !$r['fatal'],
    'S11 malformed supplied required_date rejected, no plan persisted, no silent today substitution');

// S12 (measured finding): client-submitted shortage trusted without recomputation
$before = $draftCount($productA);
$r = $runWorker($leaderA, ['product_id' => $productA, 'daily_order_id' => $orderA, 'shortage_qty' => 999999, 'required_date' => $today]);
$row = $latestDraft($productA);
$check($draftCount($productA) === $before + 1 && abs(((float)($row['planned_qty'] ?? -1)) - 999999.0) < 0.001,
    '(measured finding) submitted shortage_qty trusted directly as planned_qty without authoritative recomputation', json_encode($row));

// S13a: accidental resubmission of the same rendered form (replayed
// single-use token in the same session) creates no second plan.
$before = $draftCount($productA2);
$r1 = $runWorker($leaderA, ['product_id' => $productA2, 'daily_order_id' => $orderA2, 'shortage_qty' => 5, 'required_date' => $today]);
$replaySession = (string)($r1['flash']['session_id'] ?? '');
$replayToken = (string)($r1['flash']['issued_token'] ?? '');
$r2 = $runWorker($leaderA, ['product_id' => $productA2, 'daily_order_id' => $orderA2, 'shortage_qty' => 5, 'required_date' => $today],
    false, ['token_mode' => 'preset', 'preset_token' => $replayToken, 'session_id' => $replaySession]);
$diag('s13_replay', ['first' => $r1['flash'], 'second' => $r2['flash']]);
$check($draftCount($productA2) === $before + 1 && $replaySession !== '' && $replayToken !== '' && !$r2['fatal'],
    'S13a replayed single-use submission token rejected; exactly one Draft from the original submission');
// S13b: a legitimate second intention from a freshly rendered form (fresh
// token) is still allowed; no one-Draft-per-order uniqueness is imposed.
$r3 = $runWorker($leaderA, ['product_id' => $productA2, 'daily_order_id' => $orderA2, 'shortage_qty' => 5, 'required_date' => $today]);
$check($draftCount($productA2) === $before + 2 && !$r3['fatal'],
    'S13b fresh-token second intention allowed (no uniqueness rule imposed)');

// S16/S17: builder-direct (administrative path) NULL-owned preservation +
// foreign-product rejection.
$beforeNull = $draftCount($productNull);
$rb = $runBuilder($leaderA, ['product_id' => $productNull, 'shortage_qty' => 3]);
$nullRow = $latestDraft($productNull);
$diag('s16_builder', trim($rb['out']));
$check($draftCount($productNull) === $beforeNull + 1 && ($nullRow['organization_id'] ?? null) === null,
    'S16 administrative builder preserves legitimate NULL-owned product (organization_id stays NULL)', json_encode($nullRow));
$beforeB = $draftCount($productB);
$rb2 = $runBuilder($leaderA, ['product_id' => $productB, 'daily_order_id' => $orderB, 'shortage_qty' => 3, 'required_date' => $today]);
$diag('s17_builder', trim($rb2['out']));
$check($draftCount($productB) === $beforeB && $rb2['created'] === 0,
    'S17 administrative builder rejects foreign-organization product, no plan persisted');

// S14: existing Draft recovery plans do not block a further valid draft (observed)
$diag('draft_counts', [
    'productA' => $draftCount($productA),
    'productA2' => $draftCount($productA2),
    'productB' => $draftCount($productB),
]);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
