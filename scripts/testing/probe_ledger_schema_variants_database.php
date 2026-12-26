<?php
declare(strict_types=1);

/**
 * Governed disposable qualification comparing the two stock-ledger schema
 * provenances, each in its own disposable database instance (the runner
 * invokes this probe twice under labels ledger-schema-variants-a/-b and
 * passes the variant as argv[1]):
 *
 *  - Variant A: table created by migration 001 (no uniq_source index).
 *  - Variant B: table created by LedgerMaintenance::ensureSchema()
 *               (UNIQUE KEY uniq_source on source identity).
 *
 * Covers schema provenance, existence-check access path, rebuild timing
 * at identical distribution, duplicate-triple behavior, manual
 * NULL-source compatibility, controller product-reassignment cleanup for
 * Production/QC/Dispatch, balance chains, uniqueness-conflict rollback,
 * and reset=false idempotency. Timings are DIAG-only (no SLA asserted).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: schema-variants authorization unavailable: {$e->getMessage()}\n";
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
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php';

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$firstArg = (string)($argv[1] ?? 'a');
$isVariantArg = in_array($firstArg, ['a', 'b'], true);
$variant = $isVariantArg ? $firstArg : 'a';
$mode = $isVariantArg ? 'parent' : $firstArg;

if ($mode !== 'parent') {
    // Controller-reassignment workers run in child processes because the
    // controllers redirect/exit on completion paths. The parent asserts
    // persisted state afterwards; worker output is informational only.
    register_shutdown_function(static function (): void {
        $flash = [];
        foreach ((array)($_SESSION ?? []) as $key => $value) {
            $flash[(string)$key] = is_scalar($value) ? $value : gettype($value);
        }
        $last = error_get_last();
        echo 'WORKER_DIAG shutdown flash=' . json_encode($flash) . ' last_error=' . json_encode($last ? ($last['message'] ?? '') : null) . "\n";
    });
    $actAs((int)($argv[2] ?? 0));
    \App\Core\AuditLogService::ensureSchema();
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
    try {
        if ($mode === 'pe-reassign') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/bootstrap.php';
            $row = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1', [(int)$argv[3]]);
            $input = is_array($row) ? $row : [];
            $input['product_id'] = (int)$argv[4];
            \Plugins\ProductionEntries\Controllers\ProductionEntriesController::update($input);
        } elseif ($mode === 'qc-reassign') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/bootstrap.php';
            $row = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [(int)$argv[3]]);
            $input = is_array($row) ? $row : [];
            $input['product_id'] = (int)$argv[4];
            \Plugins\QCEntries\Controllers\QCEntriesController::update($input);
        } elseif ($mode === 'dispatch-reassign') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/bootstrap.php';
            $row = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [(int)$argv[3]]);
            $input = is_array($row) ? $row : [];
            $input['product_id'] = (int)$argv[4];
            $input['status_reason'] = 'Schema variant probe';
            \Plugins\DispatchEntries\Controllers\DispatchEntriesController::update($input);
        }
        echo 'WORKER_REASSIGN_RETURNED ' . $mode . "\n";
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
$productsFixture = APP_ROOT . '/storage/schemavar-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
if ($variant === 'a') {
    // Variant A: migration-first provenance. ensureSchema() must not run
    // before this point in the parent process.
    $migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
} else {
    // Variant B: ensureSchema-first provenance (creates table WITH
    // uniq_source). Ledger migration intentionally not run.
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
}
\App\Core\AuditLogService::ensureSchema();

echo 'DIAG variant=' . $variant . ' php=' . PHP_VERSION . ' mysql=' . json_encode(DB::fetchOne('SELECT VERSION() AS v, @@transaction_isolation AS iso, @@innodb_lock_wait_timeout AS lwt')) . "\n";

// Criterion 1: schema/index provenance.
$createRow = DB::fetchOne('SHOW CREATE TABLE stock_ledger_entries');
$createSql = (string)($createRow['Create Table'] ?? '');
$diag('show_create_contains_uniq_source', str_contains($createSql, 'uniq_source') ? 'yes' : 'no');
$indexRows = DB::fetchAll('SHOW INDEX FROM stock_ledger_entries') ?: [];
$uniqRows = array_values(array_filter($indexRows, static fn (array $r): bool => ($r['Key_name'] ?? '') === 'uniq_source'));
$diag('uniq_source_index_rows', json_encode($uniqRows));
if ($variant === 'a') {
    $check($uniqRows === [] && !str_contains($createSql, 'uniq_source'), 'variant A: migration table has no uniq_source index');
} else {
    $check($uniqRows !== [] && (int)($uniqRows[0]['Non_unique'] ?? 1) === 0, 'variant B: uniq_source present and UNIQUE');
    $check(array_map(static fn (array $r): string => (string)($r['Column_name'] ?? ''), $uniqRows) === ['source_module', 'source_id', 'movement_type'],
        'variant B: uniq_source column order (source_module, source_id, movement_type)');
}

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['SV-' . $suffix, 'SchemaVar Org']);
$orgId = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['schemavar-' . $suffix . '@example.test', 'not-used', 'schemavar' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgId, 'active']);
// QC controller update goes through requireAdminQcScope (the admin QC
// path): it needs qc_entries.leader.manage plus manufacturing module
// access via the assignment-row contracts (pattern copied from
// probe_qc_progress_ownership_database.php / probe_posting_concurrency).
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['schemavar-qc-' . $suffix . '@example.test', 'not-used', 'schemavarqc' . $suffix, 'QC Leader', 'app_user', 'editor']
);
$qcUserId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$qcUserId, $orgId, 'active']);
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
DB::query("INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES ('manufacturing','Manufacturing','1.0.0','business','enabled','apps/Manufacturing','{}') ON DUPLICATE KEY UPDATE status='enabled'");
DB::query(
    'INSERT INTO user_dashboard_assignments (user_id, dashboard_type, default_app, default_landing_page, assigned_apps, access_profiles, permissions) VALUES (?,?,?,?,?,?,?)',
    [$qcUserId, 'my_work', 'manufacturing', '/', 'manufacturing', 'qc_operations', 'qc_entries.leader.manage']
);
$actAs($userId);
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)', ['SV-M1', 'SchemaVar Machine', $orgId, 'Available', 1]);
$machineId = (int)DB::conn()->insert_id;

// Identical seeded distribution per variant: 10 products x
// (200 production + 100 dispatch + 100 QC) = 4000 synced rows.
$productCount = 10;
$productIds = [];
for ($p = 0; $p < $productCount; $p++) {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['SchemaVar Part ' . ($p + 1), 'SV-' . $suffix . '-' . ($p + 1), $orgId]);
    $productIds[] = (int)DB::conn()->insert_id;
}
$bulkInsert = static function (string $sqlPrefix, array $rowSqlList): void {
    foreach (array_chunk($rowSqlList, 1000) as $chunk) {
        DB::query($sqlPrefix . implode(',', $chunk));
    }
};
$today = date('Y-m-d');
foreach ($productIds as $productId) {
    $rows = [];
    for ($i = 0; $i < 200; $i++) {
        $rows[] = "('{$today}','Day',{$machineId},{$productId},2,0,2,'Posted',{$orgId})";
    }
    $bulkInsert("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, organization_id) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < 100; $i++) {
        // Default dispatch_status='Ready' is used deliberately: ordinary
        // update of a released (Completed) entry is blocked by governed
        // release authority, while Ready entries delete-without-resync
        // in syncLedgerState. The dispatch reassignment case below
        // asserts that Ready contract (entry moves, ledger row removed,
        // nothing re-synced until release).
        $rows[] = "({$productId},'{$today}',1,'completed','in_house')";
    }
    $bulkInsert("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < 100; $i++) {
        $rows[] = "({$productId},1,0,1)";
    }
    $bulkInsert("INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES ", $rows);
}
// Runtime entity schema-sync normally adds dispatch workflow_state
// (declared in EntityDefinition.php); disposable migrations do not.
// Complete the fixture schema equivalently (disposable only).
$dispatchColumns = array_map(static fn (array $r): string => (string)($r['Field'] ?? ''), DB::fetchAll('SHOW COLUMNS FROM dispatch_entries') ?: []);
if (!in_array('workflow_state', $dispatchColumns, true)) {
    DB::query("ALTER TABLE dispatch_entries ADD COLUMN workflow_state VARCHAR(40) NULL");
}
$firstProdEntry = (int)(DB::fetchOne('SELECT MIN(id) AS m FROM production_entries WHERE product_id=?', [$productIds[0]])['m'] ?? 0);
$firstQcEntry = (int)(DB::fetchOne('SELECT MIN(id) AS m FROM qc_entries WHERE product_id=?', [$productIds[0]])['m'] ?? 0);
$firstDispatchEntry = (int)(DB::fetchOne('SELECT MIN(id) AS m FROM dispatch_entries WHERE product_id=?', [$productIds[0]])['m'] ?? 0);
// Reassignment targets must be in editable states: production Draft
// (Posted is canEdit-locked) and dispatch Hold (ordinary update is
// governed-blocked for Ready/Partial/Dispatched, and Ready entries do
// not re-sync; Hold exercises delete-without-resync on ordinary edit).
DB::query("UPDATE production_entries SET status='Draft' WHERE id=?", [$firstProdEntry]);
DB::query("UPDATE dispatch_entries SET dispatch_status='Hold' WHERE id=?", [$firstDispatchEntry]);
DB::query('INSERT INTO user_operational_scopes (user_id, part_id, task_type, is_active) VALUES (?,?,?,1)', [$qcUserId, $productIds[0], 'qc_check']);
DB::query('INSERT INTO user_operational_scopes (user_id, part_id, task_type, is_active) VALUES (?,?,?,1)', [$qcUserId, $productIds[2], 'qc_check']);

$explainDelete = DB::fetchOne("EXPLAIN DELETE FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode')");
$diag('explain_global_delete', $explainDelete);

// Criterion 5 (setup part): manual NULL-source rows x2 before rebuild.
DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'ADJUST', 5, 0, 'SV-MAN-1', 'Ledger', NULL, 'manual null 1')", [$productIds[0]]);
DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'ADJUST', 7, 0, 'SV-MAN-2', 'Ledger', NULL, 'manual null 2')", [$productIds[0]]);
$manualCount = static fn (): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='Ledger' AND source_id IS NULL")['c'] ?? -1);
$check($manualCount() === 2, 'manual NULL-source rows coexist (x2) before rebuild');

// Criterion 3: comparable rebuild duration (DIAG only) + counts.
// Variant A additionally captures performance_schema digest deltas
// around this single rebuild (disposable instance-local setup only;
// no application or installed-MySQL configuration changes).
$digestBefore = null;
$digestAvailable = false;
if ($variant === 'a') {
    try {
        $consumer = DB::fetchOne("SELECT ENABLED FROM performance_schema.setup_consumers WHERE NAME = 'statements_digest'");
        if (($consumer['ENABLED'] ?? 'NO') !== 'YES') {
            DB::query("UPDATE performance_schema.setup_consumers SET ENABLED = 'YES' WHERE NAME = 'statements_digest'");
        }
        // Disposable-instance-local instrumentation enablement (allowed
        // within the attested instance; no installed-config changes).
        DB::query("UPDATE performance_schema.setup_instruments SET ENABLED = 'YES', TIMED = 'YES' WHERE NAME LIKE 'statement/%'");
        $diag('digest_consumers', DB::fetchAll("SELECT NAME, ENABLED FROM performance_schema.setup_consumers WHERE NAME LIKE '%digest%'") ?: []);
        $diag('digest_instruments_sample', DB::fetchAll("SELECT NAME, ENABLED, TIMED FROM performance_schema.setup_instruments WHERE NAME LIKE 'statement/sql/%' LIMIT 5") ?: []);
        DB::fetchOne('SELECT COUNT(*) AS c FROM performance_schema.events_statements_summary_by_digest');
        // The disposable app user has no PROCESS privilege: setup/digest
        // tables return empty result sets instead of errors. Availability
        // therefore requires actual consumer/instrument rows, not merely
        // a successful COUNT query.
        $digestAvailable = (DB::fetchAll("SELECT NAME FROM performance_schema.setup_consumers WHERE NAME LIKE '%digest%'") ?: []) !== [];
        $digestBefore = [];
        foreach (DB::fetchAll('SELECT DIGEST_TEXT, COUNT_STAR, SUM_TIMER_WAIT, SUM_ROWS_EXAMINED FROM performance_schema.events_statements_summary_by_digest') ?: [] as $digestRow) {
            $digestBefore[(string)($digestRow['DIGEST_TEXT'] ?? '')] = $digestRow;
        }
    } catch (Throwable $e) {
        $diag('digest_unavailable', $e->getMessage());
    }
}
$t0 = microtime(true);
$counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$rebuildSeconds = microtime(true) - $t0;
$diag('rebuild_seconds', number_format($rebuildSeconds, 3));
if ($variant === 'a') {
    $check($digestAvailable, 'digest instrumentation available in disposable instance');
    if ($digestAvailable && is_array($digestBefore)) {
        $categories = ['exists' => [0, 0.0, 0], 'insert' => [0, 0.0, 0], 'update_balance' => [0, 0.0, 0], 'delete' => [0, 0.0, 0], 'lock_select' => [0, 0.0, 0], 'other_ledger' => [0, 0.0, 0], 'other_all' => [0, 0.0, 0]];
        foreach (DB::fetchAll('SELECT DIGEST_TEXT, COUNT_STAR, SUM_TIMER_WAIT, SUM_ROWS_EXAMINED FROM performance_schema.events_statements_summary_by_digest') ?: [] as $digestRow) {
            $text = (string)($digestRow['DIGEST_TEXT'] ?? '');
            if (str_contains($text, 'performance_schema')) {
                continue;
            }
            $before = $digestBefore[$text] ?? ['COUNT_STAR' => 0, 'SUM_TIMER_WAIT' => 0, 'SUM_ROWS_EXAMINED' => 0];
            $dCount = (int)$digestRow['COUNT_STAR'] - (int)$before['COUNT_STAR'];
            $dSeconds = ((float)$digestRow['SUM_TIMER_WAIT'] - (float)$before['SUM_TIMER_WAIT']) / 1e12;
            $dRows = (int)$digestRow['SUM_ROWS_EXAMINED'] - (int)$before['SUM_ROWS_EXAMINED'];
            if ($dCount <= 0 && $dRows <= 0 && $dSeconds <= 0.0) {
                continue;
            }
            if (str_contains($text, '`stock_ledger_entries`') && str_contains($text, '`source_module`') && str_contains($text, '`source_id`') && str_contains($text, '`movement_type`') && str_contains($text, 'SELECT')) {
                $cat = 'exists';
            } elseif (str_contains($text, 'INSERT INTO `stock_ledger_entries`')) {
                $cat = 'insert';
            } elseif (str_contains($text, 'UPDATE `stock_ledger_entries`')) {
                $cat = 'update_balance';
            } elseif (str_contains($text, 'DELETE FROM `stock_ledger_entries`')) {
                $cat = 'delete';
            } elseif (str_contains($text, 'FROM `products`')) {
                $cat = 'lock_select';
            } elseif (str_contains($text, '`stock_ledger_entries`')) {
                $cat = 'other_ledger';
            } else {
                $cat = 'other_all';
            }
            $categories[$cat][0] += $dCount;
            $categories[$cat][1] += $dSeconds;
            $categories[$cat][2] += $dRows;
        }
        $totalDigestSeconds = 0.0;
        foreach ($categories as $catName => $agg) {
            $totalDigestSeconds += $agg[1];
            $diag('digest_' . $catName, 'count=' . $agg[0] . ' seconds=' . number_format($agg[1], 3) . ' rows_examined=' . $agg[2]);
            if ($catName === 'exists') {
                $diag('digest_exists_text_sample', 'see digest_exists category (source_module+source_id+movement_type SELECT)');
            }
        }
        $diag('digest_unaccounted_seconds', number_format(max(0.0, $rebuildSeconds - $totalDigestSeconds), 3));
        $rawAfter = DB::fetchAll('SELECT DIGEST_TEXT, COUNT_STAR, SUM_ROWS_EXAMINED FROM performance_schema.events_statements_summary_by_digest ORDER BY COUNT_STAR DESC LIMIT 8') ?: [];
        $diag('digest_raw_top_after', array_map(static fn (array $r): array => ['text' => substr((string)($r['DIGEST_TEXT'] ?? ''), 0, 120), 'count' => $r['COUNT_STAR'] ?? null, 'rows_examined' => $r['SUM_ROWS_EXAMINED'] ?? null], $rawAfter));
        $check(($categories['exists'][0] ?? 0) === 4000, 'exists-check digest executed once per seeded source (4000)', (string)($categories['exists'][0] ?? -1));
        $check(($categories['exists'][2] ?? 0) > 4000, 'exists-check rows examined exceed one per check (movement scan)', (string)($categories['exists'][2] ?? -1));
    }
}
$check(($counts['production'] ?? 0) === 2000 && ($counts['dispatch'] ?? 0) === 1000 && ($counts['qc'] ?? 0) === 1000,
    'rebuild inserts seeded 4000 synced rows', json_encode($counts));
$check($manualCount() === 2, 'manual NULL-source rows preserved by rebuild');

// Criterion 2 (after rebuild, populated table): existence-check access
// path. MySQL 9.6 EXPLAIN returns a tree string; assert on its content.
$explain = DB::fetchOne("EXPLAIN SELECT id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id={$firstProdEntry} AND movement_type='PRODUCTION_IN' LIMIT 1");
$explainText = (string)($explain['EXPLAIN'] ?? json_encode($explain));
$diag('explain_exists', $explainText);
if ($variant === 'b') {
    // MySQL 9.6 tree format does not name the index for a const unique
    // lookup; 'Rows fetched before execution' with cost 0..0 is its
    // signature (vs variant A's movement-index scan + filter).
    $check(str_contains($explainText, 'Rows fetched before execution'), 'variant B: exists check is a const unique lookup', $explainText);
} else {
    $check(!str_contains($explainText, 'uniq_source') && str_contains($explainText, 'idx_stock_ledger_movement'), 'variant A: exists check uses movement index, not uniq_source', $explainText);
}

// Criteria 4+9: duplicate triple behavior inside a rolled-back tx.
$existingRow = DB::fetchOne("SELECT product_id FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=? LIMIT 1", [$firstProdEntry]);
$tripleCount = static fn (): int => (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=? AND movement_type='PRODUCTION_IN'", [$firstProdEntry])['c'] ?? -1);
$conn = DB::conn();
$conn->begin_transaction();
$dupError = null;
try {
    DB::query("INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'PRODUCTION_IN', 2, 0, 'SV-DUP', 'ProductionEntries', ?, 'duplicate triple probe')", [$productIds[1], $firstProdEntry]);
} catch (Throwable $e) {
    $dupError = $e->getMessage();
}
$conn->rollback();
if ($variant === 'b') {
    $check($dupError !== null && str_contains($dupError, 'Duplicate'), 'variant B: duplicate triple rejected inside tx', (string)$dupError);
} else {
    $diag('duplicate_error_variant_a', $dupError);
    $check($dupError === null, 'variant A: duplicate triple accepted (no DB uniqueness)');
}
$check($tripleCount() === 1, 'rollback after duplicate probe leaves exactly one source row');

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
$chainOk = static function (int $productId): bool {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    foreach ($rows as $r) {
        $balance += (float)$r['qty_delta'];
        if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
            return false;
        }
    }
    return true;
};
$reassignCases = [
    ['pe-reassign', 'production_entries', $firstProdEntry, $productIds[1], 'ProductionEntries', $userId],
    ['qc-reassign', 'qc_entries', $firstQcEntry, $productIds[2], 'QCEntries', $qcUserId],
    ['dispatch-reassign', 'dispatch_entries', $firstDispatchEntry, $productIds[3], 'DispatchEntries', $userId],
];
foreach ($reassignCases as [$workerMode, $table, $entryId, $newProductId, $sourceModule, $workerUserId]) {
    $r = $finish($spawn([$workerMode, (string)$workerUserId, (string)$entryId, (string)$newProductId]));
    $diag($workerMode . '_worker', trim((string)$r['out']) . ' | ' . trim((string)$r['err']));
    $entryProduct = (int)(DB::fetchOne("SELECT product_id FROM {$table} WHERE id=?", [$entryId])['product_id'] ?? 0);
    $check($entryProduct === $newProductId, $workerMode . ': entry product reassigned', json_encode([$entryProduct, $newProductId]));
    $oldRows = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND product_id=?", [$sourceModule, $entryId, $productIds[0]])['c'] ?? -1);
    $newRows = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND product_id=?", [$sourceModule, $entryId, $newProductId])['c'] ?? -1);
    // Dispatch Ready entries intentionally do not re-sync on ordinary
    // update (delete-without-resync until release); PE/QC re-sync.
    $expectedNewRows = $workerMode === 'dispatch-reassign' ? 0 : 1;
    $check($oldRows === 0 && $newRows === $expectedNewRows, $workerMode . ': ledger row moved (old=0 new=' . $expectedNewRows . ')', json_encode([$oldRows, $newRows]));
    $check($chainOk($productIds[0]) && $chainOk($newProductId), $workerMode . ': old+new product chains consistent');
}

// Criterion 10: reset=false bootstrap idempotency. The first bootstrap
// pass heals exactly the Ready dispatch row deleted (not re-synced) by
// the dispatch reassignment; the second pass inserts nothing.
$boot1 = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$boot2 = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(false);
$check(($boot1['production'] ?? -1) === 0 && ($boot1['dispatch'] ?? -1) === 1 && ($boot1['qc'] ?? -1) === 0
    && ($boot2['production'] ?? -1) === 0 && ($boot2['dispatch'] ?? -1) === 0 && ($boot2['qc'] ?? -1) === 0,
    'reset=false bootstrap heals missing dispatch row once, then idempotent', json_encode([$boot1, $boot2]));
$dispatchHealed = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='DispatchEntries' AND source_id=? AND product_id=?", [$firstDispatchEntry, $productIds[3]])['c'] ?? -1);
$check($dispatchHealed === 1, 'bootstrap healed dispatch row under new product', (string)$dispatchHealed);

// Final integrity.
$synced = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode')")['c'] ?? -1);
$check($synced === 4000, 'final synced count remains 4000', (string)$synced);
$allChainsOk = true;
foreach ($productIds as $productId) {
    if (!$chainOk($productId)) {
        $allChainsOk = false;
        $diag('chain_broken_product', (string)$productId);
        break;
    }
}
$check($allChainsOk, 'all product balance chains consistent at end');
$check($manualCount() === 2, 'manual NULL-source rows preserved to end');

echo sprintf("RESULTS variant=%s passed=%d failed=%d\n", $variant, $passed, $failed);
exit($failed === 0 ? 0 : 1);
