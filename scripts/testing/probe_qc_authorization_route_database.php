<?php
declare(strict_types=1);

/**
 * Prepared governed disposable-database qualification for QC authorization
 * boundaries in the operator layer:
 *  - POST /u/work-entry approval/qc_report (must be absent: no direct
 *    approval_status mutation bypassing confined QC governance)
 *  - POST /u/processing/qc/status transitions (verify / approve-by-authority
 *    require qc_entries.leader.view in addition to processing scope)
 *
 * STATUS: PREPARED, NOT EXECUTED. Execution is withheld pending an Owner
 * grant extending OWNER-DEC-20261225T124536Z-01 enumeration to QC route
 * qualification families (requested 2026-12-26; see
 * docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md). Assertions encode the
 * REQUIRED contract; a FAIL line at execution time is a measured defect.
 *
 * Parent mode: fixtures + assertions. Worker mode (argv[1]=worker,
 * argv[2]=base64 JSON {user_id, handle, route, post}): authenticated
 * session, CSRF token, real Router dispatch; dumps session flash at
 * shutdown (closures terminate via redirect exit).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: QC authorization route qualification unavailable: {$e->getMessage()}\n";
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
    $route = (string)($spec['route'] ?? '/u/work-entry');
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = $route;
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'we' => $_SESSION['we_flash'] ?? null,
            'processing_err' => $_SESSION['operator_processing_flash_err'] ?? null,
            'processing_ok' => $_SESSION['operator_processing_flash_ok'] ?? null,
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
    $diagUser = \App\Core\Auth::user();
    echo 'WORKER_DIAG leader_view=' . json_encode(\App\Core\AclPolicy::canAny(['qc_entries.leader.view'], is_array($diagUser) ? $diagUser : null)) . "\n";
    try {
        $diagCtx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext(is_array($diagUser) ? $diagUser : []);
        echo 'WORKER_DIAG ctx=' . json_encode([
            'authority_role' => $diagCtx['authority_role'] ?? null,
            'legacy_role' => $diagCtx['legacy_role'] ?? null,
            'access_profiles' => $diagCtx['access_profiles'] ?? null,
            'permissions' => $diagCtx['permissions'] ?? null,
            'dashboard_type' => $diagCtx['dashboard_type'] ?? null,
        ]) . "\n";
    } catch (\Throwable $e) {
        echo 'WORKER_DIAG ctx_error=' . $e->getMessage() . "\n";
    }
    unset($diagUser);
    $router->dispatch('POST', $route);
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
$productsFixture = APP_ROOT . '/storage/qcauth-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.qc_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations');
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
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['QCA-A-' . $suffix, 'QCAuth org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['QCA-B-' . $suffix, 'QCAuth org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $key, string $handle, int $orgId, string $dashboardType, string $accessProfiles, string $moduleVisibility) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, ucwords(str_replace('_', ' ', $dashboardType)), 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, $dashboardType, 'app_user', 'manufacturing', 'manufacturing', '', 'processing,work-entry,production,qc', $moduleVisibility, $accessProfiles]
    );
    return $id;
};

$qcLeader = $makeUser('leader', 'qcleader', $orgA, 'qc_leader', 'qc_coordination', 'qc,processing,production');
$qcWorker = $makeUser('worker', 'qcworker', $orgA, 'my_work', 'qc_operations', 'qc,processing,production');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['QCAuth Product A', 'QCA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['QCAuth Product B', 'QCB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;

$makeEntry = static function (int $productId, string $type) use (&$suffix): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qc_entries'");
    $names = array_column($cols, 'COLUMN_NAME');
    $row = ['product_id' => $productId, 'qc_type' => $type, 'checked_qty' => 10, 'pass_qty' => 9, 'fail_qty' => 1, 'approval_status' => 'Open', 'status' => 'Open'];
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    DB::query('INSERT INTO qc_entries (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')', array_values($use));
    return (int)DB::conn()->insert_id;
};
$entryA = $makeEntry($productA, 'Final');
$entryB = $makeEntry($productB, 'Final');

$makePlan = static function (int $productId, string $status): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qc_plans'");
    $names = array_column($cols, 'COLUMN_NAME');
    $row = ['product_id' => $productId, 'status' => $status, 'planned_qty' => 100, 'priority' => 'Normal'];
    if (in_array('plan_date', $names, true)) {
        $row['plan_date'] = date('Y-m-d');
    }
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    DB::query('INSERT INTO qc_plans (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')', array_values($use));
    return (int)DB::conn()->insert_id;
};
$planA1 = $makePlan($productA, 'System Generated');
$planA2 = $makePlan($productA, 'Verified by QC');
$planB = $makePlan($productB, 'System Generated');

$handles = [$qcLeader => 'qcleader' . $suffix, $qcWorker => 'qcworker' . $suffix];
$runWorker = static function (int $userId, string $route, array $post) use ($handles): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'handle' => $handles[$userId],
        'route' => $route,
        'post' => $post,
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$entryApproval = static fn (int $id): string => (string)(DB::fetchOne('SELECT approval_status FROM qc_entries WHERE id=?', [$id])['approval_status'] ?? '');
$planStatus = static fn (int $id): string => (string)(DB::fetchOne('SELECT status FROM qc_plans WHERE id=?', [$id])['status'] ?? '');

// W1-W3: crafted Work Entry qc_report approvals must be rejected for every
// actor (path removed); no approval_status persistence.
foreach ([['W1', $qcLeader, $entryA], ['W2', $qcWorker, $entryA], ['W3', $qcLeader, $entryB]] as [$label, $uid, $entryId]) {
    $before = $entryApproval($entryId);
    $r = $runWorker($uid, '/u/work-entry', ['action' => 'approval', 'type' => 'qc_report', 'qc_id' => $entryId, 'decision' => 'Approved', 'notes' => 'probe']);
    $diag($label . '_worker', trim($r['out']));
    $check($entryApproval($entryId) === $before && !$r['fatal'],
        $label . ' crafted Work Entry qc_report approval rejected, approval_status unchanged');
}

// Q1: worker self-verify rejected (leader gate).
$before = $planStatus($planA1);
$r = $runWorker($qcWorker, '/u/processing/qc/status', ['qc_plan_id' => $planA1, 'new_status' => 'verified by qc', 'redirect_to' => '/u/x/processing']);
$diag('Q1_worker', trim($r['out']));
$check($planStatus($planA1) === $before && !$r['fatal'],
    'Q1 qc_operations worker cannot verify QC plan (leader authority required)');

// Q2: leader verify accepted.
$r = $runWorker($qcLeader, '/u/processing/qc/status', ['qc_plan_id' => $planA1, 'new_status' => 'verified by qc', 'redirect_to' => '/u/x/processing']);
$diag('Q2_worker', trim($r['out']));
$check(strtolower($planStatus($planA1)) === 'verified by qc' && !$r['fatal'],
    'Q2 authorized QC leader verification accepted');

// Q3: leader approve-by-authority accepted.
$r = $runWorker($qcLeader, '/u/processing/qc/status', ['qc_plan_id' => $planA2, 'new_status' => 'approved by authority', 'redirect_to' => '/u/x/processing']);
$diag('Q3_worker', trim($r['out']));
$check(strtolower($planStatus($planA2)) === 'approved by authority' && !$r['fatal'],
    'Q3 authorized QC leader approve-by-authority accepted');

// Q4: worker approve-by-authority rejected.
$planA3 = $makePlan($productA, 'Verified by QC');
$before = $planStatus($planA3);
$r = $runWorker($qcWorker, '/u/processing/qc/status', ['qc_plan_id' => $planA3, 'new_status' => 'approved by authority', 'redirect_to' => '/u/x/processing']);
$diag('Q4_worker', trim($r['out']));
$check($planStatus($planA3) === $before && !$r['fatal'],
    'Q4 qc_operations worker cannot approve-by-authority');

// Q5: foreign-organization plan rejected for org-A leader.
$before = $planStatus($planB);
$r = $runWorker($qcLeader, '/u/processing/qc/status', ['qc_plan_id' => $planB, 'new_status' => 'verified by qc', 'redirect_to' => '/u/x/processing']);
$diag('Q5_worker', trim($r['out']));
$check($planStatus($planB) === $before && !$r['fatal'],
    'Q5 foreign-organization QC plan rejected for out-of-org leader');

// Q6: invalid lifecycle transition rejected (system generated -> approved).
$planA4 = $makePlan($productA, 'System Generated');
$before = $planStatus($planA4);
$r = $runWorker($qcLeader, '/u/processing/qc/status', ['qc_plan_id' => $planA4, 'new_status' => 'approved by authority', 'redirect_to' => '/u/x/processing']);
$diag('Q6_worker', trim($r['out']));
$check($planStatus($planA4) === $before && !$r['fatal'],
    'Q6 invalid lifecycle transition rejected, status unchanged');

// Q7: nonexistent plan rejected.
$r = $runWorker($qcLeader, '/u/processing/qc/status', ['qc_plan_id' => 999999999, 'new_status' => 'verified by qc', 'redirect_to' => '/u/x/processing']);
$diag('Q7_worker', trim($r['out']));
$check(!$r['fatal'],
    'Q7 nonexistent QC plan rejected without fatal');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
