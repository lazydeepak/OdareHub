<?php
declare(strict_types=1);

/**
 * Database-free IPM-018 revision consistency contract probe.
 *
 * This verifies actual schema, ownership, transaction, lifecycle, and
 * inactivity boundaries. It does not bootstrap the application or connect to
 * a database.
 */
$root = dirname(__DIR__, 5);
$products = $root . '/apps/Manufacturing/modules/Products';
$ipm = $root . '/apps/Manufacturing/modules/InjectionMolding';
$moldMigration = (string)file_get_contents($products . '/migrations/016_part_molds_organization_ownership.sql');
$revisionMigration = (string)file_get_contents($ipm . '/migrations/001_create_ipm_mold_revisions.sql');
$revisionRoutes = (string)file_get_contents($ipm . '/routes.php');
$revisionProbe = (string)file_get_contents($ipm . '/Tests/probe_ipm011_module_foundation.php');
$ownership = (string)file_get_contents($products . '/Services/ProductMoldOwnership.php');
$admission = (string)file_get_contents($products . '/Services/ProductMoldMutationAdmission.php');
$controller = (string)file_get_contents($products . '/Controllers/ProductsController.php');
$ipmContract = (string)file_get_contents($root . '/docs/architecture/ipm/ipm-018-mold-revision-organization-consistency.md');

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

$check(
    str_contains($revisionMigration, 'mold_id INT NOT NULL')
        && str_contains($revisionMigration, 'organization_id INT NOT NULL'),
    'revision requires canonical mold and mandatory organization identities'
);
$check(
    str_contains($revisionMigration, 'FOREIGN KEY (mold_id) REFERENCES part_molds(id)')
        && str_contains($revisionMigration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)'),
    'revision foreign keys target Products mold and Platform organization'
);
$check(
    str_contains($revisionMigration, 'UNIQUE KEY uq_ipm_mold_revision (mold_id, revision_no)')
        && str_contains($revisionMigration, 'CHECK (revision_no > 0)'),
    'revision identity and positive numbering are constrained'
);
$check(
    str_contains($revisionMigration, "ENUM('draft','released','superseded','archived')"),
    'all four established lifecycle states remain covered'
);
$check(
    str_contains($revisionMigration, 'chk_ipm_revision_release_evidence')
        && str_contains($revisionMigration, "status NOT IN ('released', 'superseded', 'archived')"),
    'release evidence is required for non-draft terminal/history states'
);
$check(
    substr_count($revisionMigration, 'ON DELETE RESTRICT') >= 4,
    'revision history uses restrictive identity deletion'
);
$check(
    str_contains($moldMigration, 'ADD COLUMN organization_id INT NULL')
        && str_contains($moldMigration, 'ADD KEY idx_part_molds_organization (organization_id)')
        && str_contains($moldMigration, 'FOREIGN KEY (organization_id) REFERENCES org_companies(id)'),
    'Migration 016 remains the nullable indexed canonical mold ownership authority'
);
$check(
    !str_contains($revisionMigration, 'FOREIGN KEY (mold_id, organization_id)')
        && !str_contains($moldMigration, 'FOREIGN KEY (id, organization_id)'),
    'schema does not claim an unapproved mold/revision organization-equality constraint'
);
$check(
    str_contains($ownership, 'ProductOrganizationScope::resolve')
        && str_contains($ownership, 'OrganizationMembershipContext'),
    'mold ownership reuses Products and Platform context mechanisms'
);
$check(
    str_contains($ownership, 'legacy_mold_owner_unresolved')
        && str_contains($ownership, 'mold_owner_mismatch')
        && str_contains($ownership, "'mold' => null"),
    'NULL-owned and cross-organization mold denial is non-disclosing'
);
$check(
    str_contains($admission, 'isRuntimeActivationEnabled(): bool')
        && preg_match('/isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $admission) === 1,
    'mold ownership enforcement remains literally disabled'
);
$check(
    str_contains($controller, 'FOR UPDATE')
        && str_contains($controller, 'WHERE id=? AND product_id=? AND organization_id=? LIMIT 1')
        && str_contains($controller, 'affected_rows'),
    'IPM-017 locks and validates canonical mold ownership at mutation'
);
$check(
    str_contains($controller, '$conn->begin_transaction()')
        && str_contains($controller, '$conn->commit()')
        && str_contains($controller, '$conn->rollback()'),
    'existing mold mutation transaction contract is available for reuse'
);
$check(
    str_contains($revisionRoutes, 'MoldRevisionController::create($_POST)')
        && str_contains($revisionRoutes, 'MoldRevisionController::update($_POST)')
        && str_contains($revisionRoutes, "Auth::requireCsrf((string)(\$_POST['csrf'] ?? ''))"),
    'InjectionMolding exposes only the authorized draft routes'
);
$check(
    str_contains($revisionProbe, 'draft revision mutation service is module-owned')
        && is_file($ipm . '/Services/MoldRevisionMutationService.php')
        && str_contains((string)file_get_contents($ipm . '/Services/MoldRevisionMutationService.php'), 'ProductMoldMutationAdmission::isRuntimeActivationEnabled'),
    'draft mutation service is module-owned and activation-gated'
);
$check(
    !preg_match('/INSERT\s+INTO\s+ipm_mold_revisions|UPDATE\s+ipm_mold_revisions|DELETE\s+FROM\s+ipm_mold_revisions/i', $controller),
    'Products mold handlers do not mutate revision persistence'
);
$check(
    str_contains($ipmContract, 'validated opaque `OrganizationMembershipContext`')
        && str_contains($ipmContract, 'part_molds.organization_id')
        && str_contains($ipmContract, 'ipm_mold_revisions.organization_id'),
    'contract binds membership context, canonical ownership, and revision ownership'
);
$check(
    str_contains($ipmContract, 'FOR UPDATE')
        && str_contains($ipmContract, 'affected-row')
        && str_contains($ipmContract, 'rolls back'),
    'contract requires lock, affected-row, and rollback safety'
);
$check(
    str_contains($ipmContract, 'draft')
        && str_contains($ipmContract, 'released')
        && str_contains($ipmContract, 'superseded')
        && str_contains($ipmContract, 'archived'),
    'contract defines every established lifecycle state'
);
$check(
    str_contains($ipmContract, 'ownership change is changed')
        || str_contains($ipmContract, 'canonical mold ownership is changed'),
    'contract defines fail-closed behavior for ownership changes'
);
$check(
    str_contains($ipmContract, 'owner-approved transfer policy')
        && str_contains($ipmContract, 'Default is deny'),
    'ownership transfer remains an explicit owner decision'
);
$check(
    str_contains($ipmContract, 'No composite foreign key or schema change'),
    'contract does not introduce speculative schema infrastructure'
);

echo "IPM-018 mold revision organization-consistency probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
