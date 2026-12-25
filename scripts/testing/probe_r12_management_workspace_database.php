<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for LP-R12 slice 1:
 * DemandExecutionController::managementWorkspace through the real view.
 * Actors: non-admin leader (denied), admin without membership
 * (unavailable), admin with org-A membership (available, org-wide for A).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: R12 qualification authorization unavailable: {$e->getMessage()}\n";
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
use App\Core\View;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/AssemblyPlanService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/StageTransitionService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/DemandExecutionService.php';
require_once APP_ROOT . '/apps/Manufacturing/Controllers/DemandExecutionController.php';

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
$productsFixture = APP_ROOT . '/storage/r12-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.part_machine_map', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.assembly_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations');
$migration->runMigrations('manufacturing.assembly_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/migrations');

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label, string $name) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, $name]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('RA', 'R12 Org Alpha');
$orgB = $insertOrganization('RB', 'R12 Org Beta');

$makeUser = static function (string $label, string $authorityRole, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['r12-' . $label . '-' . $suffix . '@example.test', 'not-used', 'r12' . $label . $suffix, 'Manager', $authorityRole, 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    return $id;
};
$leaderId = $makeUser('leader', 'app_user', [$orgA]);
$adminNoneId = $makeUser('adminnone', 'platform_admin', []);
$adminAId = $makeUser('admina', 'app_admin', [$orgA]);
$orgC = $insertOrganization('RC', 'R12 Org Gamma');
$adminCId = $makeUser('adminc', 'platform_admin', [$orgC]);
$adminMixedId = $makeUser('adminmixed', 'app_admin', [$orgA]);
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$adminMixedId, 'qc_leader', 'app_admin', 'manufacturing', 'manufacturing', 'qc,production']
);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$adminAId, 'app_admin', 'app_admin', 'manufacturing', 'manufacturing', 'qc,assembly,production,dispatch']
);
DB::query(
    "INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'"
);

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$date = date('Y-m-d');
$insertProduct = static function (?int $organizationId, string $label, float $demandQty) use ($date): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, requires_ipm_qc, requires_assembly) VALUES (?,?,?,1,1)',
        [$label, $label . '-' . bin2hex(random_bytes(3)), $organizationId]);
    $id = (int)DB::conn()->insert_id;
    foreach (['production', 'qc', 'assembly'] as $type) {
        DB::query('INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, status) VALUES (?,?,?,?,?)',
            [$id, $date, $type, $demandQty, 'calculated']);
    }
    DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'ready','in_house')", [$id, $date, $demandQty / 10]);
    return $id;
};
$productA = $insertProduct($orgA, 'R12 Alpha Widget', 10.0);
$productB = $insertProduct($orgB, 'R12 Beta Widget', 20.0);
// Assembly-only product in org A (no QC demand): proves per-component denial leaks nothing.
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, requires_ipm_qc, requires_assembly) VALUES (?,?,?,0,1)',
    ['R12 AssemblyOnly Part', 'ASM-' . $suffix, $orgA]);
$productAsmOnly = (int)DB::conn()->insert_id;

// The isolated source root does not stage public/, and the real admin
// wrapper pulls full platform chrome (notifications, menus) outside this
// slice's contract. Stage minimal layout stubs so the probe measures the
// management view body rendered by the real controller (fixture only).
$layoutDir = APP_ROOT . '/public/views/layouts';
if (!is_dir($layoutDir)) {
    mkdir($layoutDir, 0700, true);
}
file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php // probe-staged layout stub\n");
file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php // probe-staged layout stub\n");

$renderManagement = static function (int $userId) use ($actAs): string {
    $actAs($userId);
    $view = new View(APP_ROOT . '/public/views');
    $view->addNamespace('manufacturing', APP_ROOT . '/apps/Manufacturing/Views');
    ob_start();
    try {
        \Apps\Manufacturing\Controllers\DemandExecutionController::managementWorkspace($view);
    } catch (Throwable $e) {
        ob_end_clean();
        return 'RENDER_ERROR: ' . $e->getMessage();
    }
    return (string)ob_get_clean();
};

$deniedOut = $renderManagement($leaderId);
$check(str_contains($deniedOut, 'available to administrators only'), 'non-admin actor receives denied state', substr($deniedOut, 0, 120));
$check(!str_contains($deniedOut, 'R12 Alpha Widget') && !str_contains($deniedOut, 'R12 Beta Widget'), 'denied state exposes no product records');

$unavailableOut = $renderManagement($adminNoneId);
$check(str_contains($unavailableOut, 'No admitted organization'), 'admin without membership receives unavailable state', substr($unavailableOut, 0, 120));
$check(!str_contains($unavailableOut, 'R12 Alpha Widget') && !str_contains($unavailableOut, 'R12 Beta Widget'), 'unavailable state exposes no product records or quantities');

$availableOut = $renderManagement($adminAId);
$check(str_contains($availableOut, 'R12 Alpha Widget'), 'admitted admin sees org A product', substr($availableOut, 0, 160));
$check(!str_contains($availableOut, 'R12 Beta Widget'), 'admitted admin never sees foreign org B product');
$check(str_contains($availableOut, 'R12 Org Alpha') && !str_contains($availableOut, 'R12 Org Beta'), 'scope note lists only admitted organizations');

