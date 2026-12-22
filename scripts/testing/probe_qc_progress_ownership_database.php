<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for 004_qc_progress_entry_ownership.sql.
 *
 * Exit 0 = qualified, 1 = implementation failure, 2 = missing/invalid
 * disposable authorization. Uses only the runner-attested OH_IPM environment:
 * it never falls back to the shared development database.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: QC ownership qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

// Child worker: one real updateQcProgress() call on its own connection.
if (($argv[1] ?? '') === '--worker') {
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require_once APP_ROOT . '/plugins/Base/Services/SuitePermissionTemplateService.php';
    require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
    $workerPlan = (int)($argv[2] ?? 0);
    $workerQty = (float)($argv[3] ?? 0);
    $workerResult = (string)($argv[4] ?? '');
    $workerUser = json_decode((string)($argv[5] ?? ''), true);
    $workerBarrier = (string)($argv[6] ?? '');
    $deadline = microtime(true) + 5.0;
    while (!is_file($workerBarrier) && microtime(true) < $deadline) {
        usleep(20000);
    }
    try {
        \Apps\Manufacturing\Services\ProcessingOperationService::updateQcProgress(
            ['qc_plan_id' => $workerPlan, 'checked_qty' => $workerQty, 'note' => 'concurrent-' . $workerQty],
            is_array($workerUser) ? $workerUser : null
        );
        file_put_contents($workerResult, 'ok');
    } catch (Throwable $e) {
        file_put_contents($workerResult, 'err:' . $e->getMessage());
    }
    exit(0);
}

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


// ===== Service-level qualification through the real updateQcProgress() =====
require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/plugins/Base/Services/SuitePermissionTemplateService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';

DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '',
    display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    role_tier VARCHAR(50) NULL,
    authority_role VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/qc-ownership-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (in_array(basename($file), ['007_products_processing_dispatch_mode.sql', '016_part_molds_organization_ownership.sql'], true)) {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);

DB::query("CREATE TABLE IF NOT EXISTS user_dashboard_assignments (
    user_id INT PRIMARY KEY,
    dashboard_type VARCHAR(80) NOT NULL,
    default_app VARCHAR(120) NULL,
    default_landing_page VARCHAR(255) NULL,
    assigned_apps TEXT NULL,
    access_profiles TEXT NULL,
    permissions TEXT NULL,
    view_access TEXT NULL,
    table_access TEXT NULL,
    chart_access TEXT NULL,
    account_class VARCHAR(80) NULL,
    selected_role_packs TEXT NULL,
    cross_functional_access TEXT NULL,
    me_dashboard_blocks TEXT NULL,
    me_plugin_cards TEXT NULL,
    operator_views TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS user_operational_scopes (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, machine_id INT NULL,
    part_id INT NULL, task_type VARCHAR(80) NULL, department_code VARCHAR(60) NULL,
    branch_code VARCHAR(60) NULL, ownership_role VARCHAR(60) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS user_role_duties (
    user_id INT PRIMARY KEY, duty_codes TEXT NULL, duty_notes TEXT NULL,
    updated_by VARCHAR(190) NULL, updated_at TIMESTAMP NULL, created_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS user_app_roles (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, app_key VARCHAR(120) NOT NULL,
    operational_role VARCHAR(120) NOT NULL, is_primary TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_user_app (user_id, app_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$suffix = bin2hex(random_bytes(4));
$newOrg = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, $label . ' ' . $suffix]);
    return (int)DB::conn()->insert_id;
};
$orgA = $newOrg('QC-A');
$orgB = $newOrg('QC-B');
$newProduct = static function (int $organizationId, string $label) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$label, $label . '-' . $suffix, $organizationId]);
    return (int)DB::conn()->insert_id;
};
$productA = $newProduct($orgA, 'QC Product A');
$productB = $newProduct($orgB, 'QC Product B');

$newUser = static function (string $label, string $profile, int $partId, int $organizationId, bool $member = true) use ($suffix): array {
    DB::query('INSERT INTO users (email, password_hash, role, authority_role, role_tier) VALUES (?,?,?,?,?)',
        [$label . '-' . $suffix . '@example.test', 'not-used', 'QC Leader', 'app_user', 'editor']);
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO user_dashboard_assignments
        (user_id, dashboard_type, default_app, default_landing_page, assigned_apps, access_profiles, permissions)
        VALUES (?,?,?,?,?,?,?)',
        [$id, 'my_work', 'manufacturing', '/', 'manufacturing', $profile, '']);
    if ($partId > 0) {
        DB::query('INSERT INTO user_operational_scopes (user_id, part_id, task_type, is_active) VALUES (?,?,?,1)', [$id, $partId, 'qc_check']);
    }
    if ($member) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $organizationId, 'active']);
    }
    return (array)DB::fetchOne('SELECT * FROM users WHERE id=? LIMIT 1', [$id]);
};
$ownerUser = $newUser('qc-owner', 'qc_operations', $productA, $orgA);
$unauthorizedUser = $newUser('qc-no-authority', '', 0, $orgA);
$readOnlyUser = $newUser('qc-readonly', 'readonly_observer', $productA, $orgA);
$outOfScopeUser = $newUser('qc-out-of-scope', 'qc_operations', $productA + 100, $orgA);
$crossOrgUser = $newUser('qc-cross-org', 'qc_operations', $productB, $orgA);

