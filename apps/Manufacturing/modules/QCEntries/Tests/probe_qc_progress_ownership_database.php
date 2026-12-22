<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for 004_qc_progress_entry_ownership.sql.
 *
 * Exit 0 = qualified, 1 = implementation failure, 2 = missing/invalid
 * disposable authorization. Uses only the runner-attested OH_IPM environment:
 * it never falls back to the shared development database.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 5)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: QC ownership qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProcessingOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
};

$cfg = require APP_ROOT . '/storage/db_config.php';
$cfg = is_array($cfg) ? $cfg : [];
$connect = static function () use ($cfg): mysqli {
    $conn = new mysqli(
        (string)($cfg['host'] ?? '127.0.0.1'),
        (string)($cfg['user'] ?? ''),
        (string)($cfg['pass'] ?? ''),
        (string)($cfg['name'] ?? ''),
        (int)($cfg['port'] ?? 3306)
    );
    if ($conn->connect_errno) {
        throw new RuntimeException('disposable connection failed');
    }
    $conn->set_charset('utf8mb4');
    return $conn;
};

// --- Environment identity and isolation ---
$dbRow = DB::fetchOne('SELECT DATABASE() AS db');
$check((string)($dbRow['db'] ?? '') === trim((string)getenv('OH_IPM_DB_NAME')),
    'probe runs on the runner-attested disposable database');
$datadir = realpath((string)getenv('OH_IPM_DB_DATADIR'));
$resourceRoot = realpath((string)getenv('OH_IPM_DB_RESOURCE_ROOT'));
$check($datadir !== false && $resourceRoot !== false && str_starts_with($datadir, rtrim($resourceRoot, '/') . '/'),
    'disposable datadir is contained by the attested resource root');
$check(realpath((string)getenv('OH_IPM_APP_ROOT')) !== realpath((string)getenv('OH_IPM_REPO')),
    'the isolated source root is not the working repository');
$check(file_exists((string)getenv('OH_IPM_DB_SOCKET')),
    'the dedicated disposable socket identity is present');

// --- Migration application and idempotency ---
$migration = new AppMigrationService();
$migration->ensureCoreTables();
$plansDir = APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations';
$qcEntriesDir = APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations';
$migration->runMigrations('manufacturing.qc_plans', 'qualification', $plansDir);
$applied = $migration->runMigrations('manufacturing.qc_entries', 'qualification', $qcEntriesDir);
$check(in_array('004_qc_progress_entry_ownership.sql', $applied, true),
    '004_qc_progress_entry_ownership.sql is applied');
$check($migration->runMigrations('manufacturing.qc_entries', 'qualification', $qcEntriesDir) === [],
    'migration replay is idempotent');

// --- Exact schema constraints ---
$columns = DB::fetchAll(
    "SELECT COLUMN_NAME AS column_name, COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable FROM information_schema.columns
     WHERE table_schema=DATABASE() AND table_name='qc_progress_entry_ownership'
     ORDER BY ordinal_position"
) ?: [];
$columnMap = [];
foreach ($columns as $column) {
    $columnMap[(string)$column['column_name']] = $column;
}
$check(($columnMap['qc_plan_id']['column_type'] ?? '') === 'int' && ($columnMap['qc_plan_id']['is_nullable'] ?? '') === 'NO',
    'qc_plan_id is a required signed INT');
$check(($columnMap['qc_entry_id']['column_type'] ?? '') === 'int' && ($columnMap['qc_entry_id']['is_nullable'] ?? '') === 'NO',
    'qc_entry_id is a required signed INT');

$indexes = DB::fetchAll(
    "SELECT INDEX_NAME AS index_name, NON_UNIQUE AS non_unique, COLUMN_NAME AS column_name FROM information_schema.statistics
     WHERE table_schema=DATABASE() AND table_name='qc_progress_entry_ownership'
     ORDER BY index_name, seq_in_index"
) ?: [];
$indexMap = [];
foreach ($indexes as $index) {
    $indexMap[(string)$index['index_name']][(int)$index['non_unique']] = (string)$index['column_name'];
}
$check(isset($indexMap['PRIMARY'][0]) && $indexMap['PRIMARY'][0] === 'qc_plan_id',
    'qc_plan_id is the primary key');
$check(isset($indexMap['uniq_qc_progress_entry'][0]) && $indexMap['uniq_qc_progress_entry'][0] === 'qc_entry_id',
    'qc_entry_id is unique');

$fks = DB::fetchAll(
    "SELECT CONSTRAINT_NAME AS constraint_name, REFERENCED_TABLE_NAME AS referenced_table_name, DELETE_RULE AS delete_rule
     FROM information_schema.referential_constraints
     WHERE constraint_schema=DATABASE() AND table_name='qc_progress_entry_ownership'"
) ?: [];
$fkTargets = [];
foreach ($fks as $fk) {
    $fkTargets[(string)$fk['referenced_table_name']] = strtoupper((string)$fk['delete_rule']);
}
$check(count($fks) === 2
    && ($fkTargets['qc_plans'] ?? '') === 'CASCADE'
    && ($fkTargets['qc_entries'] ?? '') === 'CASCADE',
    'both foreign keys exist with cascading deletion');
$engine = DB::fetchOne(
    "SELECT ENGINE AS engine FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='qc_progress_entry_ownership'"
);
$check(strtoupper((string)($engine['engine'] ?? '')) === 'INNODB',
    'ownership table uses InnoDB');

