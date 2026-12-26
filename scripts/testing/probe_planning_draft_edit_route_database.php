<?php
declare(strict_types=1);

/**
 * Prepared governed disposable-database qualification for Production
 * Planning Slice 2: governed Draft editing via
 * POST /u/production/plan/edit (unsubmitted, unlocked, unpinned Drafts;
 * whitelisted fields plan_date/planned_qty/machine_id/notes).
 *
 * STATUS: PREPARED, NOT EXECUTED. Draft-editing route qualification is an
 * additional proposed scope in the pending consolidated Owner
 * authorization request (not granted). Assertions encode the REQUIRED
 * contract.
 *
 * Worker mode (argv[1]=worker, argv[2]=base64 JSON {user_id, handle,
 * post, omit_csrf}): authenticated session, CSRF token, real Router
 * dispatch to /u/production/plan/edit.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: planning draft-edit qualification unavailable: {$e->getMessage()}\n";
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
    $_SESSION['user_id'] = (int)($spec['user_id'] ?? 0);
    $_GET['u_username'] = (string)($spec['handle'] ?? '');
    $_POST = is_array($spec['post'] ?? null) ? $spec['post'] : [];
    $_POST['csrf'] = !empty($spec['omit_csrf']) ? 'invalid-token' : \App\Core\Auth::csrfToken();
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/u/' . (string)($spec['handle'] ?? '') . '/production/plan/edit';
    register_shutdown_function(static function (): void {
        echo 'WORKER_FLASH ' . json_encode([
            'ok' => $_SESSION['operator_production_flash_ok'] ?? null,
            'err' => $_SESSION['operator_production_flash_err'] ?? null,
            'old' => $_SESSION['operator_plan_edit_old'] ?? null,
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
    $router->dispatch('POST', '/u/production/plan/edit');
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
$productsFixture = APP_ROOT . '/storage/draftedit-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.workflow', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Workflow/migrations');
$migration->runMigrations('manufacturing.coverage', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Coverage/migrations');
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
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['DEA-A-' . $suffix, 'DraftEdit org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['DEA-B-' . $suffix, 'DraftEdit org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $handle, int $orgId, string $accessProfiles) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', '', 'production,coverage', 'production', $accessProfiles]
    );
    return $id;
};
$leader = $makeUser('deleader', $orgA, 'production_operations');
$viewer = $makeUser('deviewer', $orgA, '');
$foreignLeader = $makeUser('deforeign', $orgB, 'production_operations');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DraftEdit Product A', 'DEA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DraftEdit Product B', 'DEB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['DEM-A-' . $suffix, 'DraftEdit Machine A', $orgA, 'Available']);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['DEM-A2-' . $suffix, 'DraftEdit Machine A2', $orgA, 'Available']);
$machineA2 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['DEM-B-' . $suffix, 'DraftEdit Machine B', $orgB, 'Available']);
$machineB = (int)DB::conn()->insert_id;

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    DB::query('INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')', array_values($use));
    return (int)DB::conn()->insert_id;
};
$makePlan = static function (array $overrides) use ($insertFiltered, $productA, $machineA, $orgA): int {
    return $insertFiltered('production_plans', array_merge([
        'plan_date' => date('Y-m-d'), 'machine_id' => $machineA, 'product_id' => $productA,
        'organization_id' => $orgA, 'planned_qty' => 25, 'sequence_no' => 1,
        'status' => 'Draft', 'approval_status' => 'Draft', 'plan_type' => 'Manual',
        'coverage_pct' => 0, 'shortage_qty' => 4, 'auto_created' => 0, 'notes' => 'orig',
    ], $overrides));
};
$draftA = $makePlan([]);
$draftLocked = $makePlan(['locked_at' => date('Y-m-d H:i:s')]);
$draftSubmitted = $makePlan(['approval_status' => 'Pending Approval']);
$draftPinned = $makePlan(['mold_revision_id' => 999001]);
$foreignDraft = $makePlan(['product_id' => $productB, 'machine_id' => $machineB, 'organization_id' => $orgB]);

$handles = [
    $leader => 'deleader' . $suffix,
    $viewer => 'deviewer' . $suffix,
    $foreignLeader => 'deforeign' . $suffix,
];
$runRoute = static function (int $userId, array $post, bool $omitCsrf = false) use ($handles, $suffix): array {
    $post += ['redirect_to' => '/u/' . $handles[$userId] . '/production?production_plan_id=' . ($post['plan_id'] ?? 0)];
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'handle' => $handles[$userId],
        'post' => $post,
        'omit_csrf' => $omitCsrf,
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' worker ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    $flash = null;
    if (preg_match('/WORKER_FLASH (\{.*\})/', $out, $mm)) {
        $flash = json_decode($mm[1], true);
    }
    return ['out' => $out, 'flash' => $flash, 'fatal' => str_contains($out, 'WORKER_FATAL')];
};
$rowOf = static fn (int $id): array => DB::fetchOne('SELECT * FROM production_plans WHERE id=?', [$id]) ?: [];

// E1: authorized edit persists whitelisted fields only.
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => date('Y-m-d', strtotime('+2 days')), 'planned_qty' => 40, 'machine_id' => $machineA, 'notes' => 'updated']);
$diag('e1_worker', trim($r['out']));
$row = $rowOf($draftA);
$check(abs(((float)($row['planned_qty'] ?? 0)) - 40.0) < 0.001 && ($row['notes'] ?? '') === 'updated'
    && ($row['status'] ?? '') === 'Draft' && ($row['approval_status'] ?? '') === 'Draft' && !$r['fatal'] && ($r['flash']['ok'] ?? null) !== null,
    'E1 authorized unlocked Draft edit persisted (qty/notes), governance unchanged', json_encode($row));

// E2: admitted machine change persisted.
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => (string)$row['plan_date'], 'planned_qty' => 40, 'machine_id' => $machineA2, 'notes' => 'updated']);
$check((int)($rowOf($draftA)['machine_id'] ?? 0) === $machineA2 && !$r['fatal'],
    'E2 admitted machine change persisted');

// E3: foreign machine change rejected, unchanged.
$before = $rowOf($draftA);
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => (string)$before['plan_date'], 'planned_qty' => 41, 'machine_id' => $machineB, 'notes' => 'x']);
$check(($rowOf($draftA)['planned_qty'] ?? '') === ($before['planned_qty'] ?? '') && ($r['flash']['ok'] ?? null) === null && !$r['fatal'],
    'E3 foreign-machine change rejected, no persistence');

// E4: unauthorized actor (no can_mutate) rejected.
$r = $runRoute($viewer, ['plan_id' => $draftA, 'plan_date' => date('Y-m-d'), 'planned_qty' => 99, 'machine_id' => $machineA, 'notes' => 'x']);
$check(($rowOf($draftA)['planned_qty'] ?? '') === ($before['planned_qty'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'E4 unauthorized actor edit rejected');

// E5: foreign plan rejected.
$beforeF = $rowOf($foreignDraft);
$r = $runRoute($leader, ['plan_id' => $foreignDraft, 'plan_date' => date('Y-m-d'), 'planned_qty' => 99, 'machine_id' => $machineB, 'notes' => 'x']);
$check(($rowOf($foreignDraft)['planned_qty'] ?? '') === ($beforeF['planned_qty'] ?? '') && ($r['flash']['ok'] ?? null) === null,
    'E5 foreign-organization plan edit rejected');

// E6: submitted plan not editable through this path.
$r = $runRoute($leader, ['plan_id' => $draftSubmitted, 'plan_date' => date('Y-m-d'), 'planned_qty' => 99, 'machine_id' => $machineA, 'notes' => 'x']);
$check((float)($rowOf($draftSubmitted)['planned_qty'] ?? 0) === 25.0 && ($r['flash']['ok'] ?? null) === null,
    'E6 submitted plan edit rejected');

// E7: locked Draft rejected.
$r = $runRoute($leader, ['plan_id' => $draftLocked, 'plan_date' => date('Y-m-d'), 'planned_qty' => 99, 'machine_id' => $machineA, 'notes' => 'x']);
$check((float)($rowOf($draftLocked)['planned_qty'] ?? 0) === 25.0 && ($r['flash']['ok'] ?? null) === null,
    'E7 locked Draft edit rejected');

// E8: pinned plan rejected.
$r = $runRoute($leader, ['plan_id' => $draftPinned, 'plan_date' => date('Y-m-d'), 'planned_qty' => 99, 'machine_id' => $machineA, 'notes' => 'x']);
$check((float)($rowOf($draftPinned)['planned_qty'] ?? 0) === 25.0 && ($r['flash']['ok'] ?? null) === null,
    'E8 IPM-pinned plan excluded from edit slice');

// E9: invalid qty/date rejected with old-input preservation.
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => 'not-a-date', 'planned_qty' => -5, 'machine_id' => $machineA2, 'notes' => 'bad']);
$diag('e9_worker', trim($r['out']));
$check(($r['flash']['ok'] ?? null) === null && is_array($r['flash']['old'] ?? null) && (int)($r['flash']['old']['plan_id'] ?? 0) === $draftA,
    'E9 invalid date/qty rejected, old input preserved for repopulation');

// E10: crafted governance/org fields cannot modify protected attribution.
$before = $rowOf($draftA);
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => (string)$before['plan_date'], 'planned_qty' => (string)$before['planned_qty'], 'machine_id' => $machineA2, 'notes' => 'crafted',
    'status' => 'Completed', 'approval_status' => 'Approved', 'workflow_state' => 'approved', 'organization_id' => $orgB, 'coverage_pct' => 99, 'shortage_qty' => 0]);
$row = $rowOf($draftA);
$check(($row['status'] ?? '') === 'Draft' && ($row['approval_status'] ?? '') === 'Draft'
    && (int)($row['organization_id'] ?? 0) === $orgA && (float)($row['coverage_pct'] ?? -1) === 0.0,
    'E10 crafted governance/org/system fields ignored (whitelist only)', json_encode($row));

// E11: invalid CSRF rejected.
$before = $rowOf($draftA);
$r = $runRoute($leader, ['plan_id' => $draftA, 'plan_date' => date('Y-m-d'), 'planned_qty' => 77, 'machine_id' => $machineA2, 'notes' => 'x'], true);
$check(($rowOf($draftA)['planned_qty'] ?? '') === ($before['planned_qty'] ?? ''),
    'E11 invalid CSRF rejected, no persistence');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