DB::query('INSERT INTO core_apps (app_key, app_name, version, app_type, status, install_path, manifest_json) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)', ['manufacturing', 'Manufacturing', '1.0.0', 'app', 'enabled', '/qualification', '{}']);

$createPlanFor = static function (int $productId): int {
    DB::query("INSERT INTO qc_plans (plan_date, product_id, planned_qty, status) VALUES (CURDATE(), ?, 10, 'Open')", [$productId]);
    return (int)DB::conn()->insert_id;
};
$expectDenied = static function (callable $operation): bool {
    try {
        $operation();
        return false;
    } catch (Throwable $e) {
        return true;
    }
};

// 1-2. Authorized creation and repeat update through the real service.
$servicePlan = $createPlanFor($productA);
ProcessingOperationService::updateQcProgress(['qc_plan_id' => $servicePlan, 'checked_qty' => 5, 'note' => 'first'], $ownerUser);
$serviceMarker = DB::fetchOne('SELECT qc_entry_id FROM qc_progress_entry_ownership WHERE qc_plan_id=? LIMIT 1', [$servicePlan]);
$serviceEntry = (int)($serviceMarker['qc_entry_id'] ?? 0);
ProcessingOperationService::updateQcProgress(['qc_plan_id' => $servicePlan, 'checked_qty' => 6, 'note' => 'second'], $ownerUser);
$serviceMarkerAfter = DB::fetchOne('SELECT qc_entry_id FROM qc_progress_entry_ownership WHERE qc_plan_id=? LIMIT 1', [$servicePlan]);
$serviceRow = DB::fetchOne('SELECT checked_qty FROM qc_entries WHERE id=? LIMIT 1', [$serviceEntry]);
$serviceCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE qc_plan_id=? AND production_entry_id IS NULL', [$servicePlan])['n'] ?? 0);
$check($serviceEntry > 0, 'the real service creates an ownership marker');
$check((int)($serviceMarkerAfter['qc_entry_id'] ?? 0) === $serviceEntry
    && abs((float)($serviceRow['checked_qty'] ?? 0) - 6.0) < 0.001
    && $serviceCount === 1,
    'a repeat service update keeps the same entry and applies the new quantity');

// 3. Unauthorized, read-only, out-of-scope and cross-organization identities.
$deniedCases = [
    'unauthorized identity' => [$unauthorizedUser, $productA],
    'read-only identity' => [$readOnlyUser, $productA],
    'out-of-scope product identity' => [$outOfScopeUser, $productA],
    'cross-organization identity' => [$crossOrgUser, $productB],
];
foreach ($deniedCases as $label => [$deniedUser, $deniedProduct]) {
    $deniedPlan = $createPlanFor($deniedProduct);
    $denied = $expectDenied(static fn () => ProcessingOperationService::updateQcProgress(
        ['qc_plan_id' => $deniedPlan, 'checked_qty' => 9, 'note' => 'denied'],
        $deniedUser
    ));
    $deniedEntryCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE qc_plan_id=?', [$deniedPlan])['n'] ?? 0);
    $deniedMarkerCount = $markerCount($deniedPlan);
    $deniedStatus = (string)(DB::fetchOne('SELECT status FROM qc_plans WHERE id=? LIMIT 1', [$deniedPlan])['status'] ?? '');
    $check($denied && $deniedEntryCount === 0 && $deniedMarkerCount === 0 && $deniedStatus === 'Open',
        $label . ' produces no mutation');
}

// 4. Legacy ambiguity and invalid marker through the real service.
$legacyPlan = $createPlanFor($productA);
$legacyOwned = $createEntry($legacyPlan);
DB::query('UPDATE qc_entries SET checked_qty=77 WHERE id=?', [$legacyOwned]);
$legacyDenied = $expectDenied(static fn () => ProcessingOperationService::updateQcProgress(
    ['qc_plan_id' => $legacyPlan, 'checked_qty' => 3, 'note' => 'legacy'],
    $ownerUser
));
$legacyAfter = DB::fetchOne('SELECT checked_qty FROM qc_entries WHERE id=? LIMIT 1', [$legacyOwned]);
$legacyStatus = (string)(DB::fetchOne('SELECT status FROM qc_plans WHERE id=? LIMIT 1', [$legacyPlan])['status'] ?? '');
$check($legacyDenied && abs((float)($legacyAfter['checked_qty'] ?? 0) - 77.0) < 0.001 && $legacyStatus === 'Open',
    'an unmarked legacy row is rejected without entry or plan-status change');

