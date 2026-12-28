<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the Work Entry
 * production-entry persistence delegation (Pass 196). Exercises the
 * exact owning-service sequence the composer now uses — real
 * ProductionEntryAuthority admission, ProductionEntryService::create,
 * transactional ProductionEntryRecordingService ledger sync — against
 * disposable tables: owned/legacy/foreign pairs, waste semantics,
 * sync rollback boundary, and idempotent re-sync at posting time.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: production persistence authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Core\EntityContext;
use App\Services\AppMigrationService;
use Plugins\Ledger\LedgerMaintenance;
use Plugins\ProductionEntries\ProductionEntryService;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;
use Plugins\ProductionEntries\Services\ProductionEntryRecordingService;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';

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

// Production entries schema: migrations 001-003 only (004 dispositions
// FK-chains to qc_entries, not needed for entry creation).
$entriesFixture = APP_ROOT . '/storage/production-entries-' . bin2hex(random_bytes(6));
mkdir($entriesFixture, 0700, true);
foreach (['001_production_entries.sql', '002_ipm037_plan_references_and_actuals.sql', '003_ipm038_submission_identity.sql'] as $file) {
    copy(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations/' . $file, $entriesFixture . '/' . $file);
}
$migration->runMigrations('manufacturing.production_entries', 'qualification', $entriesFixture);

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_name VARCHAR(190) NOT NULL DEFAULT '', machine_no VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, status VARCHAR(50) NULL)");
LedgerMaintenance::ensureSchema();

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Persistence ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');

$insertUser = static function (string $label) use ($suffix): array {
    DB::query(
        'INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)',
        ['persist-' . $label . '-' . $suffix . '@example.test', 'not-used', 'persist' . $label . $suffix, 'User ' . $label, 'Operator', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    return ['id' => $id, 'email' => 'persist-' . $label . '-' . $suffix . '@example.test', 'username' => 'persist' . $label . $suffix, 'display_name' => 'User ' . $label, 'role' => 'Operator', 'authority_role' => 'app_user'];
};
$actorA = $insertUser('a');
$actorB = $insertUser('b');
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorA['id'], $orgA, 'active']);
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorB['id'], $orgB, 'active']);

$insertProduct = static function (?int $orgId, string $label): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Persistence ' . $label, 'PP-' . $label, $orgId]);
    return (int)DB::conn()->insert_id;
};
$insertMachine = static function (?int $orgId, string $label): int {
    DB::query('INSERT INTO machines (machine_name, machine_no, organization_id, is_active, status) VALUES (?,?,?,?,?)', ['Persistence Machine ' . $label, 'PM-' . $label, $orgId, 1, 'Available']);
    return (int)DB::conn()->insert_id;
};
$productA = $insertProduct($orgA, 'A');
$machineA = $insertMachine($orgA, 'A');
$productLegacy = $insertProduct(null, 'L');
$machineLegacy = $insertMachine(null, 'L');

$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [], 'part_ids' => []];
$rowFor = static fn(string $table, int $id): ?array => DB::fetchOne("SELECT id, organization_id, is_active FROM {$table} WHERE id = ? LIMIT 1", [$id]);