foreach (['/apps/manufacturing', '/manufacturing/qc-demand-queue', '/manufacturing/assembly-demand-queue'] as $diagPath) {
    $actAs($adminAId);
    $diagUser = \App\Core\Auth::user();
    echo 'DIAG adminA ' . $diagPath . '=' . json_encode(platform_user_access_policy_contract()->routeAccessDecision(is_array($diagUser) ? $diagUser : [], $diagPath, 'GET')) . "\n";
}
foreach (['/manufacturing/qc-demand-queue', '/manufacturing/assembly-demand-queue'] as $diagPath) {
    $actAs($adminMixedId);
    $diagUser = \App\Core\Auth::user();
    $diagCtx2 = platform_user_context_contract()->resolveUserContext(is_array($diagUser) ? $diagUser : []);
    echo 'DIAG adminMixed ' . $diagPath . '=' . json_encode(platform_user_access_policy_contract()->routeAccessDecision(is_array($diagUser) ? $diagUser : [], $diagPath, 'GET'))
        . ' mods=' . json_encode($diagCtx2['module_visibility'] ?? null) . "\n";
}

$mixedOut = $renderManagement($adminMixedId);
$check(str_contains($mixedOut, 'R12 Alpha Widget'), 'mixed permissions: QC component still available', substr($mixedOut, 0, 160));
// Contract limitation (recorded in brief): account-class defaults union-merge
// every module for admin actors, so a module-restricted admin fixture cannot
// be expressed through user_dashboard_assignments alone. Assert visibility
// therefore matches the policy decision exactly (no silent divergence).
$actAs($adminMixedId);
$mixedUser = \App\Core\Auth::user();
$assemblyDecision = platform_user_access_policy_contract()->routeAccessDecision(is_array($mixedUser) ? $mixedUser : [], '/manufacturing/assembly-demand-queue', 'GET');
$assemblyAllowed = ($assemblyDecision['allowed'] ?? false) === true;
$check(str_contains($mixedOut, 'R12 AssemblyOnly Part') === $assemblyAllowed,
    'assembly visibility matches routeAccessDecision exactly', json_encode($assemblyDecision));

$emptyOut = $renderManagement($adminCId);
$check(str_contains($emptyOut, 'No records for today'), 'admitted org with no data renders empty (not unavailable)', substr($emptyOut, 0, 160));
$check(!str_contains($emptyOut, 'R12 Alpha Widget'), 'empty org render exposes no foreign records');

// Slice 2: dedicated org-wide entry point vs leader confinement.
$adminAssignedId = $makeUser('adminassigned', 'app_admin', [$orgA]);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$adminAssignedId, 'app_admin', 'app_admin', 'manufacturing', 'manufacturing', 'qc,assembly,production,dispatch,coverage']
);
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$adminAssignedId, 1, $productA, 'production']);

$comparisonProductNames = static function (array $outcome): array {
    $names = [];
    foreach ((array)($outcome['rows'] ?? []) as $row) {
        $names[] = (string)($row['product_name'] ?? '');
    }
    sort($names);
    return $names;
};

$actAs($adminAssignedId);
$assignedUser = \App\Core\Auth::user();
echo 'DIAG memberships=' . json_encode(\Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser()) . "\n";
echo 'DIAG forUser_raw=' . json_encode(\Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(is_array($assignedUser) ? $assignedUser : [])) . "\n";
$leaderView = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forUser(is_array($assignedUser) ? $assignedUser : []);
$orgWideView = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forAdmittedOrganizations(is_array($assignedUser) ? $assignedUser : []);
$check(in_array('R12 Alpha Widget', $comparisonProductNames($leaderView), true)
    && !in_array('R12 AssemblyOnly Part', $comparisonProductNames($leaderView), true),
    'assigned admin: forUser remains assignment-narrowed (leader confinement unchanged)', json_encode($comparisonProductNames($leaderView)));
$check(in_array('R12 Alpha Widget', $comparisonProductNames($orgWideView), true)
    && in_array('R12 AssemblyOnly Part', $comparisonProductNames($orgWideView), true)
    && !in_array('R12 Beta Widget', $comparisonProductNames($orgWideView), true),
    'assigned admin: forAdmittedOrganizations is organization-wide for admitted org only', json_encode($comparisonProductNames($orgWideView)));

$actAs($leaderId);
$leaderUser = \App\Core\Auth::user();
$nonAdminView = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forAdmittedOrganizations(is_array($leaderUser) ? $leaderUser : []);
$check(($nonAdminView['state'] ?? '') === 'unavailable' && ($nonAdminView['rows'] ?? []) === [],
    'non-admin direct service call fails closed (admin_required)', json_encode($nonAdminView));

$actAs($adminNoneId);
$noneUser = \App\Core\Auth::user();
$noneView = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forAdmittedOrganizations(is_array($noneUser) ? $noneUser : []);
$check(($noneView['state'] ?? '') === 'available' && ($noneView['rows'] ?? []) === [],
    'admin without membership gets available-empty (fail closed)', json_encode($noneView));

$actAs($adminAId);
$adminAUser = \App\Core\Auth::user();
$boundedView = \Plugins\ProductionPlans\Services\ProductionPlanningComparisonService::forAdmittedOrganizations(is_array($adminAUser) ? $adminAUser : [], null, null, 50, 1);
$check(($boundedView['complete'] ?? true) === false, 'incomplete scan is disclosed (complete=false)', json_encode($boundedView['complete'] ?? null));
$check(str_contains($availableOut, 'R12 AssemblyOnly Part'), 'comparison component renders org-wide rows in workspace');

$tableCounts = static function (): array {
    $counts = [];
    foreach (['daily_orders', 'production_plans', 'production_entries', 'dispatch_entries', 'mfg_part_demands'] as $table) {
        $counts[$table] = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM {$table}")['c'] ?? 0);
    }
    return $counts;
};
$countsBefore = $tableCounts();
$renderManagement($adminAId);
$countsAfter = $tableCounts();
$check($countsBefore === $countsAfter, 'read-only composition mutates no business records', json_encode([$countsBefore, $countsAfter]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
