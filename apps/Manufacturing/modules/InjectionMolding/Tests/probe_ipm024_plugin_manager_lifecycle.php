<?php
declare(strict_types=1);

/**
 * IPM-024: ordinary PluginManager install/update lifecycle acceptance.
 *
 * This entry point is executable only through the existing OH_IPM disposable
 * authorization and isolated source-root runner. It deliberately calls the
 * real PluginManager; it does not reproduce its migration or install logic.
 */
$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 5)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-024 authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\Container;
use App\Core\DB;
use App\Core\EventBus;
use App\Core\PluginManager;
use App\Core\Router;
use App\Core\View;
use App\Services\AppMigrationService;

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
$columnExists = static function (string $table, string $column): bool {
    $row = DB::fetchOne(
        'SELECT COUNT(*) AS c FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
        [$table, $column]
    );
    return is_array($row) && (int)($row['c'] ?? 0) === 1;
};
$indexExists = static function (string $table, string $index): bool {
    $row = DB::fetchOne(
        'SELECT COUNT(*) AS c FROM information_schema.statistics
         WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',
        [$table, $index]
    );
    return is_array($row) && (int)($row['c'] ?? 0) > 0;
};
$foreignKey = static function (string $table, string $constraint): ?array {
    return DB::fetchOne(
        'SELECT kcu.referenced_table_name AS referenced_table_name,
                rc.delete_rule AS delete_rule, rc.update_rule AS update_rule
         FROM information_schema.referential_constraints rc
         INNER JOIN information_schema.key_column_usage kcu
           ON kcu.constraint_schema=rc.constraint_schema
          AND kcu.table_name=rc.table_name
          AND kcu.constraint_name=rc.constraint_name
         WHERE rc.constraint_schema=DATABASE() AND rc.table_name=? AND rc.constraint_name=?
         LIMIT 1',
        [$table, $constraint]
    );
};
$ledgerCount = static function (string $plugin, ?string $filename = null): int {
    $table = DB::fetchOne(
        "SELECT COUNT(*) AS c FROM information_schema.tables
         WHERE table_schema=DATABASE() AND table_name='migrations'"
    );
    if (!is_array($table) || (int)($table['c'] ?? 0) !== 1) {
        return 0;
    }
    if ($filename === null) {
        $row = DB::fetchOne('SELECT COUNT(*) AS c FROM migrations WHERE plugin=?', [$plugin]);
    } else {
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS c FROM migrations WHERE plugin=? AND filename=?',
            [$plugin, $filename]
        );
    }
    return is_array($row) ? (int)($row['c'] ?? 0) : 0;
};
$managerFactory = static function (): PluginManager {
    $container = new Container();
    $router = new Router();
    $view = new View(APP_ROOT . '/public/views');
    $bus = new EventBus();
    return new PluginManager(APP_ROOT . '/plugins', $container, $router, $view, $bus);
};
$expectFailure = static function (callable $operation): string {
    try {
        $operation();
    } catch (Throwable $e) {
        return $e->getMessage();
    }
    return '';
};

