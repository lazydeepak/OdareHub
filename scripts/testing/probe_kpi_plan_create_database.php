<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for manual Production Plan creation:
 * Draft-only server contract (status/coverage/shortage/auto_created/
 * added_by/plan_type/reference_doctype enforcement against crafted
 * requests), organization/product admission, privileged added_by,
 * automated createDraft path compatibility, and manual-form control
 * absence (source inspection, labeled). Browser rendering unverified.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: plan-create authorization unavailable: {$e->getMessage()}\n";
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
require_once APP_ROOT . '/apps/Manufacturing/Controllers/ProductionPlansController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Controllers/ProductionPlansController.php';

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
    $input = json_decode((string)($argv[3] ?? '{}'), true);
    $input = is_array($input) ? $input : [];
    try {
        if ($mode === 'create-app' || $mode === 'create-module') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/bootstrap.php';
        }
        if ($mode === 'create-app') {
            \Apps\Manufacturing\Controllers\ProductionPlansController::create($input);
        } elseif ($mode === 'create-module') {
            \Plugins\ProductionPlans\Controllers\ProductionPlansController::create($input);
        } elseif ($mode === 'coverage-draft-u') {
            $draftId = \Apps\Manufacturing\Controllers\ProductionPlansController::createCoverageDraft($input, \App\Core\Auth::user());
            echo 'WORKER_DRAFT_ID ' . $draftId . "\n";
        } elseif ($mode === 'create-draft') {
            \Apps\Manufacturing\Controllers\ProductionPlansController::createDraft($input);
        }
        echo 'WORKER_RETURNED ' . $mode . "\n";
    } catch (Throwable $e) {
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
$productsFixture = APP_ROOT . '/storage/plancreate-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.part_machine_map', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations');
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");
\App\Core\AuditLogService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PCA-' . $suffix, 'PlanCreate Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PCB-' . $suffix, 'PlanCreate Org B']);
$orgB = (int)DB::conn()->insert_id;
$mkUser = static function (string $label, string $role, string $email) use ($suffix, $orgA): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$email, 'not-used', 'plancreate' . $label . $suffix, $role, 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgA, 'active']);
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility) VALUES (?,?,?,?,?,?)",
        [$id, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production']
    );
    return $id;
};
$leaderId = $mkUser('leader', 'Production Leader', 'leader-' . $suffix . '@example.test');
$operatorId = $mkUser('operator', 'Operator', 'operator-' . $suffix . '@example.test');
$adminId = $mkUser('admin', 'admin', 'boss-' . $suffix . '@example.test');
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['PlanCreate Part A', 'PC-A-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['PlanCreate Part B', 'PC-B-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['PC-M1', 'PlanCreate Machine', $orgA, 'Available', 1]);
$machineA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$leaderId, $machineA, $productA, 'production']);
DB::query('INSERT INTO user_operational_scopes (user_id, machine_id, part_id, task_type, is_active) VALUES (?,?,?,?,1)', [$adminId, $machineA, $productA, 'production']);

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
$today = date('Y-m-d');
$baseInput = static function (int $productId) use ($today, $machineA): array {
    return [
        'plan_date' => $today,
        'machine_id' => $machineA,
        'product_id' => $productId,
        'planned_qty' => 25,
        'runtime' => '',
        'sequence_no' => 1,
        'status' => 'Completed',
        'coverage_pct' => 55,
        'shortage_qty' => 9,
        'auto_created' => '1',
        'added_by' => 'victim-' . $GLOBALS['suffix'] . '@example.test',
        'plan_type' => 'Recovery',
        'reference_doctype' => 'DailyOrder',
        'reference_name' => 'DO-42',
        'notes' => 'crafted probe',
    ];
};
$GLOBALS['suffix'] = $suffix;

// 1+2+3+4+5: crafted manual create via canonical app controller as leader.
$r1 = $finish($spawn(['create-app', (string)$operatorId, json_encode($baseInput($productA))]));
$diag('create_app_worker', trim((string)$r1['out']) . ' | ' . trim((string)$r1['err']));
$planRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='crafted probe' ORDER BY id DESC LIMIT 1") ?: [];
$diag('created_plan', $planRow);
$check(($planRow['status'] ?? '') === 'Draft', 'crafted Completed status forced to Draft');
$check((int)($planRow['auto_created'] ?? -1) === 0, 'crafted auto_created=1 forced to 0');
$check(($planRow['added_by'] ?? '') === 'operator-' . $suffix . '@example.test', 'crafted added_by overridden with actor identity (non-privileged operator)', (string)($planRow['added_by'] ?? ''));
$check(((float)($planRow['coverage_pct'] ?? -1)) !== 55.0 && ((float)($planRow['shortage_qty'] ?? -1)) !== 9.0,
    'crafted coverage/shortage overridden by authoritative recalculation', json_encode([$planRow['coverage_pct'] ?? null, $planRow['shortage_qty'] ?? null]));
