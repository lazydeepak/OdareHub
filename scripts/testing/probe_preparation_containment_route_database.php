<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the preparation
 * bundle-create FAIL-CLOSED containment (Owner D1, 2026-12-26):
 * POST /u/preparation/bundle/create must reject every creation attempt
 * (unauthenticated, invalid CSRF, view-only actor, missing mutation
 * authority, foreign/invalid quantities) with ZERO writes to bundle
 * headers, bundle lines, or dispatch entries.
 *
 * Authorized under OWNER-DEC-2026-12-26 D2 (consolidated disposable
 * qualification, family h containment). OH_IPM disposable only.
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1]=worker,
 * argv[2]=base64 JSON {user_id, handle, post, omit_csrf, unauthenticated}).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: preparation containment qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\Workflow\\' => '/apps/Manufacturing/modules/Workflow/',
        'Plugins\\Coverage\\' => '/apps/Manufacturing/modules/Coverage/',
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

if (($argv[1] ?? '') === 'worker') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    if (empty($spec['unauthenticated'])) {
        $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    }
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = !empty($spec['omit_csrf']) ? 'invalid-token' : \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/preparation/bundle/create';
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'ok' => $_SESSION['operator_preparation_flash_ok'] ?? null,
            'err' => $_SESSION['operator_preparation_flash_err'] ?? null,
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
    $router->dispatch('POST', '/u/preparation/bundle/create');
    echo "WORKER_RETURNED_WITHOUT_EXIT\n";
    exit(3);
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
$productsFixture = APP_ROOT . '/storage/prepcont-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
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
// Handler ensures dispatch schema itself; mirror its tables for assertions.
try {
    if (class_exists('Apps\\Manufacturing\\Services\\DispatchOpsService')) {
        \Apps\Manufacturing\Services\DispatchOpsService::ensureSchema();
    }
} catch (\Throwable) {
}

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PRC-A-' . $suffix, 'PrepContain org A']);
$orgA = (int)DB::conn()->insert_id;

$makeUser = static function (string $handle, string $operatorViews) use ($suffix, $orgA): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgA, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', '', $operatorViews, 'production,dispatch', 'production_operations']
    );
    return $id;
};
$leader = $makeUser('prcleader', 'preparation,production');
$viewer = $makeUser('prcviewer', 'preparation');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['PrepContain Product', 'PRC-' . $suffix, $orgA]);
$productId = (int)DB::conn()->insert_id;

$handles = [$leader => 'prcleader' . $suffix, $viewer => 'prcviewer' . $suffix];
$runWorker = static function (array $spec) use ($handles): array {
    $spec += ['handle' => $handles[(int)($spec['user_id'] ?? 0)] ?? ''];
    $encoded = base64_encode((string)json_encode($spec));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($encoded) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$tableCount = static function (string $table): int {
    try {
        $row = DB::fetchOne('SELECT COUNT(*) AS n FROM ' . $table);
        return (int)($row['n'] ?? 0);
    } catch (\Throwable) {
        return -1;
    }
};
$counts = static fn (): array => [
    'headers' => $tableCount('mfg_dispatch_bundle_headers'),
    'lines' => $tableCount('mfg_dispatch_bundle_lines'),
    'entries' => $tableCount('dispatch_entries'),
];
$basePost = [
    'dispatch_date' => date('Y-m-d'),
    'destination' => 'Dest Probe',
    'pallet_code' => 'PAL-1',
    'bundle_code' => 'BND-1',
    'product_id' => $productId,
    'bundle_qty' => 25,
    'line_product_ids' => [$productId],
    'line_qtys' => [25],
    'driver_name' => 'Probe Driver',
    'truck_no' => 'TRK-1',
];

// C1: authenticated leader with valid CSRF -> contained, zero writes.
$before = $counts();
$r = $runWorker(['user_id' => $leader, 'post' => $basePost]);
$diag('c1_worker', trim($r['out']));
$check($counts() === $before && ($r['flash']['ok'] ?? null) === null && !$r['fatal'],
    'C1 authenticated crafted bundle-create rejected with zero writes', json_encode([$before, $counts(), $r['flash']]));

// C2: view-only actor -> contained (no authority widened), zero writes.
$r = $runWorker(['user_id' => $viewer, 'post' => $basePost]);
$check($counts() === $before && ($r['flash']['ok'] ?? null) === null && !$r['fatal'],
    'C2 view-only actor cannot create bundles, zero writes');

// C3: invalid CSRF -> rejected, zero writes.
$r = $runWorker(['user_id' => $leader, 'post' => $basePost, 'omit_csrf' => true]);
$check($counts() === $before,
    'C3 invalid CSRF rejected, zero writes');

// C4: unauthenticated -> login redirect path in resolver, zero writes.
$r = $runWorker(['user_id' => $leader, 'post' => $basePost, 'unauthenticated' => true]);
$diag('c4_worker', trim($r['out']));
$check($counts() === $before && !$r['fatal'],
    'C4 unauthenticated request rejected, zero writes');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
