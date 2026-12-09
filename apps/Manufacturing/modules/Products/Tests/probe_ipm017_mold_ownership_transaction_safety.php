<?php
declare(strict_types=1);

/**
 * Database-free IPM-017 source-contract probe.
 *
 * The guarded mutation paths are not executed here. This probe verifies the
 * transaction, lock, affected-row, migration-compatibility, and revision
 * ownership contracts without connecting to a database.
 */
$root = dirname(__DIR__, 5);
$products = $root . '/apps/Manufacturing/modules/Products';
$controller = (string)file_get_contents($products . '/Controllers/ProductsController.php');
$migration = (string)file_get_contents($products . '/migrations/016_part_molds_organization_ownership.sql');
$runtimeSchema = (string)file_get_contents($products . '/Services/PartEngineeringSchemaService.php');
$revisionMigration = (string)file_get_contents(
    $root . '/apps/Manufacturing/modules/InjectionMolding/migrations/001_create_ipm_mold_revisions.sql'
);
$revisionRoutes = (string)file_get_contents(
    $root . '/apps/Manufacturing/modules/InjectionMolding/routes.php'
);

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

$createStart = strpos($controller, 'public static function createMold');
$deleteStart = strpos($controller, 'public static function deleteMold');
$createBody = $createStart === false || $deleteStart === false
    ? ''
    : substr($controller, $createStart, $deleteStart - $createStart);
$deleteBody = $deleteStart === false ? '' : substr($controller, $deleteStart);

$check(
    str_contains($createBody, '$conn->begin_transaction()')
        && str_contains($createBody, '$conn->commit()')
        && str_contains($createBody, '$conn->rollback()'),
    'active mold creation owns one transaction with rollback handling'
);
$check(
    str_contains($createBody, 'self::lastStatementAffectedRows() !== 1'),
    'active mold creation requires exactly one affected insert row'
);
$check(
    str_contains($createBody, "ProductMoldMutationAdmission::admitCreation(\$input)")
        && str_contains($createBody, '(int)$moldAdmission[\'organization_id\']'),
    'creation ownership is server-derived from admission context'
);
$check(
    str_contains($createBody, '!ProductMoldMutationAdmission::isRuntimeActivationEnabled()')
        && str_contains($createBody, 'organization_id, product_id'),
    'disabled creation has no unscoped legacy insert fallback'
);

$check(
    str_contains($deleteBody, '$conn->begin_transaction()')
        && str_contains($deleteBody, '$conn->commit()')
        && str_contains($deleteBody, '$conn->rollback()'),
    'active mold deletion owns one transaction with rollback handling'
);
$check(
    str_contains($deleteBody, 'FOR UPDATE'),
    'deletion locks the canonical mold row before admission'
);
$check(
    str_contains($deleteBody, 'WHERE id=? AND product_id=? AND organization_id=? LIMIT 1'),
    'deletion retains exact owner and Product predicates at mutation'
);
$check(
    str_contains($deleteBody, 'self::lastStatementAffectedRows() !== 1'),
    'deletion requires exactly one affected row'
);
$check(
    str_contains($deleteBody, 'PartEngineeringSchemaService::ensureSchema();')
        && str_contains($deleteBody, 'if (!$runtimeActivation)')
        && !str_contains($deleteBody, 'DELETE FROM part_molds WHERE id=? LIMIT 1'),
    'disabled deletion has no unscoped fallback and active schema preparation remains bounded'
);
$check(
    !preg_match('/SELECT id, product_id, organization_id FROM part_molds WHERE id=\? LIMIT 1(?! FOR UPDATE)/', $deleteBody),
    'no unlocked pre-admission mold read remains'
);

$check(
    str_contains($migration, 'ADD COLUMN organization_id INT NULL AFTER product_id')
        && str_contains($migration, 'KEY idx_part_molds_organization (organization_id)')
        && str_contains($migration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)'),
    'Migration 016 remains the nullable indexed FK ownership authority'
);
$check(
    str_contains($runtimeSchema, 'CREATE TABLE IF NOT EXISTS part_molds')
        && !preg_match('/CREATE TABLE IF NOT EXISTS part_molds.*organization_id/is', $runtimeSchema)
        && !str_contains($runtimeSchema, "addColumnIfMissing('part_molds', 'organization_id'"),
    'runtime schema preparation does not duplicate migration-owned ownership DDL'
);
$check(
    str_contains($runtimeSchema, "addColumnIfMissing('part_molds', 'tool_weight_kg'")
        && str_contains($migration, 'ALTER TABLE part_molds'),
    'runtime legacy columns and Migration 016 remain source-compatible boundaries'
);

$check(
    str_contains($revisionMigration, 'mold_id INT NOT NULL')
        && str_contains($revisionMigration, 'organization_id INT NOT NULL')
        && str_contains($revisionMigration, 'FOREIGN KEY (mold_id) REFERENCES part_molds(id)')
        && str_contains($revisionMigration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)'),
    'revision foundation requires both canonical mold and organization identities'
);
$check(
    str_contains($revisionMigration, 'ON DELETE RESTRICT')
        && str_contains($revisionMigration, 'UNIQUE KEY uq_ipm_mold_revision (mold_id, revision_no)'),
    'revision foundation preserves canonical mold history and identity uniqueness'
);
$check(
    str_contains($revisionRoutes, 'no runtime routes or mutation handlers are active')
        && !is_file($root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionService.php'),
    'revision workflows remain inactive with no mutation service'
);
$check(
    !preg_match('/INSERT\s+INTO\s+ipm_mold_revisions|UPDATE\s+ipm_mold_revisions|DELETE\s+FROM\s+ipm_mold_revisions/i', $controller),
    'Products mold mutations do not write revision records'
);

echo "IPM-017 mold ownership transaction-safety probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
