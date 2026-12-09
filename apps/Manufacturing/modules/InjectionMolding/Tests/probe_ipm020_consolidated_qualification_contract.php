<?php
declare(strict_types=1);

/**
 * Database-free IPM-020 qualification-tool contract probe.
 *
 * This reads source only. It must not load application bootstrap, credentials,
 * a database driver, or any disposable process.
 */
$root = dirname(__DIR__, 5);
$probePath = $root . '/apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm020_consolidated_database_qualification.php';
$probe = (string)file_get_contents($probePath);
$runner = (string)file_get_contents($root . '/scripts/testing/run_business_integrity_regression.sh');
$sourceRunner = (string)file_get_contents($root . '/scripts/testing/IsolatedSourceRootTestRunner.php');
$entryGuard = (string)file_get_contents($root . '/scripts/testing/DisposableDbTestEntryPointGuard.php');
$configGuard = (string)file_get_contents($root . '/scripts/testing/DisposableDbTestConfigurationGuard.php');
$authorizer = (string)file_get_contents($root . '/scripts/testing/DisposableDbExecutionAuthorizer.php');
$migration = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/migrations/016_part_molds_organization_ownership.sql');
$revisionMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/migrations/001_create_ipm_mold_revisions.sql');
$processMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/migrations/003_revision_process_configuration.sql');
$processCalculator = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProcessConfigurationCalculator.php');
$materialMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/migrations/004_revision_material_configuration.sql');
$materialCalculator = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialRequirementsCalculator.php');
$materialRead = (string)file_get_contents($root . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php');
$bomRead = (string)file_get_contents($root . '/apps/Manufacturing/modules/Bom/BomReadService.php');
$readService = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php');
$mutationAdmission = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php');
$processingMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/migrations/007_products_processing_dispatch_mode.sql');
$productsInstall = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/install.php');
$pluginManager = (string)file_get_contents($root . '/app/Core/PluginManager.php');
$lifecycleProbe = (string)file_get_contents($root . '/apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm024_plugin_manager_lifecycle.php');

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

$check(str_contains($probe, 'DisposableDbTestEntryPointGuard::authorize(\'OH_IPM\''), 'consolidated probe uses the existing OH_IPM entry guard');
$check(
    strpos($probe, "define('APP_ROOT'") > strpos($probe, 'DisposableDbTestEntryPointGuard::authorize')
        && strpos($probe, "require_once APP_ROOT . '/vendor/autoload.php'") > strpos($probe, "define('APP_ROOT'"),
    'authorization precedes APP_ROOT definition and Composer/bootstrap'
);
$check(
    str_contains($entryGuard, 'DisposableDbTestConfigurationGuard::authorize')
        && str_contains($entryGuard, 'DisposableDbExecutionAuthorizer::authorize'),
    'entry guard retains configuration and live-process authorization layers'
);
$check(
    str_contains($configGuard, 'installed')
        && str_contains($configGuard, 'resource_root')
        && str_contains($configGuard, '127.0.0.1'),
    'configuration guard rejects installed identities and requires isolated resources'
);
$check(
    str_contains($authorizer, 'socket')
        && str_contains($authorizer, 'datadir')
        && str_contains($authorizer, 'process'),
    'execution authorizer verifies process/socket/datadir identity'
);
$check(
    str_contains($runner, 'OH_TEST_ONLY:-')
        && str_contains($runner, 'ipm-consolidated')
        && str_contains($runner, 'probe_ipm020_consolidated_database_qualification.php'),
    'existing runner exposes one consolidated IPM qualification dispatch'
);
$check(
    str_contains($runner, 'ipm033-process-configuration')
        && str_contains($runner, 'probe_ipm033_process_configuration.php'),
    'existing regression runner executes the database-free IPM-033 probe'
);
$check(
    str_contains($runner, 'ipm034-material-bom')
        && str_contains($runner, 'probe_ipm034_material_bom.php'),
    'existing regression runner executes the database-free IPM-034 probe'
);
$check(
    str_contains($runner, 'ipm-controller-acceptance')
        && str_contains($runner, 'probe_ipm023_controller_acceptance.php'),
    'existing runner exposes one guarded IPM-023 controller acceptance dispatch'
);
$check(
    str_contains($runner, 'ipm029-controller-acceptance')
        && str_contains($runner, 'probe_ipm029_controller_acceptance.php'),
    'existing runner exposes one guarded IPM-029 draft mutation acceptance dispatch'
);
$check(
    str_contains($runner, 'ipm030-controller-acceptance')
        && str_contains($runner, 'probe_ipm030_controller_acceptance.php'),
    'existing runner exposes one guarded IPM-030 lifecycle acceptance dispatch'
);
$check(
    str_contains($runner, 'ipm-plugin-lifecycle')
        && str_contains($runner, 'probe_ipm024_plugin_manager_lifecycle.php'),
    'existing runner exposes one guarded IPM-024 PluginManager lifecycle dispatch'
);
$check(
    str_contains($sourceRunner, 'probe_ipm023_controller_acceptance.php'),
    'isolated source-root manifest includes the IPM-023 controller acceptance entry point'
);
$check(
    str_contains($sourceRunner, 'probe_ipm029_controller_acceptance.php'),
    'isolated source-root manifest includes the IPM-029 controller acceptance entry point'
);
$check(
    str_contains($sourceRunner, 'probe_ipm030_controller_acceptance.php'),
    'isolated source-root manifest includes the IPM-030 controller acceptance entry point'
);
$check(
    str_contains($sourceRunner, 'probe_ipm024_plugin_manager_lifecycle.php'),
    'isolated source-root manifest includes the IPM-024 lifecycle entry point'
);
$check(
    str_contains($probe, '016_part_molds_organization_ownership.sql')
        && str_contains($probe, '001_create_ipm_mold_revisions.sql')
        && str_contains($probe, 'runMigrations')
        && str_contains($probe, 'CREATE TABLE IF NOT EXISTS users'),
    'qualification covers Core auth prerequisite before revision migration ledger application'
);
$check(
    str_contains($probe, '007_products_processing_dispatch_mode.sql')
        && str_contains($probe, 'CREATE INDEX')
        && str_contains($probe, '006_part_execution_planning_fields.sql'),
    'qualification records the pre-016 Migration 007 handling boundary'
);
$check(
    str_contains($processingMigration, 'ADD COLUMN requires_processing')
        && str_contains($processingMigration, 'CREATE INDEX idx_products_requires_processing')
        && str_contains($processingMigration, 'CREATE INDEX idx_products_dispatch_mode'),
    'historical Migration 007 remains byte-stable with both intended columns and indexes'
);
$check(
    str_contains($pluginManager, "CREATE TABLE IF NOT EXISTS migrations")
        && str_contains($pluginManager, 'isIgnorableMigrationError')
        && str_contains($pluginManager, 'duplicate column name'),
    'ordinary PluginManager migration ledger tolerates the historical duplicate-column step'
);
$check(
    str_contains($productsInstall, 'products_add_index_if_missing')
        && str_contains($productsInstall, "'idx_products_requires_processing'")
        && str_contains($productsInstall, "'idx_products_dispatch_mode'"),
    'Products install hook provides idempotent index handling for fresh and existing modules'
);
$check(
    str_contains($lifecycleProbe, '$manager->install(\'Base\')')
        && str_contains($lifecycleProbe, '$manager->install(\'Products\')')
        && str_contains($lifecycleProbe, '$manager->install(\'InjectionMolding\')'),
    'IPM-024 calls the ordinary PluginManager fresh-install path'
);
$check(
    str_contains($lifecycleProbe, '$manager->updateAllInstalled()')
        && str_contains($lifecycleProbe, 'update is idempotent'),
    'IPM-024 covers ordinary existing-installation update and replay'
);
$check(
    str_contains($lifecycleProbe, 'missing dependency')
        && str_contains($lifecycleProbe, 'schema-readiness failure'),
    'IPM-024 covers dependency and incomplete-schema failure handling'
);
$check(
    str_contains($probe, 'legacyDir')
        && str_contains($probe, 'insertLegacyMold')
        && str_contains($probe, 'organization_id') ,
    'qualification stages a pre-016 legacy schema and checks nullable ownership preservation'
);
$check(
    str_contains($probe, 'ProductMoldMutationAdmission::admitCreation')
        && str_contains($probe, 'ProductMoldMutationAdmission::admitDeletion')
        && str_contains($probe, 'organization context'),
    'qualification exercises existing mold organization admission for create and delete'
);
$check(
    str_contains($probe, 'rollback')
        && str_contains($probe, 'affected_rows')
        && str_contains($probe, 'FOR UPDATE')
        && str_contains($probe, 'CONCURRENT_DELETE'),
    'qualification covers rollback, affected-row, row-lock, and concurrent deletion behavior'
);
$check(
    str_contains($probe, 'MoldRevisionReadService::findByRevisionId')
        && str_contains($probe, 'MoldRevisionReadService::listForMold')
        && str_contains($probe, 'mismatched revision organization')
        && str_contains($probe, 'has_more'),
    'qualification covers revision lookup, listing, mismatch denial, and pagination'
);
$check(
    str_contains($probe, 'MoldRevisionReadException')
        && str_contains($probe, 'DROP TABLE ipm_mold_revisions'),
    'qualification covers the read-service database failure boundary in disposable storage'
);
$check(
    str_contains($migration, 'ADD COLUMN organization_id INT NULL')
        && str_contains($migration, 'ON DELETE RESTRICT')
        && str_contains($revisionMigration, 'organization_id INT NOT NULL'),
    'qualification source fixtures match the approved migration ownership contract'
);
$check(
    str_contains($processMigration, 'effective_cavity_count')
        && str_contains($processMigration, 'runner_sprue_weight_g')
        && str_contains($processCalculator, 'theoretical_output_per_hour')
        && str_contains($processCalculator, 'required_cycles'),
    'qualification contract includes the IPM-033 process configuration and calculator foundation'
);
$check(
    str_contains($materialMigration, 'material_mapping_id')
        && str_contains($materialMigration, 'material_regrind_ratio_pct')
        && str_contains($materialCalculator, 'regrind_is_a_split_of_gross_not_an_addition')
        && str_contains($materialCalculator, 'planned_good_part_positions'),
    'qualification contract includes IPM-034 revision material configuration and deterministic calculations'
);
$check(
    !str_contains($materialRead, 'ensureSchema')
        && !str_contains($materialRead, 'material_ledger')
        && str_contains($materialRead, 'p.organization_id=?')
        && !str_contains($bomRead, 'ensureSchema')
        && str_contains($bomRead, "b.status='released'"),
    'IPM-034 owner reads remain non-mutating, organization-scoped, and inventory-free'
);
$check(
    preg_match('/isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $mutationAdmission) === 1
        && !str_contains($probe, 'ProductMoldMutationAdmission::isRuntimeActivationEnabled ='),
    'qualification does not alter production activation settings'
);
$check(
    !str_contains($probe, 'app_db_config')
        && !str_contains($probe, 'storage/db_config.php')
        && !str_contains($probe, 'localhost')
        && !str_contains($probe, '3306'),
    'qualification probe has no installed-credential or default-database fallback'
);
$check(
    str_contains($readService, 'r.organization_id')
        && str_contains($readService, 'm.organization_id')
        && str_contains($readService, 'LIMIT ? OFFSET ?')
        && str_contains($readService, 'm.organization_id=?'),
    'qualification covers the authoritative scoped revision query seam'
);
$check(
    str_contains($probe, 'DROP TABLE ipm_mold_revisions')
        && str_contains($probe, 'DisposableDbTestEntryPointGuard')
        && str_contains($runner, 'cleanup'),
    'destructive fixture operations remain inside the guarded disposable runner lifecycle'
);

echo "IPM-020 consolidated qualification contract probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
