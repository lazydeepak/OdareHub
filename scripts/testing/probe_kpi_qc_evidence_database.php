<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for QC evidence separation on the
 * machine-leader surface:
 *  - Lane A: plan-linked inspected quantity (traceability by
 *    production_plan_id) drives per-plan pending quantities.
 *  - Lane B: inspected quantity with no production-plan link, shown
 *    only within explicit part scope, never subtracted from plans.
 * Portal demand-pass shortfall calculation is untouched (label-only
 * change verified via locale resolution in all three languages).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: kpi-qc-evidence authorization unavailable: {$e->getMessage()}\n";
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
$productsFixture = APP_ROOT . '/storage/kpiqc-products-' . bin2hex(random_bytes(6));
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
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['KQCA-' . $suffix, 'KPI QC Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['KQCB-' . $suffix, 'KPI QC Org B']);
$orgB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['KPI QC Part A', 'KQ-A-' . $suffix, $orgA]);
$pA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['KPI QC Part B', 'KQ-B-' . $suffix, $orgB]);
$pB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['KQ-M1', 'KPI QC Machine 1', $orgA, 'Available', 1]);
$m1 = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['KQ-M2', 'KPI QC Machine 2', $orgA, 'Available', 1]);
$m2 = (int)DB::conn()->insert_id;

$mkUser = static function (string $label, bool $scoped) use ($suffix, $orgA, $m1, $pA): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['kpiqc-' . $label . '-' . $suffix . '@example.test', 'not-used', 'kpiqc' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgA, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production']
    );
    if ($scoped) {
        DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$id, $m1, $pA, 'production']);
    }
    return $id;
};
$scopedUserId = $mkUser('s', true);
$unrestrictedUserId = $mkUser('u', false);

$today = date('Y-m-d');
$rel = static fn (int $days): string => date('Y-m-d', strtotime($today . ' ' . $days . ' day'));
$mkPlan = static function (string $date, int $machineId, int $productId, float $planned) use ($orgA, $suffix): int {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
        [$date, $machineId, $productId, $orgA, $planned, 'Planned', 'kpi-qc probe ' . $suffix]
    );
    return (int)DB::conn()->insert_id;
};
$mkGood = static function (string $date, int $machineId, int $productId, float $good): void {
    DB::query(
        "INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?, 'Day', ?, ?, ?, 0, ?, 'Posted')",
        [$date, $machineId, $productId, $good, $good]
    );
};
$mkQc = static function (int $productId, ?int $planId, float $checked, float $pass, float $fail): int {
    DB::query(
        'INSERT INTO qc_entries (production_plan_id, product_id, checked_qty, pass_qty, fail_qty) VALUES (?,?,?,?,?)',
        [$planId, $productId, $checked, $pass, $fail]
    );
    return (int)DB::conn()->insert_id;
};

// S1 full linked coverage (today): good 10, linked checked 10 pass 8 fail 2.
$planFull = $mkPlan($today, $m1, $pA, 10);
$mkGood($today, $m1, $pA, 10);
$mkQc($pA, $planFull, 10, 8, 2);
// S2 partial linked coverage (yesterday): good 10, linked checked 4.
$planPartial = $mkPlan($rel(-1), $m1, $pA, 10);
$mkGood($rel(-1), $m1, $pA, 10);
$qcPartialRow = $mkQc($pA, $planPartial, 4, 4, 0);
// S3 no linked coverage (two days ago): good 10, no QC rows for plan.
$planUnlinked = $mkPlan($rel(-2), $m1, $pA, 10);
$mkGood($rel(-2), $m1, $pA, 10);
// S6 other machine same product/date: M2 plan good 40 linked checked 9.
$planM2 = $mkPlan($today, $m2, $pA, 40);
$mkGood($today, $m2, $pA, 40);
$mkQc($pA, $planM2, 9, 9, 0);
// S4/S5 unlinked evidence for scoped product: 7 today + 3 with yesterday created_at.
$mkQc($pA, null, 7, 7, 0);
$unlinkedOld = $mkQc($pA, null, 3, 1, 2);
DB::query('UPDATE qc_entries SET created_at = NOW() - INTERVAL 1 DAY, updated_at = NOW() - INTERVAL 1 DAY WHERE id=?', [$unlinkedOld]);
// S9 foreign product unlinked evidence (must be excluded by part scope).
$mkQc($pB, null, 99, 99, 0);

