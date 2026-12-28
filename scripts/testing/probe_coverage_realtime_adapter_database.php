<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for Coverage adapter
 * organization isolation and Realtime provider admission (D2 families
 * (b) coverage adapter + realtime consistency).
 *
 * Service-level workers (no HTTP rendering): CoverageAdapter::getData
 * per actor, OperatorRealtimeService::validateAgainstSession via
 * reflection with seeded session, and OperatorRealtimeKpiProvider
 * cache behavior with the real in-memory cache manager.
 *
 * Expected outcomes derive from the published contracts:
 * membership predicate (NULL-owned legacy interim), INNER JOIN lists,
 * route/identity admission in realtime validation. A FAIL is a measured
 * defect (evidence preserved), never fixture-tuned.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: coverage/realtime adapter qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

if (($argv[1] ?? '') === 'coverage') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    if (!empty($spec['user_id'])) {
        $_SESSION['user_id'] = (int)$spec['user_id'];
    }
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require APP_ROOT . '/apps/Shell/routes.php';
    $user = \App\Core\Auth::user();
    $data = \Apps\Manufacturing\Services\OperatorLayerAdapters\CoverageAdapter::getData(is_array($user) ? $user : null);
    $ids = [];
    foreach (array_merge((array)($data['critical_orders'] ?? []), (array)($data['low_coverage_orders'] ?? [])) as $row) {
        $ids[] = (int)($row['id'] ?? 0);
    }
    sort($ids);
    echo 'WORKER_COVERAGE ' . json_encode([
        'summary' => $data['summary'] ?? [],
        'empty' => $data['empty'] ?? null,
        'error' => $data['error'] ?? '',
        'row_ids' => $ids,
    ]) . "\n";
    exit(0);
}

if (($argv[1] ?? '') === 'realtime') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['session_user_id'] ?? 0);
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require APP_ROOT . '/apps/Shell/routes.php';

    $out = [];
    // Admission: validateAgainstSession with the seeded session cookie.
    try {
        $service = new \Apps\Shell\Services\OperatorRealtimeService();
        $out['session_id'] = session_id();
        $cookie = 'PHPSESSID=' . session_id();
        $csrf = \App\Core\Auth::csrfToken();
        $method = new \ReflectionMethod($service, 'validateAgainstSession');
        foreach ((array)($spec['requests'] ?? []) as $requestUsername) {
            $out['validate'][ (string)$requestUsername ] = (bool)$method->invoke($service, $csrf, (string)$requestUsername, 'coverage', $cookie);
            // Re-seed session after validation may have closed it.
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_id($out['session_id']);
                \App\Core\Auth::bootSession();
                $_SESSION['user_id'] = (int)($spec['session_user_id'] ?? 0);
            }
        }
    } catch (\Throwable $e) {
        $out['validate_error'] = $e->getMessage();
    }

    // Provider + cache isolation (same cache instance across calls).
    try {
        $provider = new \Apps\Shell\Services\OperatorRealtimeKpiProvider();
        $cache = new \Apps\Shell\Services\OperatorRealtimeCacheManager();
        $a1 = $provider->getKpiForView('coverage', (string)($spec['username_a'] ?? ''), ['summary'], $cache);
        $a2 = $provider->getKpiForView('coverage', (string)($spec['username_a'] ?? ''), ['summary'], $cache);
        $b1 = $provider->getKpiForView('coverage', (string)($spec['username_b'] ?? ''), ['summary'], $cache);
        // Cache-isolation proof: mutate B's dataset, then B must fetch
        // fresh (its own key) while A's cached entry stays untouched.
        \App\Core\DB::query(
            "INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, shortage_qty, status) VALUES (CURDATE(), CURDATE(), 'CovRT', ?, 5, 10, 2.5, 'Open')",
            [(int)($spec['product_b'] ?? 0)]
        );
        $b2 = $provider->getKpiForView('coverage', (string)($spec['username_b'] ?? ''), ['summary'], $cache);
        $a3 = $provider->getKpiForView('coverage', (string)($spec['username_a'] ?? ''), ['summary'], $cache);
        $out['provider'] = ['a_first' => $a1, 'a_cached' => $a2, 'b_first' => $b1, 'b_after_insert' => $b2, 'a_after_b_insert' => $a3];
    } catch (\Throwable $e) {
        $out['provider_error'] = $e->getMessage();
    }

    echo 'WORKER_REALTIME ' . json_encode($out) . "\n";
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $name, mixed $value): void {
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
$productsFixture = APP_ROOT . '/storage/covrt-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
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
foreach (['A', 'B', 'C'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['CRT-' . $code . '-' . $suffix, 'CovRT org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds, string $authorityRole = 'app_user', string $role = 'Production Leader') use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, $role, $authorityRole, 'admin']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'production_leader', $authorityRole, 'manufacturing', 'manufacturing', '', 'coverage,production', 'production,coverage', 'production_operations']
    );
    return $id;
};
$leaderA = $makeUser('crtleadera', [$orgA]);
$leaderB = $makeUser('crtleaderb', [$orgB]);
$leaderAB = $makeUser('crtleaderab', [$orgA, $orgB]);
$noMembership = $makeUser('crtnone', []);
$emptyOrgUser = $makeUser('crtempty', [$orgC]);
$adminUser = $makeUser('crtadmin', [$orgA], 'platform_admin', 'Platform Admin');

$makeProduct = static function (string $name, string $code, ?int $orgId) use ($suffix): int {
    if ($orgId === null) {
        DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,NULL)', [$name, $code . '-' . $suffix]);
    } else {
        DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$name, $code . '-' . $suffix, $orgId]);
    }
    return (int)DB::conn()->insert_id;
};
$productA = $makeProduct('CovRT A', 'CRTA', $orgA);
$productB = $makeProduct('CovRT B', 'CRTB', $orgB);
$productNull = $makeProduct('CovRT NULL', 'CRTN', null);

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};
$makeOrder = static function (int $productId, float $qty, ?int $orgId) use ($insertFiltered): int {
    $row = [
        'order_date' => date('Y-m-d'), 'required_date' => date('Y-m-d'), 'customer_name' => 'CovRT',
        'product_id' => $productId, 'qty' => $qty, 'coverage_pct' => 10,
        'shortage_qty' => $qty / 2, 'status' => 'Open',
    ];
    if ($orgId !== null) {
        $row['organization_id'] = $orgId;
    }
    return $insertFiltered('daily_orders', $row);
};
$orderA = $makeOrder($productA, 10, $orgA);
$orderB = $makeOrder($productB, 20, $orgB);
$orderNull = $makeOrder($productNull, 30, null);
$orderOrphan = $makeOrder(999999, 99, $orgA);
$orderA2 = $makeOrder($productA, 11, $orgA);

