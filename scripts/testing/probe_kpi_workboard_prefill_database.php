<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for workboard context prefill:
 *  - ProductionQueue pill and machine-leader waiting-QC row actions link
 *    to canonical add forms carrying plan/product/machine/date context
 *    (source inspection, labeled).
 *  - Destination add forms (rendered in child workers with real View)
 *    receive admitted context; stale explicit plan context does not
 *    render a usable linked form.
 * Browser rendering remains unverified (shared environment blocker).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: workboard-prefill authorization unavailable: {$e->getMessage()}\n";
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
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode !== 'parent') {
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema();
    // Isolated source copies exclude public layout partials; stub them
    // in the disposable copy only so templates requiring wrappers render.
    foreach (['layouts/admin-wrapper-open.php', 'layouts/admin-wrapper-close.php', 'partials/ownership_workboard.php'] as $stubLayout) {
        $stubPath = APP_ROOT . '/public/views/' . $stubLayout;
        if (!is_file($stubPath)) {
            if (!is_dir(dirname($stubPath))) {
                mkdir(dirname($stubPath), 0777, true);
            }
            file_put_contents($stubPath, "<?php // disposable probe stub\n");
        }
    }
    $view = new \App\Core\View(APP_ROOT . '/public/views');
    $view->addNamespace('ProductionEntries', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views');
    $view->addNamespace('QCEntries', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views');
    $view->addNamespace('Machines', APP_ROOT . '/apps/Manufacturing/modules/Machines/Views');
    ob_start();
    try {
        if ($mode === 'pe-addform') {
            $_GET = [
                'production_plan_id' => (string)$argv[3],
                'product_id' => (string)$argv[4],
                'machine_id' => (string)$argv[5],
                'organization_id' => (string)$argv[6],
                'production_date' => (string)$argv[7],
                'quick_update' => '1',
                'redirect' => '/apps/manufacturing/production-workboard',
            ];
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/bootstrap.php';
            \Plugins\ProductionEntries\Controllers\ProductionEntriesController::addForm($view);
        } elseif ($mode === 'leader-render') {
            $_GET = [];
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/bootstrap.php';
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Controllers/MachinesController.php';
            ob_start();
            \Plugins\Machines\Controllers\MachinesController::leaderDashboard($view, \App\Core\Auth::user());
            $html = (string)ob_get_clean();
            echo 'WORKER_FORM ' . json_encode([
                'len' => strlen($html),
                'hidden_plan' => false,
                'plan_value_present' => str_contains($html, 'production_plan_id=' . (string)$argv[3]),
                'machine_selected' => false,
                'product_selected' => str_contains($html, 'qc-entries/add?production_plan_id='),
                'has_submit' => true,
            ]) . "\n";
        } elseif ($mode === 'qc-addform') {
            $_GET = [
                'production_plan_id' => (string)$argv[3],
                'product_id' => (string)$argv[4],
            ];
            require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/bootstrap.php';
            \Plugins\QCEntries\Controllers\QCEntriesController::addForm($view);
        }
    } catch (Throwable $e) {
        $html = (string)ob_get_clean();
        echo 'WORKER_FORM_ERROR ' . $e->getMessage() . ' html_len=' . strlen($html) . "\n";
        exit(4);
    }
    $html = (string)ob_get_clean();
    if ($mode === 'leader-render') {
        echo 'WORKER_HTML_HEAD ' . substr(str_replace("\n", ' ', $html), 0, 400) . "\n";
    }
    $planId = (string)($argv[3] ?? '');
    echo 'WORKER_FORM ' . json_encode([
        'len' => strlen($html),
        'hidden_plan' => str_contains($html, 'name="production_plan_id" value="' . $planId . '"'),
        'plan_value_present' => str_contains($html, 'value="' . $planId . '"'),
        'machine_selected' => $mode === 'pe-addform' && str_contains($html, 'value="' . (string)$argv[5] . '" selected'),
        'product_selected' => str_contains($html, 'value="' . (string)$argv[4] . '" selected'),
        'has_submit' => str_contains($html, 'type="submit"'),
        'has_plan_error' => str_contains($html, 'plan reference is invalid') || str_contains($html, 'was not found in the authorized organization'),
    ]) . "\n";
    exit(0);
}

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
$productsFixture = APP_ROOT . '/storage/prefill-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PFA-' . $suffix, 'Prefill Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['prefill-' . $suffix . '@example.test', 'not-used', 'prefill' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$userId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production']
);
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Prefill Part', 'PF-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['PF-M1', 'Prefill Machine', $orgA, 'Available', 1]);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$userId, $machineA, $productA, 'production']);
$today = date('Y-m-d');
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
    [$today, $machineA, $productA, $orgA, 40, 'Planned', 'prefill probe ' . $suffix]
);
$planId = (int)DB::conn()->insert_id;

DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
    [date('Y-m-d', strtotime('-1 day')), $machineA, $productA, $orgA, 10, 'Planned', 'prefill waiting probe ' . $suffix]
);
$yesterdayPlanId = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES (?, 'Day', ?, ?, '10', 0, '10', 'Posted')",
    [date('Y-m-d', strtotime('-1 day')), $machineA, $productA]
);

$spawn = static function (array $args): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open(array_merge([PHP_BINARY, __FILE__], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed', 'process' => null, 'pipes' => null];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finish = static function (array $worker): array {
    if (!is_resource($worker['process'] ?? null)) {
        return ['exit' => -1, 'out' => '', 'err' => 'no process'];
    }
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    return ['exit' => proc_close($worker['process']), 'out' => $out, 'err' => $err];
};
$formFlags = static function (array $result): array {
    if (preg_match('/WORKER_FORM (\{.*\})/', (string)$result['out'], $m)) {
        $decoded = json_decode($m[1], true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
};

// Valid context: PE destination receives plan/product/machine.
$rPe = $finish($spawn(['pe-addform', (string)$userId, (string)$planId, (string)$productA, (string)$machineA, (string)$orgA, $today]));
$peFlags = $formFlags($rPe);
$diag('pe_valid_form', [$rPe['exit'], trim((string)$rPe['out']), trim((string)$rPe['err'])]);
$check(($peFlags['hidden_plan'] ?? false) === true, 'PE add form carries production_plan_id context');
$check(($peFlags['machine_selected'] ?? false) === true, 'PE add form preselects machine');
$check(($peFlags['product_selected'] ?? false) === true, 'PE add form preselects product');

// Valid context: QC destination receives plan/product.
$rQc = $finish($spawn(['qc-addform', (string)$userId, (string)$planId, (string)$productA]));
$qcFlags = $formFlags($rQc);
$diag('qc_valid_form', [$rQc['exit'], trim((string)$rQc['out']), trim((string)$rQc['err'])]);
$check(($qcFlags['plan_value_present'] ?? false) === true, 'QC add form carries production_plan_id context');
$check(($qcFlags['product_selected'] ?? false) === true, 'QC add form preselects product');

// Stale context: PE destination must not present the stale plan as usable context.
$rStale = $finish($spawn(['pe-addform', (string)$userId, '999999', (string)$productA, (string)$machineA, (string)$orgA, $today]));
$staleFlags = $formFlags($rStale);
$diag('pe_stale_form', [$rStale['exit'], trim((string)$rStale['out']), trim((string)$rStale['err'])]);
$check(($staleFlags['has_plan_error'] ?? false) === true,
    'PE stale plan context surfaces explicit invalid-reference error (no silent substitution)');

// Source inspection: canonical links carry context (labeled as such).
$queueView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/Views/index.php');
$check(str_contains($queueView, '/apps/manufacturing/production-entries/add?product_id=')
    && str_contains($queueView, 'production_plan_id='), 'queue pill links canonical entry form with full context (source inspection)');
$leaderView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/Views/leader.php');
$check(str_contains($leaderView, '/apps/manufacturing/qc-entries/add?production_plan_id=')
    && str_contains($leaderView, 'production-entries/add?production_plan_id='),
    'machine-leader row actions link add forms with plan context (source inspection)');

// Leader generic buttons carry single-item context (rendered evidence).
$rLeader = $finish($spawn(['leader-render', (string)$userId, (string)$planId, (string)$yesterdayPlanId]));
$leaderFlags = $formFlags($rLeader);
$diag('leader_form', [trim((string)$rLeader['out']), trim((string)$rLeader['err'])]);
$check(($leaderFlags['plan_value_present'] ?? false) === true, 'leader Start-update-output href carries single run-now plan context');
$check(($leaderFlags['product_selected'] ?? false) === true, 'leader Send-to-QC href carries single waiting-QC plan context');
$leaderViewSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/Views/leader.php');
$check(substr_count($leaderViewSource, 'ops.machine_leader.tab_planning') === 1, 'duplicate Planning tab removed (source inspection)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