// Mirror of the composer delegation: entity create, then ledger sync
// inside a transaction (sync participates; rollback leaves the Draft
// entry committed with no ledger effect, per the admin precedent).
$createViaServices = static function (array $data, int $organizationId, array $actor): int {
    $entryId = ProductionEntryService::create([
        'production_date' => (string)$data['production_date'],
        'shift' => (string)$data['shift'],
        'machine_id' => (int)$data['machine_id'],
        'product_id' => (int)$data['product_id'],
        'produced_qty' => (float)$data['produced_qty'],
        'rejected_qty' => (float)$data['rejected_qty'],
        'good_qty' => (float)$data['good_qty'],
        'status' => 'Draft',
        'notes' => (string)$data['notes'],
        'organization_id' => $organizationId > 0 ? $organizationId : null,
        'submission_identity' => null,
        'submission_fingerprint' => null,
    ], EntityContext::fromUser($actor));
    $db = DB::conn();
    $db->begin_transaction();
    try {
        ProductionEntryRecordingService::syncLedgerForEntry($entryId, (int)$data['product_id'], (float)$data['good_qty'], (string)$data['notes']);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return $entryId;
};

// 1) Owned production entry end to end.
$decision = ProductionEntryAuthority::authorizeCreationScope($rowFor('machines', $machineA), $rowFor('products', $productA), $actorA, $scope);
$check(($decision['allowed'] ?? false) === true && (int)($decision['organization_id'] ?? 0) === $orgA, 'owned pair admitted by real authority', json_encode($decision));
$entryId = $createViaServices([
    'production_date' => date('Y-m-d'), 'shift' => 'Day', 'machine_id' => $machineA, 'product_id' => $productA,
    'produced_qty' => 12.0, 'rejected_qty' => 2.0, 'good_qty' => 10.0, 'notes' => 'probe production',
], (int)$decision['organization_id'], $actorA);
$row = DB::fetchOne('SELECT * FROM production_entries WHERE id = ?', [$entryId]);
$check(is_array($row) && ($row['status'] ?? '') === 'Draft' && abs((float)($row['good_qty'] ?? -1) - 10.0) < 0.001 && (int)($row['organization_id'] ?? 0) === $orgA, 'entity create persists Draft row with good qty and org', json_encode($row));
$ledger = DB::fetchAll("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ? AND movement_type = 'PRODUCTION_IN'", [$entryId]) ?: [];
$check(count($ledger) === 1 && abs((float)($ledger[0]['qty_delta'] ?? -1) - 10.0) < 0.001, 'ledger sync posts good qty once at creation boundary', json_encode($ledger));

// Idempotent re-sync (posting-time boundary) replaces, never duplicates.
ProductionEntryRecordingService::syncLedgerForEntry($entryId, $productA, 10.0, 'probe production');
$ledgerAgain = DB::fetchAll("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ? AND movement_type = 'PRODUCTION_IN'", [$entryId]) ?: [];
$check(count($ledgerAgain) === 1, 're-sync at posting boundary stays idempotent (single ledger row)', (string)count($ledgerAgain));

// 2) Waste semantics: rejected only, no ledger effect.
$decisionW = ProductionEntryAuthority::authorizeCreationScope($rowFor('machines', $machineA), $rowFor('products', $productA), $actorA, $scope);
$wasteId = $createViaServices([
    'production_date' => date('Y-m-d'), 'shift' => 'Day', 'machine_id' => $machineA, 'product_id' => $productA,
    'produced_qty' => 0.0, 'rejected_qty' => 9.0, 'good_qty' => 0.0, 'notes' => '[WASTE] Process Defect: probe',
], (int)$decisionW['organization_id'], $actorA);
$wasteRow = DB::fetchOne('SELECT * FROM production_entries WHERE id = ?', [$wasteId]);
$check(is_array($wasteRow) && abs((float)($wasteRow['rejected_qty'] ?? -1) - 9.0) < 0.001 && abs((float)($wasteRow['good_qty'] ?? -1)) < 0.001 && ($wasteRow['status'] ?? '') === 'Draft', 'waste persists as Draft rejected-only entry', json_encode($wasteRow));
$wasteLedger = DB::fetchAll("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ?", [$wasteId]) ?: [];
$check($wasteLedger === [], 'waste creates no ledger effect');

// 3) Legacy pair.
$decisionL = ProductionEntryAuthority::authorizeCreationScope($rowFor('machines', $machineLegacy), $rowFor('products', $productLegacy), $actorA, $scope);
$check(($decisionL['allowed'] ?? false) === true && (int)($decisionL['organization_id'] ?? -1) === 0, 'legacy pair admitted with organization 0', json_encode($decisionL));
$legacyId = $createViaServices([
    'production_date' => date('Y-m-d'), 'shift' => 'Day', 'machine_id' => $machineLegacy, 'product_id' => $productLegacy,
    'produced_qty' => 5.0, 'rejected_qty' => 0.0, 'good_qty' => 5.0, 'notes' => 'probe legacy',
], 0, $actorA);
$legacyRow = DB::fetchOne('SELECT * FROM production_entries WHERE id = ?', [$legacyId]);
$check(is_array($legacyRow) && ($legacyRow['organization_id'] ?? null) === null, 'legacy entry persists with NULL organization', json_encode(['org' => $legacyRow['organization_id'] ?? null]));

// 4) Foreign actor denied by real admission; no row created.
$countBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM production_entries')['n'] ?? 0);
$decisionF = ProductionEntryAuthority::authorizeCreationScope($rowFor('machines', $machineA), $rowFor('products', $productA), $actorB, $scope);
$check(($decisionF['allowed'] ?? false) === false, 'foreign-organization actor denied by real admission', json_encode($decisionF));
$countAfter = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM production_entries')['n'] ?? 0);
$check($countBefore === $countAfter, 'denied admission creates no row');

// 5) Sync-phase rollback boundary: entry committed, ledger rolled back, re-sync recovers.
$rollbackId = ProductionEntryService::create([
    'production_date' => date('Y-m-d'), 'shift' => 'Day', 'machine_id' => $machineA, 'product_id' => $productA,
    'produced_qty' => 4.0, 'rejected_qty' => 0.0, 'good_qty' => 4.0, 'status' => 'Draft', 'notes' => 'probe rollback',
    'organization_id' => $orgA, 'submission_identity' => null, 'submission_fingerprint' => null,
], EntityContext::fromUser($actorA));
$db = DB::conn();
$db->begin_transaction();
ProductionEntryRecordingService::syncLedgerForEntry($rollbackId, $productA, 4.0, 'probe rollback');
$db->rollback();
$rolledLedger = DB::fetchAll("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ?", [$rollbackId]) ?: [];
$rolledRow = DB::fetchOne('SELECT id FROM production_entries WHERE id = ?', [$rollbackId]);
$check(is_array($rolledRow) && $rolledLedger === [], 'sync rollback leaves committed Draft entry with no partial ledger effect');
ProductionEntryRecordingService::syncLedgerForEntry($rollbackId, $productA, 4.0, 'probe rollback');
$recoveredLedger = DB::fetchAll("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ?", [$rollbackId]) ?: [];
$check(count($recoveredLedger) === 1, 're-sync after rollback posts exactly once');

// 6) Validation failure leaves no partial record.
$countBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM production_entries')['n'] ?? 0);
$threw = false;
try {
    ProductionEntryService::create([
        'production_date' => date('Y-m-d'), 'shift' => 'Day', 'product_id' => $productA,
        'produced_qty' => 1.0, 'rejected_qty' => 0.0, 'good_qty' => 1.0, 'status' => 'Draft', 'notes' => 'missing machine',
    ], EntityContext::fromUser($actorA));
} catch (Throwable) {
    $threw = true;
}
$countAfter = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM production_entries')['n'] ?? 0);
$check($threw && $countBefore === $countAfter, 'entity validation failure leaves no partial record');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