$check(($planRow['plan_type'] ?? '') === 'Recovery' && ($planRow['reference_doctype'] ?? '') === 'DailyOrder' && ($planRow['reference_name'] ?? '') === 'DO-42',
    'valid controlled plan_type/reference preserved');

// 6: invalid plan_type/reference_doctype normalized.
$badInput = $baseInput($productA);
$badInput['plan_type'] = 'BogusType';
$badInput['reference_doctype'] = 'BogusDoc';
$badInput['notes'] = 'invalid type probe';
$r2 = $finish($spawn(['create-app', (string)$leaderId, json_encode($badInput)]));
$badRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='invalid type probe' ORDER BY id DESC LIMIT 1") ?: [];
$diag('invalid_type_worker', trim((string)$r2['out']) . ' | ' . trim((string)$r2['err']));
$check(($badRow['plan_type'] ?? '') === 'Manual' && ($badRow['reference_doctype'] ?? null) === '',
    'invalid plan_type -> Manual, invalid reference_doctype -> empty', json_encode($badRow));

// 3b: privileged actor (admin) added_by preserved by established contract.
$privInput = $baseInput($productA);
$privInput['notes'] = 'privileged probe';
$privInput['added_by'] = 'boss-manual@example.test';
$r3 = $finish($spawn(['create-app', (string)$adminId, json_encode($privInput)]));
$privRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='privileged probe' ORDER BY id DESC LIMIT 1") ?: [];
$check(($privRow['added_by'] ?? '') === 'boss-manual@example.test' && ($privRow['status'] ?? '') === 'Draft',
    'privileged added_by preserved, status still Draft', json_encode($privRow));

// 7: foreign-org product admission (orgB product as orgA leader).
$foreignInput = $baseInput($productB);
$foreignInput['notes'] = 'foreign probe';
$r4 = $finish($spawn(['create-app', (string)$leaderId, json_encode($foreignInput)]));
$foreignRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='foreign probe' ORDER BY id DESC LIMIT 1") ?: [];
$diag('foreign_worker', trim((string)$r4['out']) . ' | ' . trim((string)$r4['err']));
$check($foreignRow === [], 'foreign-org product submission rejected, no persisted plan (admission enforced)', json_encode($foreignRow));

// NULL-owned (legacy) product remains admissible, matching form options.
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,NULL,1)', ['PlanCreate Legacy Part', 'PC-LEG-' . $suffix]);
$productLegacy = (int)DB::conn()->insert_id;
$legacyInput = $baseInput($productLegacy);
$legacyInput['notes'] = 'legacy null-org probe';
$rLegacy = $finish($spawn(['create-app', (string)$leaderId, json_encode($legacyInput)]));
$legacyRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='legacy null-org probe' ORDER BY id DESC LIMIT 1") ?: [];
$diag('legacy_worker', trim((string)$rLegacy['out']) . ' | ' . trim((string)$rLegacy['err']));
$check($legacyRow !== [] && ($legacyRow['status'] ?? '') === 'Draft', 'NULL-owned legacy product creation preserved (Draft)', json_encode($legacyRow));

// 8: module controller enforcement parity.
$modInput = $baseInput($productA);
$modInput['notes'] = 'module crafted probe';
$r5 = $finish($spawn(['create-module', (string)$operatorId, json_encode($modInput)]));
$modRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes='module crafted probe' ORDER BY id DESC LIMIT 1") ?: [];
$diag('module_worker', trim((string)$r5['out']) . ' | ' . trim((string)$r5['err']));
$check(($modRow['status'] ?? '') === 'Draft' && (int)($modRow['auto_created'] ?? -1) === 0
    && ($modRow['added_by'] ?? '') === 'operator-' . $suffix . '@example.test',
    'module controller enforces same manual-create contract', json_encode($modRow));

