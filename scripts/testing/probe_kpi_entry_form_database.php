<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for production-entry form
 * progressive disclosure and defaults: timing fields grouped in a
 * collapsed-by-default <details> (opened when carried values or errors
 * exist), rejected_qty no longer prefilled with 0 in the full form,
 * established defaults retained (business date, Day shift, Draft
 * status), and crafted status cannot bypass creationStatus().
 * Browser interaction remains unverified (shared environment blocker).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: entry-form authorization unavailable: {$e->getMessage()}\n";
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

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$mode = (string)($argv[1] ?? 'parent');
if ($mode !== 'parent') {
    register_shutdown_function(static function (): void {
        $flash = [];
        foreach ((array)($_SESSION ?? []) as $key => $value) {
            if (is_string($key) && (str_contains($key, 'flash') || str_contains($key, 'err'))) {
                $flash[$key] = is_scalar($value) ? $value : gettype($value);
            }
        }
        echo 'WORKER_DIAG flash=' . json_encode($flash) . "\n";
    });
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema();
    foreach (['admin-wrapper-open.php', 'admin-wrapper-close.php'] as $stubLayout) {
        $stubPath = APP_ROOT . '/public/views/layouts/' . $stubLayout;
        if (!is_file($stubPath)) {
            if (!is_dir(dirname($stubPath))) {
                mkdir(dirname($stubPath), 0777, true);
            }
            file_put_contents($stubPath, "<?php // disposable probe stub\n");
        }
    }
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/bootstrap.php';
    try {
        if ($mode === 'pe-addform') {
            $_GET = [];
            if (($argv[3] ?? '') === 'error') {
                $_SESSION['production_entries_flash_err'] = 'Rejected quantity is required.';
            }
            if (($argv[3] ?? '') === 'timing') {
                $_SESSION['production_entries_old'] = [
                    'start_at' => '2026-01-01T08:00',
                    'duration_minutes' => '45',
                ];
            }
            $view = new \App\Core\View(APP_ROOT . '/public/views');
            $view->addNamespace('ProductionEntries', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views');
            ob_start();
            \Plugins\ProductionEntries\Controllers\ProductionEntriesController::addForm($view);
            $html = (string)ob_get_clean();
            echo 'WORKER_FORM ' . json_encode([
                'len' => strlen($html),
                'details_closed' => str_contains($html, '<details>'),
                'details_open' => str_contains($html, '<details open'),
                'summary_label' => str_contains($html, 'Timing details (optional)'),
                'date_today' => str_contains($html, 'name="production_date" required value="' . date('Y-m-d') . '"'),
                'shift_day' => str_contains($html, 'name="shift" value="Day"'),
                'rejected_blank' => str_contains($html, 'name="rejected_qty" required value=""'),
                'status_draft_readonly' => str_contains($html, 'name="status" value="Draft" readonly'),
                'start_preserved' => str_contains($html, 'value="2026-01-01T08:00"'),
            ]) . "\n";
        } elseif ($mode === 'pe-create') {
            $input = json_decode((string)($argv[3] ?? '{}'), true);
            \Plugins\ProductionEntries\Controllers\ProductionEntriesController::create(is_array($input) ? $input : []);
            echo "WORKER_RETURNED pe-create\n";
        }
    } catch (Throwable $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        echo 'WORKER_ERROR ' . $e->getMessage() . "\n";
        exit(4);
    }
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
$productsFixture = APP_ROOT . '/storage/entryform-products-' . bin2hex(random_bytes(6));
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
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['EFA-' . $suffix, 'EntryForm Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['entryform-' . $suffix . '@example.test', 'not-used', 'entryform' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
    [$userId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production']
);
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['EntryForm Part', 'EF-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['EF-M1', 'EntryForm Machine', $orgA, 'Available', 1]);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$userId, $machineA, $productA, 'production']);
$_SESSION = [];
\App\Core\Auth::bootSession();
$_SESSION['user_id'] = $userId;
$today = date('Y-m-d');
DB::query(
    'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, status, notes) VALUES (?,?,?,?,?,?,?)',
    [$today, $machineA, $productA, $orgA, 40, 'Planned', 'entry-form probe ' . $suffix]
);
$planId = (int)DB::conn()->insert_id;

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

// Default render: details collapsed, established defaults present, rejected blank.
$rDefault = $finish($spawn(['pe-addform', (string)$userId, 'plain']));
$diag('pe_default_form', [trim((string)$rDefault['out']), trim((string)$rDefault['err'])]);
$f0 = $formFlags($rDefault);
$check(($f0['details_closed'] ?? false) === true && ($f0['details_open'] ?? true) === false, 'timing details collapsed by default');
$check(($f0['summary_label'] ?? false) === true, 'timing details summary label present');
$check(($f0['date_today'] ?? false) === true, 'production_date defaults to business date');
$check(($f0['shift_day'] ?? false) === true, 'shift defaults to Day (established contract)');
$check(($f0['rejected_blank'] ?? false) === true, 'rejected_qty blank by default (explicit entry required, no 0 prefill)');
$check(($f0['status_draft_readonly'] ?? false) === true, 'status shown readonly Draft');

// Carried timing values: details open + values preserved.
$rTiming = $finish($spawn(['pe-addform', (string)$userId, 'timing']));
$f1 = $formFlags($rTiming);
$diag('pe_timing_form', [trim((string)$rTiming['out']), trim((string)$rTiming['err'])]);
$check(($f1['details_open'] ?? false) === true, 'timing details open when carried values exist');
$check(($f1['start_preserved'] ?? false) === true, 'carried start_at value preserved in form');

// Crafted status cannot bypass creationStatus() server-side.
$crafted = [
    'organization_id' => $orgA,
    'production_date' => $today,
    'shift' => 'Day',
    'machine_id' => $machineA,
    'product_id' => $productA,
    'produced_qty' => 5,
    'rejected_qty' => 0,
    'status' => 'Posted',
    'notes' => 'entryform crafted probe ' . $suffix,
];
$rCreate = $finish($spawn(['pe-create', (string)$userId, json_encode($crafted)]));
$diag('pe_create_worker', [trim((string)$rCreate['out']), trim((string)$rCreate['err'])]);
$createdEntry = DB::fetchOne("SELECT * FROM production_entries WHERE notes LIKE 'entryform crafted probe%' ORDER BY id DESC LIMIT 1") ?: [];
$check($createdEntry !== [] && ($createdEntry['status'] ?? '') === 'Draft',
    'crafted Posted status stored as creationStatus Draft', json_encode($createdEntry));
$check($createdEntry !== [] && abs(((float)($createdEntry['good_qty'] ?? -1)) - 5.0) < 0.001,
    'valid minimum creation persists good_qty 5', json_encode($createdEntry));

// Rejected-quantity server contract (explicit entry required; quick/automated paths bypass this handler).
$rejectedCases = [
    ['missing', null, false, null, null],
    ['empty', '', false, null, null],
    ['zero', '0', true, 5.0, 0.0],
    ['positive', '2', true, 3.0, 2.0],
    ['negative', '-1', false, null, null],
    ['malformed', 'abc', false, null, null],
    ['over', '9', true, 0.0, 9.0],
];
foreach ($rejectedCases as [$caseName, $rejectedValue, $expectCreated, $expectGood, $expectRejected]) {
    $caseInput = $crafted;
    $caseInput['notes'] = 'rejected-case-' . $caseName . '-' . $suffix;
    if ($rejectedValue === null) {
        unset($caseInput['rejected_qty']);
    } else {
        $caseInput['rejected_qty'] = $rejectedValue;
    }
    $caseInput['produced_qty'] = 5;
    $rCase = $finish($spawn(['pe-create', (string)$userId, json_encode($caseInput)]));
    $caseRow = DB::fetchOne('SELECT * FROM production_entries WHERE notes=? ORDER BY id DESC LIMIT 1', [$caseInput['notes']]) ?: [];
    $caseOk = $expectCreated
        ? ($caseRow !== [] && abs(((float)($caseRow['good_qty'] ?? -1)) - (float)$expectGood) < 0.001 && abs(((float)($caseRow['rejected_qty'] ?? -1)) - (float)$expectRejected) < 0.001)
        : $caseRow === [];
    $check($caseOk, 'rejected_qty/' . $caseName . ' contract', json_encode([$caseRow['good_qty'] ?? null, $caseRow['rejected_qty'] ?? null, trim((string)$rCase['out'])]));
}

// Error-triggered disclosure: validation flash opens timing details with no carried timing values.
$rErrForm = $finish($spawn(['pe-addform', (string)$userId, 'error']));
$fErr = $formFlags($rErrForm);
$diag('pe_error_form', [trim((string)$rErrForm['out']), trim((string)$rErrForm['err'])]);
$check(($fErr['details_open'] ?? false) === true, 'timing details open when validation error present');

// Locale resolution for the disclosure label.
if (function_exists('load_locale')) {
    $expected = [
        'en' => 'Timing details (optional)',
        'ja' => 'タイミング詳細（任意）',
        'ne' => 'समय विवरण (वैकल्पिक)',
    ];
    foreach (['en', 'ja', 'ne'] as $lang) {
        $locale = load_locale($lang);
        $check(($locale['production_entries.timing_details_label'] ?? null) === $expected[$lang], 'locale ' . $lang . ' timing label resolves');
    }
} else {
    $check(false, 'load_locale available');
}

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