// --- Synthetic fixture rows ---
$createPlan = static function (): int {
    DB::query("INSERT INTO qc_plans (plan_date, product_id, planned_qty, status) VALUES (CURDATE(), 21, 10, 'Open')");
    return (int)DB::conn()->insert_id;
};
$createEntry = static function (int $planId, ?int $productionEntryId = null): int {
    DB::query(
        'INSERT INTO qc_entries (qc_plan_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status, production_entry_id)
         VALUES (?,?,?,?,?,?,?,?)',
        [$planId, 21, 'Final', 10, 9, 1, 'Open', $productionEntryId]
    );
    return (int)DB::conn()->insert_id;
};
$markerCount = static fn (int $planId): int => (int)(DB::fetchOne(
    'SELECT COUNT(*) AS n FROM qc_progress_entry_ownership WHERE qc_plan_id=?',
    [$planId]
)['n'] ?? 0);

// --- Concurrent ownership creation across two connections ---
$plan1 = $createPlan();
$entry1 = $createEntry($plan1);
$entry1b = $createEntry($plan1);
$connA = $connect();
$connB = $connect();
$connA->begin_transaction();
$insertA = $connA->query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (' . $plan1 . ',' . $entry1 . ',\'qualification\')');
$connB->query('SET innodb_lock_wait_timeout=1');
$connB->begin_transaction();
$insertB = $connB->query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (' . $plan1 . ',' . $entry1b . ',\'qualification\')');
$check($insertA === true && $insertB === false,
    'only one of two concurrent marker creations succeeds',
    'second error ' . (string)$connB->error);
$connA->commit();
$connB->rollback();
$check($markerCount($plan1) === 1, 'exactly one ownership marker exists after the race');

// --- Repeat update keeps the owned identity ---
$owned = (int)(DB::fetchOne('SELECT qc_entry_id FROM qc_progress_entry_ownership WHERE qc_plan_id=?', [$plan1])['qc_entry_id'] ?? 0);
DB::query('UPDATE qc_entries SET checked_qty=11, pass_qty=10 WHERE id=?', [$owned]);
DB::query('UPDATE qc_entries SET checked_qty=12, pass_qty=11 WHERE id=?', [$owned]);
$entryCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE qc_plan_id=? AND production_entry_id IS NULL', [$plan1])['n'] ?? 0);
$check($owned === $entry1 && $entryCount === 2,
    'repeat updates stay on the owned entry without adding progress rows');

// --- Legacy ambiguity rejection ---
$plan2 = $createPlan();
$legacyEntry = $createEntry($plan2);
$legacyDecision = ProcessingOperationService::qcProgressOwnershipDecision(null, false, true, true);
$check($markerCount($plan2) === 0 && $legacyDecision['action'] === 'conflict'
    && $legacyDecision['reason'] === 'unverified_contextual_ownership',
    'an unmarked legacy contextual row is rejected and never adopted');

// --- Invalid marker rejection ---
$plan3 = $createPlan();
$exactEntry = $createEntry($plan3, 1);
DB::query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)', [$plan3, $exactEntry, 'qualification']);
$markerRow = DB::fetchOne(
    'SELECT o.qc_entry_id, qe.production_entry_id FROM qc_progress_entry_ownership o
     JOIN qc_entries qe ON qe.id=o.qc_entry_id WHERE o.qc_plan_id=? LIMIT 1',
    [$plan3]
);
$markerValid = is_array($markerRow) && (int)($markerRow['production_entry_id'] ?? -1) === 0;
$invalidDecision = ProcessingOperationService::qcProgressOwnershipDecision($markerRow, $markerValid, true, true);
$check($markerValid === false && $invalidDecision['reason'] === 'ownership_marker_invalid',
    'a marker pointing at exact-linked evidence is rejected');

// --- Duplicate key enforcement ---
$duplicate = false;
try {
    DB::query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)', [$plan3, $entry1, 'qualification']);
} catch (Throwable $e) {
    $duplicate = str_contains($e->getMessage(), 'Duplicate') || (int)$e->getCode() === 1062;
}
$check($duplicate, 'the unique entry key rejects a second plan claiming the same entry');

// --- Cascading cleanup ---
DB::query('DELETE FROM qc_entries WHERE id=?', [$entry1]);
$check($markerCount($plan1) === 0, 'deleting the owned entry removes its marker');
$plan5 = $createPlan();
$entry5 = $createEntry($plan5);
DB::query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)', [$plan5, $entry5, 'qualification']);
DB::query('DELETE FROM qc_plans WHERE id=?', [$plan5]);
$check($markerCount($plan5) === 0, 'deleting the plan removes its marker');

// --- Transactional rollback ---
$connC = $connect();
$connC->begin_transaction();
$connC->query('INSERT INTO qc_entries (qc_plan_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status) VALUES (' . $plan2 . ',21,\'Final\',1,1,0,\'Open\')');
$rolledEntry = (int)$connC->insert_id;
$connC->query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (' . $plan2 . ',' . $rolledEntry . ',\'qualification\')');
$connC->rollback();
$check((int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE id=?', [$rolledEntry])['n'] ?? 0) === 0
    && $markerCount($plan2) === 0,
    'transaction rollback leaves neither entry nor marker');

echo sprintf("QC ownership qualification: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