try {
    $migration = new AppMigrationService();
    $migration->ensureCoreTables();

    /*
     * Application::boot() owns these first-boot prerequisites. They are
     * created here only so the ordinary PluginManager lifecycle can run in a
     * fresh disposable database without booting unrelated plugins.
     */
    DB::query("CREATE TABLE IF NOT EXISTS installed_plugins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        version VARCHAR(20) NOT NULL,
        type ENUM('engine','business') DEFAULT 'business',
        status ENUM('active','inactive') DEFAULT 'active',
        requires_json JSON NULL,
        installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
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
    $organizationApplied = $migration->runMigrations(
        'platform.organization',
        'ipm024',
        $organizationDir
    );
    $check(
        $organizationApplied !== [] || $tableExists('org_companies'),
        'Organization dependency schema is prepared through the existing app migration ledger'
    );
    $check(
        $tableExists('org_companies') && $tableExists('org_user_memberships'),
        'Organization company and membership tables are ready before module install'
    );
    $sharedDir = APP_ROOT . '/apps/Shared/migrations';
    $sharedApplied = $migration->runMigrations('shared', 'ipm024', $sharedDir);
    $check(
        $sharedApplied !== [] || $tableExists('shared_items'),
        'Shared Item dependency schema is prepared before Products install'
    );

    $manager = $managerFactory();
    $manifests = $manager->manifests();
    $check(isset($manifests['Base'], $manifests['Products'], $manifests['InjectionMolding']), 'PluginManager discovers Base, Products, and InjectionMolding');
    $check(
        in_array('Base>=3.0.0', (array)($manifests['InjectionMolding']['requires'] ?? []), true)
            && in_array('Products>=1.0.0', (array)($manifests['InjectionMolding']['requires'] ?? []), true),
        'InjectionMolding declares Base and Products dependencies'
    );
    $check(
        in_array('Base>=3.0.0', (array)($manifests['Products']['requires'] ?? []), true),
        'Products declares Base dependency'
    );

    /*
     * Negative dependency proof: the real manager refuses IPM before any
     * migration when Products is not installed.
     */
    $missingDependencyMessage = $expectFailure(static function () use ($manager): void {
        $manager->install('InjectionMolding');
    });
    $check(
        str_contains($missingDependencyMessage, 'missing installed module Base')
            || str_contains($missingDependencyMessage, 'missing installed module Products'),
        'missing dependency blocks InjectionMolding install before schema success'
    );
    $check($ledgerCount('InjectionMolding') === 0, 'missing dependency creates no InjectionMolding migration ledger rows');
    $check(!$tableExists('ipm_mold_revisions'), 'missing dependency creates no revision table');

    /*
     * Fresh install through the actual PluginManager.
     */
    $manager->install('Base');
    $check($manager->isInstalled('Base'), 'fresh Base installation is recorded by PluginManager');
    $check($manager->status('Base') === 'inactive', 'fresh Base installation remains inactive until explicit activation');
    $check($ledgerCount('Base') > 0, 'Base migration ledger rows are recorded');

    $manager->install('Products');
    $check($manager->isInstalled('Products'), 'fresh Products installation is recorded by PluginManager');
    $check($manager->status('Products') === 'inactive', 'fresh Products installation remains inactive until explicit activation');
    $check($tableExists('products') && $tableExists('part_molds'), 'Products install creates canonical product and mold tables');
    $check($ledgerCount('Products', '007_products_processing_dispatch_mode.sql') === 1, 'historical Migration 007 is recorded by the PluginManager ledger');
    $check($ledgerCount('Products', '016_part_molds_organization_ownership.sql') === 1, 'Migration 016 is recorded by the PluginManager ledger');

    $manager->install('InjectionMolding');
    $check($manager->isInstalled('InjectionMolding'), 'fresh InjectionMolding installation is recorded by PluginManager');
    $check($manager->status('InjectionMolding') === 'inactive', 'fresh InjectionMolding installation remains inactive until explicit activation');
    $check($tableExists('ipm_mold_revisions'), 'InjectionMolding install creates the revision table');
    $check($ledgerCount('InjectionMolding', '001_create_ipm_mold_revisions.sql') === 1, 'InjectionMolding migration is recorded by the PluginManager ledger');

    $productsManifest = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/007_products_processing_dispatch_mode.sql');
    $check(
        hash_equals(
            '47c269baaa2378e2d4460aedc8b19a61c7349ad18fdf5e85c3094d50e6b547d6',
            hash('sha256', $productsManifest)
        ),
        'historical Migration 007 bytes remain unchanged during lifecycle acceptance'
    );
    $check($columnExists('products', 'requires_processing') && $columnExists('products', 'dispatch_mode'), 'Migration 007 columns are present');
    $check($indexExists('products', 'idx_products_requires_processing') && $indexExists('products', 'idx_products_dispatch_mode'), 'Migration 007 indexes are present');
    $check($columnExists('part_molds', 'organization_id'), 'Migration 016 organization ownership column is present');
    $check($indexExists('part_molds', 'idx_part_molds_organization'), 'Migration 016 organization index is present');

    $moldOrganizationKey = $foreignKey('part_molds', 'fk_part_molds_organization');
    $revisionMoldKey = $foreignKey('ipm_mold_revisions', 'fk_ipm_revision_mold');
    $revisionOrganizationKey = $foreignKey('ipm_mold_revisions', 'fk_ipm_revision_organization');
    $check(
        is_array($moldOrganizationKey)
            && $moldOrganizationKey['referenced_table_name'] === 'org_companies'
            && $moldOrganizationKey['delete_rule'] === 'RESTRICT',
        'Migration 016 organization foreign key is present and restrictive'
    );
    $check(
        is_array($revisionMoldKey)
            && $revisionMoldKey['referenced_table_name'] === 'part_molds'
            && $revisionMoldKey['delete_rule'] === 'RESTRICT',
        'revision mold foreign key is present and restrictive'
    );
    $check(
        is_array($revisionOrganizationKey)
            && $revisionOrganizationKey['referenced_table_name'] === 'org_companies'
            && $revisionOrganizationKey['delete_rule'] === 'RESTRICT',
        'revision organization foreign key is present and restrictive'
    );
    $check(
        $indexExists('ipm_mold_revisions', 'uq_ipm_mold_revision')
            && $indexExists('ipm_mold_revisions', 'idx_ipm_mold_revision_org_status')
            && $indexExists('ipm_mold_revisions', 'idx_ipm_mold_revision_mold_status'),
        'revision uniqueness and lookup indexes are present'
    );

    $productSuffix = bin2hex(random_bytes(5));
    DB::query(
        'INSERT INTO products (parts_name, parts_number) VALUES (?, ?)',
        ['IPM024 lifecycle product ' . $productSuffix, 'IPM024-' . $productSuffix]
    );
    $productId = (int)DB::conn()->insert_id;
    DB::query(
        'INSERT INTO part_molds (product_id, mold_code, mold_name, cavity_count, status)
         VALUES (?, ?, ?, 1, ?)',
        [$productId, 'IPM024-' . $productSuffix, 'IPM024 legacy mold', 'active']
    );
    $moldId = (int)DB::conn()->insert_id;
    $beforeLegacyMold = DB::fetchOne('SELECT organization_id FROM part_molds WHERE id=?', [$moldId]);

    /*
     * Existing-installation upgrade: preserve a representative legacy NULL
     * owner, lower stored versions, then invoke the real update lifecycle.
     */
    DB::query("UPDATE installed_plugins SET version='0.0.1' WHERE name IN ('Products','InjectionMolding')");
    $beforeLedgerRows = [
        'Products' => $ledgerCount('Products'),
        'InjectionMolding' => $ledgerCount('InjectionMolding'),
    ];
    $updated = $manager->updateAllInstalled();
    $check(
        in_array('Base', $updated, true) && in_array('Products', $updated, true) && in_array('InjectionMolding', $updated, true),
        'PluginManager updateAllInstalled executes dependency-ordered existing-install upgrade'
    );
    $check(
        (string)(DB::fetchOne("SELECT version FROM installed_plugins WHERE name='Products'")['version'] ?? '') === '1.0.0'
            && (string)(DB::fetchOne("SELECT version FROM installed_plugins WHERE name='InjectionMolding'")['version'] ?? '') === '0.1.0',
        'existing-installation upgrade records manifest versions'
    );
    $check(
        $ledgerCount('Products') === $beforeLedgerRows['Products']
            && $ledgerCount('InjectionMolding') === $beforeLedgerRows['InjectionMolding'],
        'existing-installation upgrade does not duplicate migration ledger rows'
    );
    $afterLegacyMold = DB::fetchOne('SELECT organization_id FROM part_molds WHERE id=?', [$moldId]);
    $check(
        is_array($beforeLegacyMold) && is_array($afterLegacyMold)
            && $beforeLegacyMold['organization_id'] === null
            && $afterLegacyMold['organization_id'] === null,
        'existing NULL-owned mold remains NULL after upgrade without backfill'
    );
    $check(
        $manager->updateAllInstalled() === ['Base', 'Products', 'InjectionMolding'],
        'repeated PluginManager update is idempotent and dependency ordered'
    );

    /*
     * Actual schema-readiness failure: an applied migration ledger row is
     * present but its required table is absent. PluginManager must not record
     * successful installation or claim readiness.
     */
    DB::query("DELETE FROM installed_plugins WHERE name='InjectionMolding'");
    DB::query("DROP TABLE ipm_mold_revisions");
    $check(
        $expectFailure(static function () use ($manager): void {
            $manager->install('InjectionMolding');
        }) !== '',
        'incomplete InjectionMolding schema fails install readiness'
    );
    $check(!$manager->isInstalled('InjectionMolding'), 'schema-readiness failure does not record successful install');
    $check(!$tableExists('ipm_mold_revisions'), 'schema-readiness failure leaves required table absent');

    echo "IPM-024 PluginManager lifecycle acceptance: {$passed}/" . ($passed + $failed) . " assertions passed\n";
    exit($failed === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, "IPM-024 FATAL: {$e->getMessage()}\n");
    exit(1);
}