// 9: automated createDraft path unaffected (Draft + Recovery + DailyOrder defaults).
DB::query("INSERT INTO part_machine_map (product_id, machine_id, is_active) VALUES (?,?,1)", [$productA, $machineA]);
$r6 = $finish($spawn(['create-draft', (string)$leaderId, json_encode(['product_id' => $productA, 'daily_order_id' => 7, 'shortage_qty' => 12, 'required_date' => $today])]));
$draftRow = DB::fetchOne("SELECT * FROM production_plans WHERE status='Draft' AND plan_type='Recovery' ORDER BY id DESC LIMIT 1") ?: [];
$diag('draft_worker', trim((string)$r6['out']) . ' | ' . trim((string)$r6['err']));
$check(($draftRow['status'] ?? '') === 'Draft' && (int)($draftRow['auto_created'] ?? -1) === 0,
    'automated createDraft still creates Draft recovery plan', json_encode($draftRow));

// 11: form absence (source inspection, labeled as such).
$canonicalForm = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/production_plans/add.php');
$check(!str_contains($canonicalForm, 'name="status"') && !str_contains($canonicalForm, 'name="coverage_pct"')
    && !str_contains($canonicalForm, 'name="shortage_qty"') && !str_contains($canonicalForm, 'name="auto_created"'),
    'canonical manual form has no status/coverage/shortage/auto_created controls (source inspection)');
$check(str_contains($canonicalForm, "name=\"plan_type\"") && str_contains($canonicalForm, 'starts_as_draft'),
    'canonical form keeps controlled plan_type select + Draft notice (source inspection)');

// 12: locale resolution for the Draft notice.
if (function_exists('load_locale')) {
    $expectedDraft = [
        'en' => 'New manual plans start as Draft.',
        'ja' => '新しい手動計画は下書きとして開始します。',
        'ne' => 'नयाँ म्यानुअल योजनाहरू ड्राफ्टको रूपमा सुरु हुन्छन्।',
    ];
    foreach (['en', 'ja', 'ne'] as $lang) {
        $locale = load_locale($lang);
        $check(($locale['module.production_plans.starts_as_draft'] ?? null) === $expectedDraft[$lang], 'locale ' . $lang . ' starts_as_draft resolves');
    }
} else {
    $check(false, 'load_locale available');
}

// Coverage workspace wiring (source inspection + locale): shortage rows carry
// a start-draft POST form to the canonical route with the exact field
// contract createDraft consumes (already exercised above via worker).
$coverageView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/operator/coverage.php');
$check(str_contains($coverageView, '/coverage/draft-plan') && !str_contains($coverageView, '/apps/manufacturing/production-plans/start-draft')
    && str_contains($coverageView, 'name="shortage_qty"') && str_contains($coverageView, 'name="daily_order_id"')
    && str_contains($coverageView, 'name="required_date"'),
    'coverage shortage rows post to confined /u draft-plan route with product/shortage/order/date fields (source inspection)');
$shellRoutes = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$check(str_contains($shellRoutes, "'/u/coverage/draft-plan'") && str_contains($shellRoutes, 'createCoverageDraft'),
    'Shell /u coverage draft-plan route delegates to Manufacturing builder (source inspection)');
// Builder exercised directly with the exact form field contract.
DB::query('INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty) VALUES (CURDATE(), CURDATE(), ?, ?, 100)', ['CoverageProbe', $productA]);
$coverageDailyOrderId = (int)DB::conn()->insert_id;
$rCov = $finish($spawn(['coverage-draft-u', (string)$leaderId, json_encode(['product_id' => $productA, 'daily_order_id' => $coverageDailyOrderId, 'shortage_qty' => 12, 'required_date' => $today])]));
$covRow = DB::fetchOne("SELECT * FROM production_plans WHERE notes LIKE 'Coverage recovery draft created from dashboard.%' AND shortage_qty=12 ORDER BY id DESC LIMIT 1") ?: [];
$diag('coverage_draft_worker', [trim((string)$rCov['out']), trim((string)$rCov['err'])]);
$check($covRow !== [] && ($covRow['status'] ?? '') === 'Draft' && ($covRow['plan_type'] ?? '') === 'Recovery'
    && ($covRow['reference_doctype'] ?? '') === 'DailyOrder' && abs(((float)($covRow['shortage_qty'] ?? -1)) - 12.0) < 0.001,
    'coverage draft builder creates Draft recovery plan from form fields', json_encode($covRow));
if (function_exists('load_locale')) {
    $expectedDraft = [
        'en' => 'Create draft plan',
        'ja' => '下書き計画を作成',
        'ne' => 'ड्राफ्ट योजना बनाउनुहोस्',
    ];
    foreach (['en', 'ja', 'ne'] as $lang) {
        $locale = load_locale($lang);
        $check(($locale['operator.coverage.create_draft_plan'] ?? null) === $expectedDraft[$lang], 'locale ' . $lang . ' create_draft_plan resolves');
    }
}

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
