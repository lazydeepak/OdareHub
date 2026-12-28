<?php

declare(strict_types=1);

/**
 * Governed disposable-database-only IPM-040 qualification.
 *
 * Exit 0 = qualified disposable behavior, 1 = implementation failure,
 * 2 = missing/invalid disposable authorization. This entry point must never
 * accept the repository as APP_ROOT or use installed database credentials.
 */
$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 5)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-040 qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\QCEntries\Services\QcTraceabilityService;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

$passed = 0;
$failed = 0;
$pass = static function (string $label) use (&$passed): void {
    $passed++;
    echo "PASS: {$label}\n";
};
$fail = static function (string $label, string $detail = '') use (&$failed): void {
    $failed++;
    echo "FAIL: {$label}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
};
$check = static function (bool $condition, string $label, string $detail = '') use ($pass, $fail): void {
    $condition ? $pass($label) : $fail($label, $detail);
};
$column = static function (string $table, string $name): ?array {
    return DB::fetchOne(
        'SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable
         FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=?
         LIMIT 1',
        [$table, $name]
    );
};

$productsFixture = null;
try {
    $migration = new AppMigrationService();
    $migration->ensureCoreTables();
    DB::query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL DEFAULT 'User',
        twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
        twofa_secret VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $organizationDir = APP_ROOT . '/apps/Platform/modules/Organization/migrations';
    $sharedDir = APP_ROOT . '/apps/Shared/migrations';
    $productsDir = APP_ROOT . '/apps/Manufacturing/modules/Products/migrations';
    $plansDir = APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations';
    $entriesDir = APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations';
    $qcEntriesDir = APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations';
    $qcPlansDir = APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations';

    $migration->runMigrations('platform.organization', 'qualification', $organizationDir);
    $migration->runMigrations('shared', 'qualification', $sharedDir);

    /*
     * Products Migration 007 contains standalone CREATE INDEX statements that
     * the additive AppMigrationService intentionally does not own. Reuse the
     * established governed fixture pattern and apply every other Products
     * migration needed for Product organization admission.
     */
    $productsFixture = APP_ROOT . '/storage/ipm041-products-' . bin2hex(random_bytes(6));
    if (!mkdir($productsFixture, 0700, true)) {
        throw new RuntimeException('could not create runner-owned Products migration fixture');
    }
    foreach (glob($productsDir . '/*.sql') ?: [] as $file) {
        if (in_array(basename($file), [
            '007_products_processing_dispatch_mode.sql',
            '016_part_molds_organization_ownership.sql',
        ], true)) {
            continue;
        }
        if (!copy($file, $productsFixture . '/' . basename($file))) {
            throw new RuntimeException('could not stage Products migration fixture');
        }
    }
    $productsApplied = $migration->runMigrations(
        'manufacturing.products',
        'qualification',
        $productsFixture
    );
    $check(
        in_array('015_product_organization_ownership.sql', $productsApplied, true)
        || is_array($column('products', 'organization_id')),
        'Product organization ownership schema is present through governed migrations'
    );
    $check(
        $migration->runMigrations('manufacturing.products', 'qualification', $productsFixture) === [],
        'Products migration replay is idempotent'
    );

    $plansApplied = $migration->runMigrations('manufacturing.production_plans', 'qualification', $plansDir);
    $entriesApplied = $migration->runMigrations('manufacturing.production_entries', 'qualification', $entriesDir);
    // QCPlans is a declared dependency of QCEntries and owns qc_plans, which
    // 004_qc_progress_entry_ownership references by foreign key.
    $qcPlansApplied = $migration->runMigrations('manufacturing.qc_plans', 'qualification', $qcPlansDir);
    $qcApplied = $migration->runMigrations('manufacturing.qc_entries', 'qualification', $qcEntriesDir);
    $check(
        in_array('001_qc_plans.sql', $qcPlansApplied, true),
        'QCPlans schema is applied before QCEntries ownership migration'
    );
    $check(
        in_array('004_ipm036_revision_pin_snapshots.sql', $plansApplied, true),
        'ProductionPlans IPM snapshot migration is applied'
    );
    $check(
        in_array('002_ipm037_plan_references_and_actuals.sql', $entriesApplied, true),
        'ProductionEntries IPM reference migration is applied'
    );
    $check(
        in_array('003_ipm040_execution_linkage.sql', $qcApplied, true),
        'QCEntries IPM-040 linkage migration is applied'
    );
    $check(
        $migration->runMigrations('manufacturing.qc_entries', 'qualification', $qcEntriesDir) === [],
        'QCEntries migration replay is idempotent'
    );
    // The QC read model selects q.workflow_state, a runtime column normally added by
    // the demo/seed schema path. Complete that known fixture dependency explicitly;
    // no historical migration is modified and no business predicate is skipped.
    if ($column('qc_entries', 'workflow_state') === null) {
        DB::query("ALTER TABLE qc_entries ADD COLUMN workflow_state VARCHAR(32) NOT NULL DEFAULT 'draft'");
    }
    $check(
        is_array($column('qc_entries', 'workflow_state')),
        'QC workflow-state runtime column is present for the read model'
    );
    $linkColumn = $column('qc_entries', 'production_entry_id');
    $check(
        is_array($linkColumn)
        && $linkColumn['is_nullable'] === 'YES'
        && str_contains((string)$linkColumn['column_type'], 'int'),
        'QC execution identity is nullable and integer-compatible'
    );

    $suffix = bin2hex(random_bytes(5));
    DB::query(
        'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)',
        ['IPM041-A-' . $suffix, 'IPM041 Organization A']
    );
    $organizationA = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)',
        ['IPM041-B-' . $suffix, 'IPM041 Organization B']
    );
    $organizationB = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)',
        ['ipm041-' . $suffix . '@example.test', 'not-used', 'User']
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO org_user_memberships
            (user_id, organization_id, status, activated_at)
         VALUES (?, ?, "active", UTC_TIMESTAMP())',
        [$userId, $organizationA]
    );
    $user = static fn (): array => ['id' => $userId];
    $contextResult = ProductOrganizationScope::resolve($organizationA, $user);
    $context = $contextResult['context'] ?? null;
    $crossContext = ProductOrganizationScope::resolve($organizationB, $user);
    $check(
        $context instanceof OrganizationMembershipContext
        && ($contextResult['allowed'] ?? false) === true,
        'authenticated organization membership resolves the admitted context'
    );
    $check(
        ($crossContext['allowed'] ?? false) !== true
        && ($crossContext['context'] ?? null) === null,
        'cross-organization selection is denied'
    );
    if (!$context instanceof OrganizationMembershipContext) {
        throw new RuntimeException('IPM-040 organization context was not admitted');
    }

    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?, ?, ?)',
        ['IPM041 Product ' . $suffix, 'IPM041-' . $suffix, $organizationA]
    );
    $productId = (int)DB::conn()->insert_id;
    $snapshot = json_encode(['source' => 'ipm041', 'suffix' => $suffix], JSON_THROW_ON_ERROR);
    DB::query(
        'INSERT INTO production_plans
            (plan_date, machine_id, product_id, organization_id, mold_revision_id, mold_id,
             mold_revision_no, ipm_contract_version, ipm_engineering_snapshot,
             ipm_assumptions_snapshot, ipm_calculation_snapshot, planned_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            '2026-12-03', 1, $productId, $organizationA, 701, 301, 4, 'ipm-036-v1',
            $snapshot, $snapshot, $snapshot, '100.00', 'InProgress',
        ]
    );
    $planId = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO production_entries
            (production_plan_id, organization_id, production_date, shift, machine_id,
             product_id, produced_qty, rejected_qty, good_qty, status,
             ipm_mold_id, ipm_mold_revision_id, ipm_mold_revision_no,
             ipm_contract_version, ipm_engineering_snapshot,
             ipm_assumptions_snapshot, ipm_calculation_snapshot)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $planId, $organizationA, '2026-12-03', 'Day', 1, $productId,
            '20.00', '1.00', '19.00', 'Posted', 301, 701, 4, 'ipm-036-v1',
            $snapshot, $snapshot, $snapshot,
        ]
    );
    $productionEntryId = (int)DB::conn()->insert_id;

    $admitted = QcTraceabilityService::admitProductionEntry(
        $context,
        $productionEntryId,
        $productId,
        $planId
    );
    $check(
        $admitted['production_entry_id'] === $productionEntryId
        && $admitted['production_plan_id'] === $planId
        && $admitted['organization_id'] === $organizationA,
        'exact linked ProductionEntry admission succeeds'
    );
    $check(
        $admitted['ipm_mold_revision_id'] === 701
        && $admitted['ipm_mold_revision_no'] === 4,
        'admission preserves immutable historical revision identity'
    );

    $db = DB::conn();
    $db->begin_transaction();
    $rollbackId = 0;
    try {
        DB::query(
            'INSERT INTO qc_entries
                (production_plan_id, production_entry_id, product_id, qc_type,
                 checked_qty, pass_qty, fail_qty, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$planId, $productionEntryId, $productId, 'Final', '20.00', '19.00', '1.00', 'Open']
        );
        $rollbackId = (int)$db->insert_id;
        throw new RuntimeException('qualification rollback');
    } catch (Throwable) {
        $db->rollback();
    }
    $check(
        $rollbackId > 0
        && DB::fetchOne('SELECT id FROM qc_entries WHERE id=? LIMIT 1', [$rollbackId]) === null,
        'linked QC write rollback leaves no partial row'
    );

    DB::query(
        'INSERT INTO qc_entries
            (production_plan_id, production_entry_id, product_id, qc_type,
             checked_qty, pass_qty, fail_qty, status, workflow_state)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$planId, $productionEntryId, $productId, 'Final', '20.00', '19.00', '1.00', 'Approved', 'approved']
    );
    $approvedQcId = (int)$db->insert_id;
    $rows = QcTraceabilityService::entries($context, ['production_entry_id' => $productionEntryId]);
    $approvedRow = $rows[0] ?? [];
    $check(
        count($rows) === 1
        && (int)($approvedRow['qc_entry_id'] ?? 0) === $approvedQcId
        && ($approvedRow['quality_state'] ?? '') === 'approved'
        && ($approvedRow['historical_ipm_state'] ?? '') === 'attributed',
        'organization-scoped read model exposes exact approved attributed evidence'
    );
    $check(
        (string)($approvedRow['checked_qty'] ?? '') === '20.00'
        && (string)($approvedRow['pass_qty'] ?? '') === '19.00'
        && (string)($approvedRow['fail_qty'] ?? '') === '1.00'
        && (int)($approvedRow['production_quantity_incomplete'] ?? 1) === 0,
        'read model preserves descriptive QC quantities and complete production evidence'
    );

    DB::query(
        'INSERT INTO production_plans
            (plan_date, machine_id, product_id, organization_id, planned_qty, status)
         VALUES (?, ?, ?, ?, ?, ?)',
        ['2026-12-03', 1, $productId, $organizationA, '5.00', 'InProgress']
    );
    $incompletePlanId = (int)$db->insert_id;
    DB::query(
        'INSERT INTO production_entries
            (production_plan_id, organization_id, production_date, shift, machine_id,
             product_id, produced_qty, rejected_qty, good_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$incompletePlanId, $organizationA, '2026-12-03', 'Day', 1, $productId, '5.00', '0.00', '5.00', 'Posted']
    );
    $incompleteEntryId = (int)$db->insert_id;
    DB::query(
        'INSERT INTO qc_entries
            (production_plan_id, production_entry_id, product_id, qc_type,
             checked_qty, pass_qty, fail_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$incompletePlanId, $incompleteEntryId, $productId, 'Legacy', '5.00', '5.00', '0.00', 'Open']
    );
    $incompleteRows = QcTraceabilityService::entries($context, ['production_entry_id' => $incompleteEntryId]);
    $incompleteRow = $incompleteRows[0] ?? [];
    $check(
        ($incompleteRow['historical_ipm_state'] ?? '') === 'incomplete_snapshot_chain',
        'read model exposes incomplete historical attribution explicitly'
    );

    DB::query(
        'INSERT INTO qc_entries
            (production_plan_id, production_entry_id, product_id, qc_type,
             checked_qty, pass_qty, fail_qty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [null, null, $productId, 'Legacy', '2.00', '2.00', '0.00', 'Open']
    );
    $legacyQcId = (int)$db->insert_id;
    $legacyRaw = DB::fetchOne('SELECT production_entry_id FROM qc_entries WHERE id=? LIMIT 1', [$legacyQcId]);
    $check(
        is_array($legacyRaw) && $legacyRaw['production_entry_id'] === null,
        'legacy QC writer compatibility preserves NULL linkage'
    );

    QcTraceabilityService::assertImmutableLink(
        ['production_entry_id' => $productionEntryId, 'production_plan_id' => $planId],
        $productionEntryId,
        $planId
    );
    $immutableRejected = false;
    try {
        QcTraceabilityService::assertImmutableLink(
            ['production_entry_id' => $productionEntryId, 'production_plan_id' => $planId],
            $incompleteEntryId,
            $planId
        );
    } catch (Throwable) {
        $immutableRejected = true;
    }
    $check($immutableRejected, 'changed linked execution identity is rejected');
    QcTraceabilityService::assertImmutableLink([], 0, 0);
    $check(true, 'unlinked legacy identity remains compatible');
} catch (Throwable $e) {
    $fail('IPM-040 disposable qualification completed', $e->getMessage());
}

if ($productsFixture !== null && is_dir($productsFixture)) {
    foreach (glob($productsFixture . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($productsFixture);
}

echo "IPM-040 database qualification: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
