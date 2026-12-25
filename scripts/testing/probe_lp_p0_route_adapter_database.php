<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the LP-P0 HTTP route
 * boundary: POST /u/production/plan/create through the real Shell route
 * closure (apps/Shell/routes.php) with raw malformed mold/revision input.
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1]=worker,
 * argv[2]=base64 JSON {user_id, handle, post}): authenticated session,
 * CSRF token, real Router dispatch; dumps session flash at shutdown
 * (the closure terminates via redirect exit).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: LP-P0 route-adapter authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/production/plan/create';
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'err' => $_SESSION['operator_production_flash_err'] ?? null,
            'ok' => $_SESSION['operator_production_flash_ok'] ?? null,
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
    echo 'WORKER_DIAG logged_in=' . json_encode(\App\Core\Auth::isLoggedIn()) . ' user=' . json_encode(\App\Core\Auth::user()) . "\n";
    echo 'WORKER_DIAG route_registered=' . json_encode(isset($routes['POST']['/u/production/plan/create'])) . "\n";
    $diagCtx = \Apps\Platform\Services\UserAssignmentContext::context()->resolveUserContext(is_array(\App\Core\Auth::user()) ? \App\Core\Auth::user() : []);
    echo 'WORKER_DIAG ctx_apps=' . json_encode([
        'active_assigned_apps' => $diagCtx['active_assigned_apps'] ?? null,
        'assigned_apps' => $diagCtx['assigned_apps'] ?? null,
        'authority_role' => $diagCtx['authority_role'] ?? null,
    ]) . "\n";
    echo 'WORKER_DIAG core_apps=' . json_encode(DB::fetchAll("SELECT app_key, status FROM core_apps")) . "\n";
    echo 'WORKER_DIAG app_enabled=' . json_encode(\Plugins\Base\Services\UserDashboardAssignmentService::isAppEnabled('manufacturing')) . "\n";
    try {
        $policy = platform_user_access_policy_contract();
        echo 'WORKER_DIAG can_access_production=' . json_encode($policy->canAccessModule(is_array(\App\Core\Auth::user()) ? \App\Core\Auth::user() : [], 'production')) . "\n";
        $ctx2 = platform_user_context_contract()->resolveUserContext(is_array(\App\Core\Auth::user()) ? \App\Core\Auth::user() : []);
        echo 'WORKER_DIAG scope=' . json_encode($ctx2['scope'] ?? null) . ' module_visibility=' . json_encode($ctx2['module_visibility'] ?? null) . "\n";
    } catch (Throwable $e) {
        echo 'WORKER_DIAG policy_error=' . $e->getMessage() . "\n";
    }
    $router->dispatch('POST', '/u/production/plan/create');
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
$productsFixture = APP_ROOT . '/storage/lpp0-products-' . bin2hex(random_bytes(6));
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

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['LP0-' . $suffix, 'LP-P0 org']);
$orgId = (int)DB::conn()->insert_id;
$handle = 'lp0leader' . $suffix;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['lp0-' . $suffix . '@example.test', 'not-used', $handle, 'Production Leader', 'app_user', 'editor']
);
$leaderId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$leaderId, $orgId, 'active']);
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
    [$leaderId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', '', 'production', 'production', 'production_operations']
);
try {
    DB::query('INSERT INTO user_app_roles (user_id, app_key, operational_role, is_primary) VALUES (?,?,?,1)', [$leaderId, 'manufacturing', 'production_leader']);
} catch (Throwable $e) {
    echo "app-role seed note: {$e->getMessage()}\n";
}
DB::query("CREATE TABLE IF NOT EXISTS core_apps (id INT AUTO_INCREMENT PRIMARY KEY, app_key VARCHAR(80) NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'disabled', UNIQUE KEY uniq_core_apps_app_key (app_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query(
    "INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'"
);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['LP-P0 Product', 'LP0-' . $suffix, $orgId]);
$productId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['LP0-' . $suffix, 'LP-P0 Machine', $orgId, 'Available']);
$machineId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productId, $machineId, $orgId]);
DB::query("UPDATE machines SET operational_state='running', operational_state_updated_at=? WHERE id=?", [date('Y-m-d H:i:s'), $machineId]);
try {
    DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$leaderId, $machineId, $productId, 'production']);
} catch (Throwable $e) {
    echo "scope seed note: {$e->getMessage()}\n";
}

$planCount = static fn (): int => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM production_plans')['c'] ?? 0);
$runWorker = static function (array $post) use ($leaderId, $handle): array {
    $spec = base64_encode((string)json_encode(['user_id' => $leaderId, 'handle' => $handle, 'post' => $post]));
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'worker', $spec], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed', 'flash' => []];
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    $flash = [];
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $m) === 1) {
        $decoded = json_decode($m[1], true);
        $flash = is_array($decoded) ? $decoded : [];
    }
    return ['exit' => $exit, 'out' => $out, 'err' => $err, 'flash' => $flash];
};

$basePost = [
    'plan_date' => date('Y-m-d'),
    'machine_id' => (string)$machineId,
    'product_id' => (string)$productId,
    'planned_qty' => '10',
    'notes' => 'lp-p0 route probe',
];
$expectRouteRejected = static function (array $overrides, string $label) use ($basePost, $runWorker, $planCount, $check): void {
    $before = $planCount();
    $r = $runWorker(array_merge($basePost, $overrides));
    $err = (string)($r['flash']['err'] ?? '');
    $check(str_contains($err, 'revision_incomplete'), $label . ' rejected at HTTP route', $err . ' out=' . trim($r['out']) . ' err=' . trim($r['err']));
    $check($planCount() === $before, $label . ' creates no fallback plan', $planCount() . ' vs ' . $before);
};

$expectRouteRejected(['mold_id' => ['x'], 'mold_revision_id' => '5'], 'array mold_id');
$expectRouteRejected(['mold_id' => '5', 'mold_revision_id' => ['y']], 'array mold_revision_id');
$expectRouteRejected(['mold_id' => '   ', 'mold_revision_id' => '5'], 'whitespace mold_id');
$expectRouteRejected(['mold_id' => 'abc', 'mold_revision_id' => '5'], 'malformed mold_id');

$before = $planCount();
$valid = $runWorker($basePost);
$check(str_contains((string)($valid['flash']['ok'] ?? ''), 'created') || $planCount() === $before + 1,
    'valid scalar ordinary plan reaches service and is created',
    'flash=' . json_encode($valid['flash']) . ' count=' . $planCount() . ' vs ' . $before . ' err=' . trim($valid['err']));
$check($planCount() === $before + 1, 'valid case persists exactly one plan', $planCount() . ' vs ' . ($before + 1));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
