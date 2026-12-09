<?php
declare(strict_types=1);

/**
 * Governed disposable-database-only IPM-020 qualification.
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
    echo "INCONCLUSIVE: IPM consolidated qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Products\Services\ProductMoldMutationAdmission;
use Plugins\Products\Services\ProductOrganizationScope;
use Plugins\InjectionMolding\Services\MoldRevisionReadException;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\InjectionMolding\Services\MoldMaterialContextService;
use Plugins\MaterialManagement\Services\MaterialMappingReadService;
use Plugins\MaterialManagement\Services\MaterialSchemaService;
use Apps\Manufacturing\Modules\Bom\BomReadService;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductMoldOwnership.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Bom/BomReadService.php';

/**
 * The child is used only after the parent has locked the canonical mold. It
 * proves a concurrent exact-owner deletion waits for the lock and cannot
 * delete before the parent releases it.
 */
if (getenv('OH_IPM_CONCURRENT_DELETE') === '1') {
    $moldId = (int)getenv('OH_IPM_CONCURRENT_MOLD_ID');
    $productId = (int)getenv('OH_IPM_CONCURRENT_PRODUCT_ID');
    $organizationId = (int)getenv('OH_IPM_CONCURRENT_ORGANIZATION_ID');
    $db = DB::conn();
    $ok = false;
    try {
        $db->begin_transaction();
        $row = DB::fetchOne(
            'SELECT id, product_id, organization_id
             FROM part_molds
             WHERE id=? AND product_id=? LIMIT 1 FOR UPDATE',
            [$moldId, $productId]
        );
        if (is_array($row)
            && (int)$row['organization_id'] === $organizationId
        ) {
            DB::query(
                'DELETE FROM part_molds
                 WHERE id=? AND product_id=? AND organization_id=? LIMIT 1',
                [$moldId, $productId, $organizationId]
            );
            $affected = DB::fetchOne('SELECT ROW_COUNT() AS affected_rows');
            if (!is_array($affected) || (int)($affected['affected_rows'] ?? 0) !== 1) {
                throw new RuntimeException('concurrent exact-owner delete affected an unexpected number of rows');
            }
        }
        $db->commit();
        $ok = true;
    } catch (Throwable) {
        try {
            $db->rollback();
        } catch (Throwable) {
        }
    }
    echo json_encode(['ok' => $ok], JSON_THROW_ON_ERROR) . "\n";
    exit($ok ? 0 : 1);
}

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
$tableExists = static function (string $table): bool {
    $row = DB::fetchOne(
        'SELECT COUNT(*) AS c
         FROM information_schema.tables
         WHERE table_schema=DATABASE() AND table_name=?',
        [$table]
    );
    return is_array($row) && (int)($row['c'] ?? 0) === 1;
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
$constraint = static function (string $table, string $name): ?array {
    return DB::fetchOne(
        'SELECT CONSTRAINT_NAME, DELETE_RULE, UPDATE_RULE
         FROM information_schema.referential_constraints
         WHERE constraint_schema=DATABASE() AND table_name=? AND constraint_name=?
         LIMIT 1',
        [$table, $name]
    );
};
$insertMold = static function (
    int $productId,
    string $code,
    ?int $organizationId
): int {
    DB::query(
        'INSERT INTO part_molds
            (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, ?, 1, ?)',
        [$organizationId, $productId, $code, 'IPM qualification mold ' . $code, 'active']
    );
    return (int)DB::conn()->insert_id;
};
$insertLegacyMold = static function (int $productId, string $code): int {
    DB::query(
        'INSERT INTO part_molds
            (product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, 1, ?)',
        [$productId, $code, 'IPM qualification legacy mold ' . $code, 'active']
    );
    return (int)DB::conn()->insert_id;
};

try {
    $migration = new AppMigrationService();
    $migration->ensureCoreTables();
    /*
     * Application::boot() owns this exact first-boot auth prerequisite.
     * The qualification intentionally does not boot the whole application
     * (which would install unrelated plugins); reproduce only the existing
     * Core table required by the revision foreign keys in this disposable DB.
     */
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
    $ipmDir = APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations';

    $organizationApplied = $migration->runMigrations(
        'platform.organization',
        'qualification',
        $organizationDir
    );
    $check(
        in_array('001_create_organization_tables.sql', $organizationApplied, true)
            || $tableExists('org_companies'),
        'Platform organization schema is installed through the existing migration ledger'
    );
    $migration->runMigrations('shared', 'qualification', $sharedDir);

    /*
     * Apply Products 001–015 against an existing legacy mold shape, then let
     * the real migration ledger install 016. This is the upgrade-compatible
     * path, not a second migration mechanism.
     */
    $legacyDir = APP_ROOT . '/storage/ipm020-products-' . bin2hex(random_bytes(6));
    if (!mkdir($legacyDir, 0700, true)) {
        throw new RuntimeException('could not create runner-owned migration fixture directory');
    }
    try {
        foreach (glob($productsDir . '/*.sql') ?: [] as $file) {
            /*
             * Migration 006 already adds both columns indexed by 007.
             * Migration 007 contains standalone CREATE INDEX statements,
             * which the AppMigrationService additive authority rejects. The
             * ordinary PluginManager lifecycle uses its own migration ledger
             * and the Products install hook remains the idempotent index path.
             * Keep the historical migration unchanged and stage the effective
             * pre-016 schema through the other ledger-owned migrations.
             */
            if (in_array(basename($file), [
                '007_products_processing_dispatch_mode.sql',
                '016_part_molds_organization_ownership.sql',
            ], true)) {
                continue;
            }
            if (!copy($file, $legacyDir . '/' . basename($file))) {
                throw new RuntimeException('could not stage legacy Products migration fixture');
            }
        }
        $legacyApplied = $migration->runMigrations(
            'manufacturing.products',
            'qualification',
            $legacyDir
        );
        $check(
            in_array('006_part_execution_planning_fields.sql', $legacyApplied, true)
                && in_array('008_part_molds_and_material_yield.sql', $legacyApplied, true)
                && in_array('015_product_organization_ownership.sql', $legacyApplied, true),
            'legacy Products and mold schema apply before Migration 016'
        );
        $check(
            !in_array('007_products_processing_dispatch_mode.sql', $legacyApplied, true)
                && str_contains(
                    (string)file_get_contents($productsDir . '/007_products_processing_dispatch_mode.sql'),
                    'CREATE INDEX'
                ),
            'qualification preserves historical Migration 007 outside AppMigrationService additive replay'
        );

        $suffix = bin2hex(random_bytes(5));
        DB::query(
            'INSERT INTO products (parts_name, parts_number) VALUES (?, ?)',
            ['IPM020 Legacy Product ' . $suffix, 'IPM020-LEG-' . $suffix]
        );
        $legacyProductId = (int)DB::conn()->insert_id;
        $legacyMoldId = $insertLegacyMold($legacyProductId, 'IPM020-LEG-' . $suffix);

        if (!copy(
            $productsDir . '/016_part_molds_organization_ownership.sql',
            $legacyDir . '/016_part_molds_organization_ownership.sql'
        )) {
            throw new RuntimeException('could not stage the exact Products Migration 016 fixture');
        }
        $productsApplied = $migration->runMigrations(
            'manufacturing.products',
            'qualification',
            $legacyDir
        );
        $check(
            in_array('016_part_molds_organization_ownership.sql', $productsApplied, true),
            'Products Migration 016 installs through the real migration ledger'
        );
        $check(
            $migration->runMigrations('manufacturing.products', 'qualification', $legacyDir) === [],
            'Products migration upgrade/replay is ledger-idempotent'
        );

        $legacyMold = DB::fetchOne(
            'SELECT organization_id FROM part_molds WHERE id=? LIMIT 1',
            [$legacyMoldId]
        );
        $check(
            is_array($legacyMold) && $legacyMold['organization_id'] === null,
            'Migration 016 preserves nullable legacy mold ownership'
        );
    } finally {
        foreach (glob($legacyDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($legacyDir);
    }

    $ipmApplied = $migration->runMigrations(
        'manufacturing.injection_molding',
        'qualification',
        $ipmDir
    );
    $check(
        in_array('001_create_ipm_mold_revisions.sql', $ipmApplied, true),
        'InjectionMolding revision schema installs through the migration ledger'
    );
    $check(
        $migration->runMigrations('manufacturing.injection_molding', 'qualification', $ipmDir) === [],
        'InjectionMolding revision migration replay is ledger-idempotent'
    );
    $check(
        in_array('003_revision_process_configuration.sql', $ipmApplied, true),
        'IPM-033 process configuration migration installs through the existing ledger'
    );
    $processColumns = [
        'effective_cavity_count',
        'setup_duration_sec',
        'mold_changeover_duration_sec',
        'expected_process_loss_pct',
        'part_weight_g',
        'runner_sprue_weight_g',
    ];
    $processColumnsPresent = true;
    foreach ($processColumns as $processColumn) {
        if (!is_array($column('ipm_mold_revisions', $processColumn))) {
            $processColumnsPresent = false;
            break;
        }
    }
    $check(
        $processColumnsPresent,
        'IPM-033 process configuration columns are present on revision history'
    );
    $check(
        $migration->runMigrations('manufacturing.injection_molding', 'qualification', $ipmDir) === [],
        'IPM-033 migration replay remains idempotent'
    );
    $check(
        in_array('004_revision_material_configuration.sql', $ipmApplied, true),
        'IPM-034 material configuration migration installs through the existing ledger'
    );
    $materialColumnsPresent = true;
    foreach ([
        'material_mapping_id',
        'material_loss_mode',
        'material_rejection_pct',
        'material_regrind_ratio_pct',
    ] as $materialColumn) {
        if (!is_array($column('ipm_mold_revisions', $materialColumn))) {
            $materialColumnsPresent = false;
            break;
        }
    }
    $check(
        $materialColumnsPresent,
        'IPM-034 material configuration columns are present on revision history'
    );
    $check(
        $migration->runMigrations('manufacturing.injection_molding', 'qualification', $ipmDir) === [],
        'IPM-034 migration replay remains idempotent'
    );

    $partMoldOrganization = $column('part_molds', 'organization_id');
    $check(
        is_array($partMoldOrganization)
            && $partMoldOrganization['is_nullable'] === 'YES'
            && str_contains((string)$partMoldOrganization['column_type'], 'int'),
        'Migration 016 schema is nullable and integer-compatible'
    );
    $check(
        is_array($constraint('part_molds', 'fk_part_molds_organization'))
            && $constraint('part_molds', 'fk_part_molds_organization')['DELETE_RULE'] === 'RESTRICT',
        'canonical mold organization FK is restrictive'
    );
    $revisionOrganization = $column('ipm_mold_revisions', 'organization_id');
    $check(
        is_array($revisionOrganization)
            && $revisionOrganization['is_nullable'] === 'NO'
            && str_contains((string)$revisionOrganization['column_type'], 'int'),
        'revision organization ownership is mandatory and integer-compatible'
    );
    $check(
        is_array($constraint('ipm_mold_revisions', 'fk_ipm_revision_mold'))
            && is_array($constraint('ipm_mold_revisions', 'fk_ipm_revision_organization'))
            && $constraint('ipm_mold_revisions', 'fk_ipm_revision_mold')['DELETE_RULE'] === 'RESTRICT'
            && $constraint('ipm_mold_revisions', 'fk_ipm_revision_organization')['DELETE_RULE'] === 'RESTRICT',
        'revision mold and organization FKs are restrictive'
    );

    $suffix = bin2hex(random_bytes(5));
    foreach ([
        ['code' => 'IPM020-A-' . $suffix, 'name' => 'IPM020 Organization A'],
        ['code' => 'IPM020-B-' . $suffix, 'name' => 'IPM020 Organization B'],
    ] as $organization) {
        DB::query(
            'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)',
            [$organization['code'], $organization['name']]
        );
    }
    $organizationRows = DB::fetchAll(
        'SELECT id, company_code
         FROM org_companies
         WHERE company_code IN (?, ?)
         ORDER BY company_code ASC',
        ['IPM020-A-' . $suffix, 'IPM020-B-' . $suffix]
    );
    $organizationByCode = [];
    foreach ($organizationRows as $organizationRow) {
        $organizationByCode[(string)$organizationRow['company_code']] = (int)$organizationRow['id'];
    }
    $organizationA = $organizationByCode['IPM020-A-' . $suffix] ?? 0;
    $organizationB = $organizationByCode['IPM020-B-' . $suffix] ?? 0;
    $check($organizationA > 0 && $organizationB > 0, 'namespaced qualification organizations are persisted');
    if ($organizationA <= 0 || $organizationB <= 0) {
        throw new RuntimeException('qualification organization read-back failed');
    }
    DB::query(
        'INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)',
        ['ipm020-' . $suffix . '@example.test', 'not-used', 'User']
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO org_user_memberships
            (user_id, organization_id, status, activated_at)
         VALUES (?, ?, "active", UTC_TIMESTAMP())',
        [$userId, $organizationA]
    );
    $authenticatedUser = static fn (): array => ['id' => $userId];
    $contextResult = ProductOrganizationScope::resolve(
        $organizationA,
        $authenticatedUser
    );
    $context = $contextResult['context'] ?? null;
    $check(
        ($contextResult['allowed'] ?? false) === true
            && $context instanceof OrganizationMembershipContext
            && $context->organizationId() === $organizationA,
        'active membership resolves the authoritative organization context'
    );
    $crossContext = ProductOrganizationScope::resolve(
        $organizationB,
        $authenticatedUser
    );
    $check(
        ($crossContext['allowed'] ?? false) !== true
            && ($crossContext['context'] ?? null) === null,
        'cross-organization selection is denied without membership evidence'
    );

    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?, ?, ?)',
        ['IPM020 Owned Product ' . $suffix, 'IPM020-OWN-' . $suffix, $organizationA]
    );
    $productId = (int)DB::conn()->insert_id;
    $creationAdmission = ProductMoldMutationAdmission::admitCreation(
        ['organization_id' => $organizationA],
        $authenticatedUser
    );
    $check(
        ($creationAdmission['allowed'] ?? false) === true
            && ($creationAdmission['organization_id'] ?? 0) === $organizationA,
        'authorized mold creation admission derives ownership from membership'
    );
    $ownedMoldId = $insertMold($productId, 'IPM020-OWN-' . $suffix, $organizationA);
    $ownedMold = DB::fetchOne(
        'SELECT id, product_id, organization_id FROM part_molds WHERE id=? LIMIT 1',
        [$ownedMoldId]
    );
    $check(
        is_array($ownedMold)
            && (int)$ownedMold['organization_id'] === $organizationA,
        'authorized mold creation persists the validated organization'
    );
    $wrongDeletion = ProductMoldMutationAdmission::admitDeletion(
        $ownedMold ?: [],
        $organizationB,
        $authenticatedUser
    );
    $check(
        ($wrongDeletion['allowed'] ?? false) !== true
            && ($wrongDeletion['mold'] ?? null) === null,
        'cross-organization mold deletion admission is denied without disclosure'
    );

    $legacyAdmission = ProductMoldMutationAdmission::admitDeletion(
        ['id' => $legacyMoldId, 'product_id' => $legacyProductId, 'organization_id' => null],
        $organizationA,
        $authenticatedUser
    );
    $check(
        ($legacyAdmission['allowed'] ?? false) !== true
            && ($legacyAdmission['mold'] ?? null) === null,
        'NULL-owned legacy mold deletion admission is denied'
    );

    $db = DB::conn();
    $db->begin_transaction();
    $rollbackProductId = 0;
    $rollbackMoldId = 0;
    try {
        DB::query(
            'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?, ?, ?)',
            ['IPM020 Rollback Product ' . $suffix, 'IPM020-RB-' . $suffix, $organizationA]
        );
        $rollbackProductId = (int)$db->insert_id;
        $rollbackMoldId = $insertMold($rollbackProductId, 'IPM020-RB-' . $suffix, $organizationA);
        throw new RuntimeException('qualification rollback');
    } catch (Throwable) {
        $db->rollback();
    }
    $check(
        DB::fetchOne('SELECT id FROM part_molds WHERE id=? LIMIT 1', [$rollbackMoldId]) === null
            && DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1', [$rollbackProductId]) === null,
        'mold creation transaction rollback leaves no partial rows'
    );

    $affectedRows = 0;
    DB::query(
        'DELETE FROM part_molds WHERE id=? AND product_id=? AND organization_id=? LIMIT 1',
        [$ownedMoldId, $productId, $organizationB]
    );
    $affectedResult = DB::fetchOne('SELECT ROW_COUNT() AS affected_rows');
    $affectedRows = is_array($affectedResult) ? (int)($affectedResult['affected_rows'] ?? 0) : 0;
    $check($affectedRows === 0, 'wrong-owner mold delete validates zero affected rows');

    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?, ?, ?)',
        ['IPM020 Delete Product ' . $suffix, 'IPM020-DEL-' . $suffix, $organizationA]
    );
    $deleteProductId = (int)$db->insert_id;
    $deleteMoldId = $insertMold($deleteProductId, 'IPM020-DEL-' . $suffix, $organizationA);
    $deleteAdmission = ProductMoldMutationAdmission::admitDeletion(
        DB::fetchOne(
            'SELECT id, product_id, organization_id FROM part_molds WHERE id=? LIMIT 1',
            [$deleteMoldId]
        ) ?: [],
        $organizationA,
        $authenticatedUser
    );
    $check(($deleteAdmission['allowed'] ?? false) === true, 'authorized mold deletion admission succeeds');
    DB::query(
        'DELETE FROM part_molds WHERE id=? AND product_id=? AND organization_id=? LIMIT 1',
        [$deleteMoldId, $deleteProductId, $organizationA]
    );
    $deleteAffected = DB::fetchOne('SELECT ROW_COUNT() AS affected_rows');
    $check(
        is_array($deleteAffected) && (int)($deleteAffected['affected_rows'] ?? 0) === 1,
        'authorized mold deletion affects exactly one row'
    );
    $check(
        DB::fetchOne('SELECT id FROM part_molds WHERE id=? LIMIT 1', [$deleteMoldId]) === null,
        'authorized mold deletion removes the exact canonical row'
    );

    $revisionMoldId = $ownedMoldId;
    foreach ([
        ['revision_no' => 1, 'status' => 'draft', 'released_at' => null],
        ['revision_no' => 2, 'status' => 'released', 'released_at' => '2026-01-02 00:00:00'],
        ['revision_no' => 3, 'status' => 'superseded', 'released_at' => '2026-01-03 00:00:00'],
        ['revision_no' => 4, 'status' => 'archived', 'released_at' => '2026-01-04 00:00:00'],
    ] as $revision) {
        DB::query(
            'INSERT INTO ipm_mold_revisions
                (mold_id, organization_id, revision_no, status, released_at)
             VALUES (?, ?, ?, ?, ?)',
            [
                $revisionMoldId,
                $organizationA,
                $revision['revision_no'],
                $revision['status'],
                $revision['released_at'],
            ]
        );
    }
    DB::query(
        'INSERT INTO ipm_mold_revisions
            (mold_id, organization_id, revision_no, status, released_at)
         VALUES (?, ?, ?, "draft", NULL)',
        [$revisionMoldId, $organizationB, 99]
    );
    $mismatchedRevisionId = (int)$db->insert_id;
    DB::query(
        'INSERT INTO ipm_mold_revisions
            (mold_id, organization_id, revision_no, status, released_at)
         VALUES (?, ?, ?, "draft", NULL)',
        [$legacyMoldId, $organizationA, 1]
    );
    $nullOwnedRevisionId = (int)$db->insert_id;

    MaterialSchemaService::ensureSchema();
    $check(
        $tableExists('materials') && $tableExists('part_material_map'),
        'IPM-034 qualifies against the existing runtime-owned material schema without adding a second master'
    );
    DB::query(
        'INSERT INTO materials (material_number, material_name, uom, is_active) VALUES (?, ?, ?, 1)',
        ['IPM034-MAT-' . $suffix, 'IPM034 Qualification Material', 'kg']
    );
    $materialId = (int)$db->insert_id;
    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id, item_ref) VALUES (?, ?, ?, ?)',
        ['IPM034 Product B ' . $suffix, 'IPM034-B-' . $suffix, $organizationB, 910002]
    );
    $materialProductB = (int)$db->insert_id;
    DB::query('UPDATE products SET item_ref=? WHERE id=? AND organization_id=?', [910001, $productId, $organizationA]);
    DB::query(
        'INSERT INTO part_material_map
            (product_id, material_id, qty_per_part, uom, scrap_pct, is_active)
         VALUES (?, ?, ?, ?, ?, 1)',
        [$productId, $materialId, '0.0200', 'kg', '1.50']
    );
    $materialMappingA = (int)$db->insert_id;
    DB::query(
        'INSERT INTO part_material_map
            (product_id, material_id, qty_per_part, uom, scrap_pct, is_active)
         VALUES (?, ?, ?, ?, ?, 1)',
        [$materialProductB, $materialId, '0.0300', 'kg', '0.00']
    );
    $materialMappingB = (int)$db->insert_id;
    DB::query(
        'INSERT INTO manufacturing_bom (finished_item_ref, version, revision, status) VALUES (?, ?, ?, ?)',
        [910001, '1.0', 1, 'released']
    );
    $bomA = (int)$db->insert_id;
    DB::query(
        'INSERT INTO manufacturing_bom_line (bom_id, component_item_ref, quantity, unit, sequence) VALUES (?, ?, ?, ?, ?)',
        [$bomA, 919999, '0.0250', 'kg', 1]
    );
    DB::query(
        'INSERT INTO manufacturing_bom (finished_item_ref, version, revision, status) VALUES (?, ?, ?, ?)',
        [910002, '1.0', 1, 'released']
    );
    $bomB = (int)$db->insert_id;
    DB::query(
        'INSERT INTO manufacturing_bom_line (bom_id, component_item_ref, quantity, unit, sequence) VALUES (?, ?, ?, ?, ?)',
        [$bomB, 929999, '0.0300', 'kg', 1]
    );
    DB::query(
        'UPDATE ipm_mold_revisions
         SET effective_cavity_count=6, expected_process_loss_pct=2.5000,
             part_weight_g=20.0000, runner_sprue_weight_g=8.0000,
             material_mapping_id=?, material_loss_mode=\'combined\',
             material_regrind_ratio_pct=20.0000, effective_from=\'2026-01-01\'
         WHERE mold_id=? AND organization_id=? AND revision_no=1',
        [$materialMappingA, $revisionMoldId, $organizationA]
    );
    $materialRevisionRow = DB::fetchOne(
        'SELECT revision_id FROM ipm_mold_revisions WHERE mold_id=? AND organization_id=? AND revision_no=1',
        [$revisionMoldId, $organizationA]
    );
    $materialRevisionId = (int)($materialRevisionRow['revision_id'] ?? 0);
    $materialRevision = MoldRevisionReadService::findByRevisionId($materialRevisionId, $revisionMoldId, $context);
    $check(
        is_array($materialRevision)
            && (int)($materialRevision['material_mapping_id'] ?? 0) === $materialMappingA
            && (int)($materialRevision['product_id'] ?? 0) === $productId,
        'revision read projection preserves the live mapping and canonical Product identity'
    );
    $materialContext = MoldMaterialContextService::forRevision(
        $ownedMold ?: [],
        $materialRevision ?: [],
        $context,
        '1000'
    );
    $check(
        ($materialContext['mapping_status'] ?? '') === 'linked'
            && (int)($materialContext['mapping']['id'] ?? 0) === $materialMappingA
            && ($materialContext['material_master_scope'] ?? '') === 'unverified_global_material_master',
        'organization-owned Product admits the exact live material mapping without inferring master ownership'
    );
    $check(
        ($materialContext['calculation']['gross_material'] ?? '') === '20.5410'
            && ($materialContext['calculation']['regrind_material'] ?? '') === '4.1082',
        'disposable material context reproduces the deterministic combined requirement'
    );
    $check(
        ($materialContext['inventory']['status'] ?? '') === 'unavailable'
            && ($materialContext['inventory']['quantity'] ?? null) === null,
        'inventory remains unavailable in the authenticated organization context'
    );
    $check(
        ($materialContext['bom_context']['available'] ?? false) === true
            && (int)($materialContext['bom_context']['bom']['id'] ?? 0) === $bomA
            && count($materialContext['bom_context']['lines'] ?? []) === 1,
        'released BOM reference is read only for the organization-owned Product item'
    );
    $check(
        in_array(
            'bom_material_identity_unverified',
            array_column($materialContext['discrepancies'] ?? [], 'code'),
            true
        ),
        'disposable BOM context preserves unverified material identity'
    );
    $check(
        MaterialMappingReadService::find($materialMappingB, $productId, $organizationA) === null
            && MaterialMappingReadService::forProduct($materialProductB, $organizationA) === [],
        'cross-Product and cross-organization material mapping reads fail closed'
    );
    $check(
        (BomReadService::forProduct($materialProductB, $organizationA)['available'] ?? false) === false,
        'cross-organization BOM reference is unavailable without disclosure'
    );
    $invalidMaterialModeRejected = false;
    try {
        DB::query(
            'UPDATE ipm_mold_revisions SET material_rejection_pct=1.0000 WHERE revision_id=?',
            [$materialRevisionId]
        );
    } catch (Throwable) {
        $invalidMaterialModeRejected = true;
    }
    $check($invalidMaterialModeRejected, 'database constraint rejects rejection outside decomposed mode');
    DB::query('UPDATE part_material_map SET is_active=0 WHERE id=?', [$materialMappingA]);
    $check(
        (MaterialMappingReadService::find($materialMappingA, $productId, $organizationA, '2026-01-01')['eligible'] ?? false) === false,
        'inactive live mapping remains visible as an ineffective historical reference'
    );

    $revision = MoldRevisionReadService::findByRevisionId(
        $mismatchedRevisionId,
        $revisionMoldId,
        $context
    );
    $check($revision === null, 'mismatched revision organization is denied without disclosure');
    $revision = MoldRevisionReadService::findByRevisionId(
        $nullOwnedRevisionId,
        $legacyMoldId,
        $context
    );
    $check($revision === null, 'revision attached to NULL-owned mold is denied');
    $revision = MoldRevisionReadService::findByRevisionId(999999999, $revisionMoldId, $context);
    $check($revision === null, 'missing revision lookup is non-disclosing');

    $pageOne = MoldRevisionReadService::listForMold($revisionMoldId, $context, 2, 0);
    $pageTwo = MoldRevisionReadService::listForMold($revisionMoldId, $context, 2, 2);
    $check(
        count($pageOne['rows']) === 2
            && $pageOne['has_more'] === true
            && $pageOne['next_offset'] === 2,
        'revision listing is bounded and reports page-local continuation'
    );
    $check(
        count($pageTwo['rows']) === 2
            && $pageTwo['has_more'] === false
            && $pageTwo['next_offset'] === null
            && (int)$pageOne['rows'][0]['revision_no'] === 4
            && (int)$pageTwo['rows'][0]['revision_no'] === 2,
        'revision pagination is deterministic by revision number and identity'
    );
    $check(
        ($pageOne['rows'][0]['status'] ?? null) === 'archived'
            && ($pageOne['rows'][1]['status'] ?? null) === 'superseded',
        'all stored revision lifecycle states are returned without inference'
    );
    $wrongPage = MoldRevisionReadService::listForMold($revisionMoldId, $crossContext['context'] ?? null, 50, 0);
    $check($wrongPage['rows'] === [], 'cross-organization revision listing is empty');
    $nullPage = MoldRevisionReadService::listForMold($legacyMoldId, $context, 50, 0);
    $check($nullPage['rows'] === [], 'NULL-owned mold revision listing is empty');
    $check(
        isset($pageOne['rows'][0]['revision_id'], $pageOne['rows'][0]['organization_id'])
            && !array_key_exists('password_hash', $pageOne['rows'][0]),
        'revision lookup returns scoped explicit persisted fields only'
    );

    $revisionDeleteRejected = false;
    try {
        DB::query('DELETE FROM part_molds WHERE id=? LIMIT 1', [$revisionMoldId]);
    } catch (Throwable) {
        $revisionDeleteRejected = true;
    }
    $check($revisionDeleteRejected, 'revision FK prevents canonical mold deletion');

    /*
     * Hold the canonical row lock while a child follows the exact deletion
     * sequence. The child must not complete until this transaction releases.
     */
    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?, ?, ?)',
        ['IPM020 Concurrent Product ' . $suffix, 'IPM020-CON-' . $suffix, $organizationA]
    );
    $concurrentProductId = (int)$db->insert_id;
    $concurrentMoldId = $insertMold($concurrentProductId, 'IPM020-CON-' . $suffix, $organizationA);
    $db->begin_transaction();
    $locked = DB::fetchOne(
        'SELECT id, product_id, organization_id
         FROM part_molds WHERE id=? AND product_id=? LIMIT 1 FOR UPDATE',
        [$concurrentMoldId, $concurrentProductId]
    );
    $check(is_array($locked), 'parent transaction locks the canonical mold before deletion');
    $childEnv = getenv();
    $childEnv['OH_IPM_CONCURRENT_DELETE'] = '1';
    $childEnv['OH_IPM_CONCURRENT_MOLD_ID'] = (string)$concurrentMoldId;
    $childEnv['OH_IPM_CONCURRENT_PRODUCT_ID'] = (string)$concurrentProductId;
    $childEnv['OH_IPM_CONCURRENT_ORGANIZATION_ID'] = (string)$organizationA;
    $pipes = [];
    $child = proc_open([PHP_BINARY, __FILE__], [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes, null, $childEnv);
    if (!is_resource($child)) {
        $db->rollback();
        throw new RuntimeException('concurrent deletion child could not start');
    }
    usleep(300000);
    $runningWhileLocked = proc_get_status($child)['running'] ?? false;
    $db->rollback();
    fclose($pipes[0]);
    $childOutput = trim((string)stream_get_contents($pipes[1]));
    $childError = trim((string)stream_get_contents($pipes[2]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    $childExit = proc_close($child);
    $childResult = json_decode($childOutput, true);
    $check(
        $runningWhileLocked === true
            && $childExit === 0
            && ($childResult['ok'] ?? false) === true,
        'concurrent deletion waits for canonical lock and then succeeds',
        $childError
    );
    $check(
        DB::fetchOne('SELECT id FROM part_molds WHERE id=? LIMIT 1', [$concurrentMoldId]) === null,
        'concurrent deletion leaves no canonical mold row'
    );

    $db->query('DROP TABLE ipm_mold_revisions');
    $failureBoundary = false;
    try {
        MoldRevisionReadService::listForMold($revisionMoldId, $context, 10, 0);
    } catch (MoldRevisionReadException) {
        $failureBoundary = true;
    }
    $check($failureBoundary, 'revision database failure becomes the internal read exception');
} catch (Throwable $e) {
    $fail('IPM-020 consolidated disposable qualification completed', $e->getMessage());
}

echo json_encode(['passed' => $passed, 'failed' => $failed], JSON_THROW_ON_ERROR) . "\n";
exit($failed === 0 ? 0 : 1);