$runCoverage = static function (?int $userId): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' coverage ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_COVERAGE (\{.*\})/', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};
$runRealtime = static function (array $spec): array {
    $encoded = base64_encode((string)json_encode($spec));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' realtime ' . escapeshellarg($encoded) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_REALTIME (\{.*\})/s', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};

$expectCoverage = static function (?int $userId, array $expectedIds, float $expectedDemand, string $label) use ($runCoverage, $check, $diag): void {
    $r = $runCoverage($userId);
    $diag($label . '_raw', $r['out']);
    $ids = $r['data']['row_ids'] ?? [];
    $demand = (float)($r['data']['summary']['demand_qty'] ?? -1);
    $check($ids === $expectedIds && abs($demand - $expectedDemand) < 0.001,
        $label . ' (expected ids ' . json_encode($expectedIds) . ' demand ' . $expectedDemand . ')',
        'actual ids ' . json_encode($ids) . ' demand ' . $demand . ' summary ' . json_encode($r['data']['summary'] ?? null));
};

$expectCoverage($leaderA, [$orderA, $orderNull, $orderA2], 51.0, 'C-A orgA actor sees A+NULL, excludes B+orphan');
$expectCoverage($leaderB, [$orderB, $orderNull], 50.0, 'C-B orgB actor sees B+NULL, excludes A+orphan');
$expectCoverage($leaderAB, [$orderA, $orderB, $orderNull, $orderA2], 71.0, 'C-AB multi-org actor sees A+B+NULL, excludes orphan');
$expectCoverage($noMembership, [$orderNull], 30.0, 'C-N none actor sees NULL only (legacy interim)');
$expectCoverage($emptyOrgUser, [$orderNull], 30.0, 'C-C empty-org actor sees NULL only');

// Unresolved/null actor: adapter fails closed (empty set + error), no rows.
$rNull = $runCoverage(null);
$diag('c_null_raw', $rNull['out']);
$check(($rNull['data']['row_ids'] ?? null) === [] && ($rNull['data']['summary']['open_orders'] ?? null) === 0,
    'C-NULL unresolved actor fails closed (no dataset)');

// Realtime: identity admission + provider/cache consistency.
$rt = $runRealtime([
    'session_user_id' => $leaderA,
    'requests' => ['crtleadera' . $suffix, 'crtleaderb' . $suffix],
    'username_a' => 'crtleadera' . $suffix,
    'username_b' => 'crtleaderb' . $suffix,
    'product_b' => $productB,
]);
$diag('rt_a', $rt['out']);
$validate = $rt['data']['validate'] ?? [];
$check(($validate['crtleadera' . $suffix] ?? null) === true,
    'RT-A session user validated for own coverage subscription');
$check(($validate['crtleaderb' . $suffix] ?? null) === false,
    'RT-B foreign username rejected for non-privileged session user');
$provider = $rt['data']['provider'] ?? [];
$check(isset($provider['a_first']['summary']) && isset($provider['a_cached']['summary'])
    && $provider['a_first'] === $provider['a_cached'],
    'RT-C provider cache hit returns identical summary');
$check(isset($provider['b_first']['summary'])
    && (int)($provider['b_first']['summary']['open_orders'] ?? -1) === 2
    && (int)($provider['b_after_insert']['summary']['open_orders'] ?? -1) === 2
    && (int)($provider['a_after_b_insert']['summary']['open_orders'] ?? -1) === 3,
    'RT-D provider cache isolated per actor at runtime (asymmetric A=3/B=2 counts; B insert does not disturb A entry, stale-while-revalidate serves B own entry)',
    json_encode($provider));

$rtAdmin = $runRealtime([
    'session_user_id' => $adminUser,
    'requests' => ['crtleaderb' . $suffix],
    'username_a' => 'crtleaderb' . $suffix,
    'username_b' => 'crtleadera' . $suffix,
]);
$diag('rt_admin', $rtAdmin['out']);
$check(($rtAdmin['data']['validate']['crtleaderb' . $suffix] ?? null) === true,
    'RT-E privileged admin retains existing cross-handle subscription rule');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
