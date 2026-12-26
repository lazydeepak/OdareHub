<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for the machine-leader delayed-jobs
 * KPI correction: delayed = unfinished plans with plan_date before the
 * business date and positive remaining quantity, with no arbitrary
 * historical cutoff. The KPI count and the same-dashboard detail list
 * must agree (both now come from the dedicated unbounded query).
 * Portal QC-pass shortfall labeling is covered by lang assertions.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: kpi-delayed authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . (is_string($value) ? $value : json_encode($value)) . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/kpidelay-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['KPIA-' . $suffix, 'KPI Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['KPIB-' . $suffix, 'KPI Org B']);
$orgB = (int)DB::conn()->insert_id;

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['KPI Part A', 'KPI-A-' . $suffix, $orgA]);
$pA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['KPI Part B', 'KPI-B-' . $suffix, $orgB]);
$pB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['KPI-M1', 'KPI Machine 1', $orgA, 'Available', 1]);
$m1 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['KPI-M2', 'KPI Machine 2', $orgA, 'Available', 1]);
$m2 = (int)DB::conn()->insert_id;

// Scoped leader: assignment + operational scope limited to M1 / P_A.
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['kpidelay-' . $suffix . '@example.test', 'not-used', 'kpidelay' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$userId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production']
);
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$userId, $m1, $pA, 'production']);
$_SESSION = [];
\App\Core\Auth::bootSession();
$_SESSION['user_id'] = $userId;
$sessionUser = \App\Core\Auth::user();
$diag('session_user', is_array($sessionUser) ? (string)($sessionUser['id'] ?? '?') : gettype($sessionUser));

$today = date('Y-m-d');
$rel = static fn (int $days): string => date('Y-m-d', strtotime($today . ' ' . $days . ' day'));
$mkPlan = static function (string $date, int $machineId, int $productId, int $orgId, float $planned, string $status) use ($suffix): int {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
        [$date, $machineId, $productId, $orgId, $planned, $status, 'kpi-delayed probe ' . $suffix]
    );
    return (int)DB::conn()->insert_id;
};
$caseYesterday = $mkPlan($rel(-1), $m1, $pA, $orgA, 10, 'Planned');
$case7 = $mkPlan($rel(-7), $m1, $pA, $orgA, 10, 'Planned');
$case8 = $mkPlan($rel(-8), $m1, $pA, $orgA, 10, 'Planned');
$case30 = $mkPlan($rel(-30), $m1, $pA, $orgA, 10, 'Planned');
$caseToday = $mkPlan($today, $m1, $pA, $orgA, 10, 'Planned');
$caseFuture = $mkPlan($rel(1), $m1, $pA, $orgA, 10, 'Planned');
$caseCompleted = $mkPlan($rel(-1), $m1, $pA, $orgA, 10, 'Completed');
$caseCancelled = $mkPlan($rel(-2), $m1, $pA, $orgA, 10, 'Cancelled');
$caseDone = $mkPlan($rel(-3), $m1, $pA, $orgA, 10, 'Planned');
DB::query(
    "INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?,?,?,?,'10',0,'10','Posted')",
    [$rel(-3), 'Day', $m1, $pA]
);
$caseForeignPart = $mkPlan($rel(-1), $m1, $pB, $orgB, 10, 'Planned');
$caseForeignMachine = $mkPlan($rel(-1), $m2, $pA, $orgA, 10, 'Planned');

$dashboard = \Plugins\Machines\Services\MachineLeaderDashboardService::build([], is_array($sessionUser) ? $sessionUser : null);
$kpi = is_array($dashboard['kpi'] ?? null) ? $dashboard['kpi'] : [];
$delayedRows = is_array($dashboard['delayed_jobs'] ?? null) ? $dashboard['delayed_jobs'] : [];
$delayedIds = array_map(static fn (array $r): int => (int)($r['id'] ?? 0), $delayedRows);
$diag('kpi', $kpi);
$diag('delayed_ids', $delayedIds);
$diag('scope', $dashboard['scope'] ?? null);

$check((int)($kpi['delayed_jobs'] ?? -1) === 4, 'delayed KPI counts yesterday/-7d/-8d/-30d only (4)', (string)($kpi['delayed_jobs'] ?? -1));
$check(in_array($case8, $delayedIds, true), 'eight-day-old plan included (previously truncated)');
$check(in_array($case30, $delayedIds, true), 'thirty-day-old plan included (previously truncated)');
$check(in_array($caseYesterday, $delayedIds, true) && in_array($case7, $delayedIds, true), 'yesterday and exactly-7d plans included');
$check(!in_array($caseToday, $delayedIds, true) && !in_array($caseFuture, $delayedIds, true), 'today/future plans not delayed');
$check(!in_array($caseCompleted, $delayedIds, true) && !in_array($caseCancelled, $delayedIds, true), 'completed/cancelled excluded (terminal)');
$check(!in_array($caseDone, $delayedIds, true), 'zero-remaining plan not delayed');
$check(!in_array($caseForeignPart, $delayedIds, true), 'foreign-org part excluded by part scope');
$check(!in_array($caseForeignMachine, $delayedIds, true), 'out-of-scope machine excluded by machine scope');
$check((int)count($delayedRows) === (int)($kpi['delayed_jobs'] ?? -1), 'count-to-detail consistency (list length == KPI count)');
$check(abs(((float)($kpi['today_planned_qty'] ?? -1)) - 10.0) < 0.001, 'unrelated metric today_planned_qty unchanged (10)', (string)($kpi['today_planned_qty'] ?? ''));
$check((int)($kpi['waiting_qc_jobs'] ?? -1) === 1, 'unrelated metric waiting_qc_jobs unchanged (zero-remaining plan only)', (string)($kpi['waiting_qc_jobs'] ?? ''));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
