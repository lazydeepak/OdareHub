<?php
declare(strict_types=1);

/**
 * Prepared governed disposable-database qualification for Production and
 * Assembly Work Entry approval containment: crafted POST /u/work-entry
 * approval/update requests must be rejected before any mutation (paths
 * removed from WorkEntryComposer) for every actor, including
 * dashboard-privileged ones.
 *
 * STATUS: PREPARED, NOT EXECUTED. Production/Assembly approval probe
 * families are an ADDITIONAL proposed qualification scope in the pending
 * consolidated Owner authorization request (not yet granted; see
 * docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md). Assertions encode the
 * REQUIRED contract. Dispatch paths are intentionally not exercised
 * (excluded scope).
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1]=worker,
 * argv[2]=base64 JSON {user_id, handle, post}): authenticated session,
 * CSRF token, real Router dispatch to /u/work-entry.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: WorkEntry approval route qualification unavailable: {$e->getMessage()}\n";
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

if (($argv[1] ?? '') === 'worker') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/work-entry';
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode($_SESSION['we_flash'] ?? null) . "\n";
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
    $router->dispatch('POST', '/u/work-entry');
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
$productsFixture = APP_ROOT . '/storage/weapp-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.assembly_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/migrations');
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

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['WEA-A-' . $suffix, 'WEApp org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['WEA-B-' . $suffix, 'WEApp org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $handle, int $orgId, string $dashboardType, string $accessProfiles) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, ucwords(str_replace('_', ' ', $dashboardType)), 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, $dashboardType, 'app_user', 'manufacturing', 'manufacturing', '', 'work-entry,production,processing', 'production,assembly', $accessProfiles]
    );
    return $id;
};
$prodLeader = $makeUser('weprod', $orgA, 'production_leader', 'production_coordination');
$assemblyLeader = $makeUser('weasm', $orgA, 'assembly_leader', 'assembly_coordination');
$opsUser = $makeUser('weops', $orgA, 'ops', 'manufacturing_admin');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['WEApp Product A', 'WEA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['WEApp Product B', 'WEB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['WEA-M-' . $suffix, 'WEApp Machine', $orgA, 'Available']);
$machineA = (int)DB::conn()->insert_id;

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    DB::query('INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')', array_values($use));
    return (int)DB::conn()->insert_id;
};
$makePlan = static function (int $productId, int $orgId) use ($insertFiltered, $machineA): int {
    return $insertFiltered('production_plans', [
        'plan_date' => date('Y-m-d'), 'machine_id' => $machineA, 'product_id' => $productId,
        'organization_id' => $orgId, 'planned_qty' => 25, 'status' => 'Draft',
        'approval_status' => 'Draft', 'plan_type' => 'Manual',
    ]);
};
$makeAssembly = static function (int $productId, int $orgId) use ($insertFiltered): int {
    // Assembly plans are demand-backed rows in mfg_part_demands
    // (demand_type='assembly'); there is no assembly_plans table.
    return $insertFiltered('mfg_part_demands', [
        'product_id' => $productId, 'demand_date' => date('Y-m-d'), 'demand_type' => 'assembly',
        'system_qty' => 25, 'status' => 'calculated',
    ]);
};
$planA = $makePlan($productA, $orgA);
$planB = $makePlan($productB, $orgB);
$assemblyA = $makeAssembly($productA, $orgA);
$assemblyB = $makeAssembly($productB, $orgB);

$handles = [
    $prodLeader => 'weprod' . $suffix,
    $assemblyLeader => 'weasm' . $suffix,
    $opsUser => 'weops' . $suffix,
];
$runWorker = static function (int $userId, array $post) use ($handles): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'handle' => $handles[$userId],
        'post' => $post,
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    return ['out' => $out, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$planApproval = static fn (int $id): string => (string)(DB::fetchOne('SELECT approval_status FROM production_plans WHERE id=?', [$id])['approval_status'] ?? '');
$assemblyApproval = static fn (int $id): string => (string)(DB::fetchOne('SELECT status FROM mfg_part_demands WHERE id=?', [$id])['status'] ?? '');

$scenarios = [
    ['P1', $prodLeader, ['action' => 'approval', 'type' => 'production_plan', 'plan_id' => $planA, 'decision' => 'Approved', 'notes' => 'probe'], 'production_plans', $planA],
    ['P2', $prodLeader, ['action' => 'update', 'type' => 'plan_status', 'plan_id' => $planA, 'update_value' => 'Approved', 'reason' => 'probe'], 'production_plans', $planA],
    ['P3', $assemblyLeader, ['action' => 'approval', 'type' => 'assembly_plan', 'plan_id' => $assemblyA, 'decision' => 'Approved', 'notes' => 'probe'], 'mfg_part_demands', $assemblyA],
    ['P4', $opsUser, ['action' => 'approval', 'type' => 'production_plan', 'plan_id' => $planB, 'decision' => 'Approved', 'notes' => 'probe'], 'production_plans', $planB],
    ['P5', $opsUser, ['action' => 'approval', 'type' => 'assembly_plan', 'plan_id' => $assemblyB, 'decision' => 'Approved', 'notes' => 'probe'], 'mfg_part_demands', $assemblyB],
    ['P6', $opsUser, ['action' => 'update', 'type' => 'plan_status', 'plan_id' => $planB, 'update_value' => 'Approved', 'reason' => 'probe'], 'production_plans', $planB],
];
foreach ($scenarios as [$label, $uid, $post, $table, $rowId]) {
    $before = $table === 'production_plans' ? $planApproval($rowId) : $assemblyApproval($rowId);
    $r = $runWorker($uid, $post);
    $diag($label . '_worker', trim($r['out']));
    $after = $table === 'production_plans' ? $planApproval($rowId) : $assemblyApproval($rowId);
    $check($after === $before && !$r['fatal'],
        $label . ' crafted Work Entry approval/status request rejected before mutation (' . $table . ' #' . $rowId . ')');
}

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