$sessionUserFor = static function (int $userId): ?array {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
    $u = \App\Core\Auth::user();
    return is_array($u) ? $u : null;
};
$dash = \Plugins\Machines\Services\MachineLeaderDashboardService::build([], $sessionUserFor($scopedUserId));
$kpi = is_array($dash['kpi'] ?? null) ? $dash['kpi'] : [];
$waitingByPlan = [];
foreach ((array)($dash['waiting_qc'] ?? []) as $row) {
    $waitingByPlan[(int)($row['id'] ?? 0)] = (float)($row['pending_qc_qty'] ?? -1);
}
$diag('kpi', $kpi);
$diag('waiting_by_plan', $waitingByPlan);
$diag('unallocated_qc', $dash['unallocated_qc'] ?? null);
$diag('scope', $dash['scope'] ?? null);

$check(!isset($waitingByPlan[$planFull]), 'S1 fully-linked plan not waiting (checked-based, pass=8 irrelevant)');
$check(($waitingByPlan[$planPartial] ?? -1) === 6.0, 'S2 partially-linked plan pending = 10-4 = 6');
$check(($waitingByPlan[$planUnlinked] ?? -1) === 10.0, 'S3 plan without linked QC pending = 10 (unlinked evidence not credited)');
$check(!isset($waitingByPlan[$planM2]), 'S6 other-machine plan excluded by machine scope');
$check((int)($kpi['waiting_qc_jobs'] ?? -1) === 2, 'Lane A waiting count = 2 plans (S2+S3)');
$unallocated = is_array($dash['unallocated_qc'] ?? null) ? $dash['unallocated_qc'] : [];
$check(((float)($unallocated['qty'] ?? -1)) === 10.0 && (int)($unallocated['records'] ?? -1) === 2,
    'Lane B unallocated = 7+3 qty / 2 records (S4+S8), foreign product excluded (S9)');
$linkedCredited = 10.0 + 4.0;
$check($linkedCredited + (float)($unallocated['qty'] ?? 0) <= 30.0, 'no double credit: linked(14) + unallocated(10) <= produced scoped (30+)');

// S10 correction: linked checked 4 -> 6 updates Lane A pending only.
DB::query('UPDATE qc_entries SET checked_qty=6, pass_qty=6 WHERE id=?', [$qcPartialRow]);
$dash2 = \Plugins\Machines\Services\MachineLeaderDashboardService::build([], $sessionUserFor($scopedUserId));
$waiting2 = [];
foreach ((array)($dash2['waiting_qc'] ?? []) as $row) {
    $waiting2[(int)($row['id'] ?? 0)] = (float)($row['pending_qc_qty'] ?? -1);
}
$check(($waiting2[$planPartial] ?? -1) === 4.0, 'S10 corrected linked checked 6 -> pending 4');
$check(((float)(($dash2['unallocated_qc'] ?? [])['qty'] ?? -1)) === 10.0, 'S10 Lane B unchanged by linked correction');

// Unrestricted user: Lane B omitted (part-scope precondition), Lane A intact.
$dash3 = \Plugins\Machines\Services\MachineLeaderDashboardService::build([], $sessionUserFor($unrestrictedUserId));
$check(($dash3['unallocated_qc'] ?? null) === null, 'unrestricted scope: Lane B omitted (no explicit part scope)');

// Locale resolution (all three languages, both keys).
if (function_exists('load_locale')) {
    $expectedWaiting = [
        'en' => 'Plans with incomplete QC coverage',
        'ja' => 'QCカバレッジ不足の計画',
        'ne' => 'QC कभरेज अपूर्ण भएका योजनाहरू',
    ];
    $expectedUnallocated = [
        'en' => 'Unallocated inspections (not assigned to plans):',
        'ja' => '未割当の検査（計画に未割当）:',
        'ne' => 'नतोकिएका निरीक्षणहरू (योजनामा तोकिएका छैनन्):',
    ];
    foreach (['en', 'ja', 'ne'] as $lang) {
        $locale = load_locale($lang);
        $check(($locale['ops.machine_leader.kpi_waiting_qc'] ?? null) === $expectedWaiting[$lang], 'locale ' . $lang . ' waiting-QC label');
        $check(($locale['ops.machine_leader.kpi_waiting_qc_unallocated'] ?? null) === $expectedUnallocated[$lang], 'locale ' . $lang . ' unallocated caption');
    }
} else {
    $check(false, 'load_locale available for locale assertions');
}

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
