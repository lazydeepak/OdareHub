<?php
declare(strict_types=1);

/**
 * Governed disposable-database-only IPM-025 scoped mold-read acceptance.
 *
 * The probe invokes the Products-owned scoped projection directly. It does
 * not modify the live Part 360 route or enable mold ownership enforcement.
 */
$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 5)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-025 authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use App\Services\AppSchemaSyncService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Products\Services\PartMoldScopedReadService;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/PartMoldScopedReadService.php';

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
        'SELECT COUNT(*) AS c FROM information_schema.tables
         WHERE table_schema=DATABASE() AND table_name=?',
        [$table]
    );
    return is_array($row) && (int)($row['c'] ?? 0) === 1;
};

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
    $migration->runMigrations(
        'platform.organization',
        'ipm025',
        APP_ROOT . '/apps/Platform/modules/Organization/migrations'
    );
    /*
     * Products Migration 007 intentionally contains a historical standalone
     * index step. IPM-024 qualifies that compatibility through PluginManager;
     * this read-only projection setup applies only the additive schema needed
     * for the scoped mold query and does not replay 007 independently.
     */
    foreach ([
        '001_products.sql',
        '008_part_molds_and_material_yield.sql',
        '015_product_organization_ownership.sql',
        '016_part_molds_organization_ownership.sql',
    ] as $migrationName) {
        AppSchemaSyncService::runAdditiveSql((string)file_get_contents(
            APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/' . $migrationName
        ));
    }

    $check($tableExists('products') && $tableExists('part_molds'), 'Product and mold schema is available');

    $suffix = bin2hex(random_bytes(5));
    DB::query(
        'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)',
        ['IPM025-A-' . $suffix, 'IPM025 Organization A']
    );
    $orgA = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)',
        ['IPM025-B-' . $suffix, 'IPM025 Organization B']
    );
    $orgB = (int)DB::conn()->insert_id;

    DB::query(
        'INSERT INTO products (organization_id, parts_name, parts_number) VALUES (?, ?, ?)',
        [$orgA, 'IPM025 Product A ' . $suffix, 'IPM025-A-' . $suffix]
    );
    $productA = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO products (organization_id, parts_name, parts_number) VALUES (?, ?, ?)',
        [$orgB, 'IPM025 Product B ' . $suffix, 'IPM025-B-' . $suffix]
    );
    $productB = (int)DB::conn()->insert_id;

    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, ?, 1, ?)',
        [$orgA, $productA, 'IPM025-A-' . $suffix, 'Mold A', 'active']
    );
    $moldA = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, ?, 1, ?)',
        [$orgB, $productB, 'IPM025-B-' . $suffix, 'Mold B', 'active']
    );
    $moldB = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status)
         VALUES (NULL, ?, ?, ?, 1, ?)',
        [$productA, 'IPM025-NULL-' . $suffix, 'Legacy Unresolved Mold', 'active']
    );
    $nullMold = (int)DB::conn()->insert_id;

    $contextA = new OrganizationMembershipContext(25001, $orgA, 'ipm025-a');
    $contextB = new OrganizationMembershipContext(25002, $orgB, 'ipm025-b');
    $malformed = null;

    $rowsA = PartMoldScopedReadService::listForProduct($productA, $contextA);
    $check(count($rowsA) === 1 && (int)($rowsA[0]['id'] ?? 0) === $moldA, 'same-organization list returns the owned mold');
    $check((int)($rowsA[0]['product_id'] ?? 0) === $productA && (int)($rowsA[0]['organization_id'] ?? 0) === $orgA, 'projection preserves canonical mold and Product identity');
    $check((string)($rowsA[0]['product_parts_number'] ?? '') === 'IPM025-A-' . $suffix, 'projection includes the validated Product relationship');
    $check(PartMoldScopedReadService::findForProduct($productA, $moldA, $contextA) !== null, 'same-organization canonical mold lookup succeeds');
    $check(PartMoldScopedReadService::findForProduct($productA, $moldB, $contextA) === null, 'cross-organization mold identity lookup returns no row');
    $check(PartMoldScopedReadService::listForProduct($productA, $contextB) === [], 'cross-organization Product context returns no rows');
    $check(PartMoldScopedReadService::listForProduct($productB, $contextA) === [], 'cross-organization Product selection returns no rows');
    $check(PartMoldScopedReadService::findForProduct($productA, $nullMold, $contextA) === null, 'NULL-owned mold is excluded from canonical scoped lookup');
    $check(count(PartMoldScopedReadService::listForProduct($productA, $contextA)) === 1, 'NULL-owned mold is excluded from scoped list and counts');
    $check(PartMoldScopedReadService::listForProduct($productA, $malformed) === [], 'missing organization context fails closed');
    $check(PartMoldScopedReadService::findForProduct($productA, $moldA, $malformed) === null, 'malformed organization context fails closed');
    $check(PartMoldScopedReadService::listForProduct($productA, new OrganizationMembershipContext(25001, 999999999, 'stale')) === [], 'stale or unauthorized organization identity returns no rows');
    $check(
        PartMoldScopedReadService::findForProduct($productB, $moldA, $contextB) === null,
        'mismatched Product/mold relationship cannot disclose a mold'
    );

    echo "IPM-025 scoped Part 360 mold database acceptance: {$passed}/" . ($passed + $failed) . " assertions passed\n";
    exit($failed === 0 ? 0 : 1);
} catch (Throwable $e) {
    $fail('IPM-025 disposable scoped mold projection', $e->getMessage());
    echo "IPM-025 scoped Part 360 mold database acceptance: {$passed}/" . ($passed + $failed) . " assertions passed\n";
    exit(1);
}