$invalidPlan = $createPlanFor($productA);
$invalidOwned = $createEntry($invalidPlan, 1);
DB::query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)', [$invalidPlan, $invalidOwned, 'qualification']);
DB::query('UPDATE qc_entries SET checked_qty=88 WHERE id=?', [$invalidOwned]);
$invalidDenied = $expectDenied(static fn () => ProcessingOperationService::updateQcProgress(
    ['qc_plan_id' => $invalidPlan, 'checked_qty' => 4, 'note' => 'invalid'],
    $ownerUser
));
$invalidAfter = DB::fetchOne('SELECT checked_qty FROM qc_entries WHERE id=? LIMIT 1', [$invalidOwned]);
$check($invalidDenied && abs((float)($invalidAfter['checked_qty'] ?? 0) - 88.0) < 0.001,
    'an invalid ownership marker is rejected without changing the entry');

// 5. Duplicate entry ownership isolated on a distinct available plan.
$duplicatePlan = $createPlanFor($productA);
$duplicateRejected = false;
try {
    DB::query('INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)', [$duplicatePlan, $serviceEntry, 'qualification']);
} catch (Throwable $e) {
    $duplicateRejected = (int)$e->getCode() === 1062 || str_contains($e->getMessage(), 'Duplicate');
}
$check($duplicateRejected && $markerCount($duplicatePlan) === 0,
    'the unique entry key rejects duplicate ownership on a distinct plan');

// 6. Forced failure after the entry insert rolls back the service transaction.
$failurePlan = $createPlanFor($productA);
$failureStatusBefore = (string)(DB::fetchOne('SELECT status FROM qc_plans WHERE id=? LIMIT 1', [$failurePlan])['status'] ?? '');
DB::query("CREATE TRIGGER qc_ownership_force_failure BEFORE INSERT ON qc_progress_entry_ownership FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced ownership failure'");
$failureDetected = $expectDenied(static fn () => ProcessingOperationService::updateQcProgress(
    ['qc_plan_id' => $failurePlan, 'checked_qty' => 7, 'note' => 'forced'],
    $ownerUser
));
DB::query('DROP TRIGGER IF EXISTS qc_ownership_force_failure');
$failureEntryCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE qc_plan_id=?', [$failurePlan])['n'] ?? 0);
$failureStatusAfter = (string)(DB::fetchOne('SELECT status FROM qc_plans WHERE id=? LIMIT 1', [$failurePlan])['status'] ?? '');
$check($failureDetected && $failureEntryCount === 0 && $markerCount($failurePlan) === 0
    && $failureStatusAfter === $failureStatusBefore,
    'a forced marker failure rolls back the entry and plan status');

// 7. Two independently connected concurrent service requests.
$concurrentPlan = $createPlanFor($productA);
$barrier = sys_get_temp_dir() . '/qc-ownership-barrier-' . bin2hex(random_bytes(6));
$resultOne = sys_get_temp_dir() . '/qc-ownership-result-' . bin2hex(random_bytes(6));
$resultTwo = sys_get_temp_dir() . '/qc-ownership-result-' . bin2hex(random_bytes(6));
$descriptors = [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']];
$userJson = json_encode($ownerUser);
$procOne = proc_open([PHP_BINARY, __FILE__, '--worker', (string)$concurrentPlan, '11', $resultOne, (string)$userJson, $barrier], $descriptors, $pipesOne);
$procTwo = proc_open([PHP_BINARY, __FILE__, '--worker', (string)$concurrentPlan, '12', $resultTwo, (string)$userJson, $barrier], $descriptors, $pipesTwo);
touch($barrier);
$exitOne = is_resource($procOne) ? proc_close($procOne) : -1;
$exitTwo = is_resource($procTwo) ? proc_close($procTwo) : -1;
@unlink($barrier);
$workerOne = (string)@file_get_contents($resultOne);
$workerTwo = (string)@file_get_contents($resultTwo);
@unlink($resultOne);
@unlink($resultTwo);
$concurrentEntryCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM qc_entries WHERE qc_plan_id=? AND production_entry_id IS NULL', [$concurrentPlan])['n'] ?? 0);
$concurrentMarkerCount = $markerCount($concurrentPlan);
$check($exitOne === 0 && $exitTwo === 0 && $workerOne === 'ok' && $workerTwo === 'ok',
    'both concurrent service requests complete: ' . $workerOne . '/' . $workerTwo);
$check($concurrentEntryCount === 1 && $concurrentMarkerCount === 1,
    'concurrent service requests leave exactly one contextual entry and one marker');

echo sprintf("QC ownership qualification: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
