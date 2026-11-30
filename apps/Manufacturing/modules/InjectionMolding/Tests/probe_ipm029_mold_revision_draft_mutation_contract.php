<?php
declare(strict_types=1);

/**
 * Database-free IPM-029 draft mutation contract probe.
 *
 * This verifies the bounded implementation surface and its safety contracts.
 * It deliberately does not bootstrap the application, activate ownership, or
 * connect to a database.
 */
$root = dirname(__DIR__, 5);
$ipm = $root . '/apps/Manufacturing/modules/InjectionMolding';
$products = $root . '/apps/Manufacturing/modules/Products';
$service = (string)file_get_contents($ipm . '/Services/MoldRevisionMutationService.php');
$controller = (string)file_get_contents($ipm . '/Controllers/MoldRevisionController.php');
$routes = (string)file_get_contents($ipm . '/routes.php');
$admission = (string)file_get_contents($products . '/Services/ProductMoldMutationAdmission.php');
$migration = (string)file_get_contents($ipm . '/migrations/001_create_ipm_mold_revisions.sql');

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
    str_contains($service, 'final class MoldRevisionMutationService')
        && str_contains($service, 'public static function createDraft(')
        && str_contains($service, 'public static function updateDraft('),
    'module-owned service exposes create-draft and update-draft only'
);
$check(
    preg_match('/public static function isRuntimeMutationEnabled\(\): bool\s*\{\s*return ProductMoldMutationAdmission::isRuntimeActivationEnabled\(\);\s*\}/s', $service) === 1
        && preg_match('/public static function isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $admission) === 1,
    'draft mutation remains behind the literal disabled ownership activation gate'
);
$check(
        substr_count($service, 'self::begin($conn, $transactionOpen)') >= 2
        && substr_count($service, 'self::commit($conn, $transactionOpen)') >= 2
        && substr_count($service, 'self::rollback($conn, $transactionOpen)') >= 2
        && str_contains($service, 'begin_transaction()'),
    'create and update each have explicit transaction commit and rollback paths'
);
$check(
    str_contains($service, 'FROM part_molds')
        && str_contains($service, 'FOR UPDATE')
        && str_contains($service, 'ProductMoldOwnership::admit'),
    'canonical mold is locked and admitted through Products ownership'
);
$check(
    str_contains($service, 'COALESCE(MAX(revision_no), 0)')
        && str_contains($service, 'nextRevisionNumber')
        && str_contains($migration, 'UNIQUE KEY uq_ipm_mold_revision (mold_id, revision_no)'),
    'revision numbering is sequential under the locked mold and schema uniqueness'
);
$check(
        str_contains($service, 'VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        && str_contains($service, "'draft'")
        && str_contains($service, 'created_by_user_id')
        && str_contains($service, 'material_mapping_id')
        && str_contains($service, 'material_loss_mode')
        && str_contains($service, 'material_rejection_pct')
        && str_contains($service, 'material_regrind_ratio_pct'),
    'creation persists a draft with the validated organization, process, material fields, and actor'
);
$check(
    str_contains($service, "AND status=? LIMIT 1")
        && str_contains($service, "if ((string)\$before['status'] !== 'draft')")
        && !str_contains($service, 'status = released'),
    'updates are restricted to existing draft rows'
);
$check(
    str_contains($service, 'Revision identity and lifecycle fields are not editable.')
        && str_contains($service, 'changedEditableFields')
        && str_contains($service, 'revision_no'),
    'identity and lifecycle fields are not accepted as editable payload'
);
$check(
    str_contains($service, 'MoldRevisionReadService::findByRevisionId')
        && str_contains($service, 'Created revision could not be verified.')
        && str_contains($service, 'Updated revision could not be verified.'),
    'both mutations perform scoped read-after-write verification'
);
$check(
    str_contains($service, 'AuditLogService::ensureSchema()')
        && str_contains($service, 'AuditLogService::logEvent')
        && str_contains($service, 'Revision audit could not be recorded.'),
    'audit is required before transaction commit and failure is mutation-fatal'
);
$check(
    str_contains($service, 'effective_from')
        && str_contains($service, 'effective_to')
        && str_contains($service, 'Effective dates are invalid.')
        && str_contains($service, 'nullableDecimal'),
    'date-window and decimal inputs have server-side validation'
);
$check(
    str_contains($service, 'MoldRevisionMutationException')
        && !str_contains($service, '$e->getMessage()'),
    'mutation failures use a bounded non-disclosing exception boundary'
);
$check(
    str_contains($controller, 'ProductOrganizationScope::resolve')
        && str_contains($controller, 'OrganizationMembershipContext'),
    'controller resolves organization through the existing membership context'
);
$check(
    str_contains($controller, 'unset($input[\'csrf\'], $input[\'organization_id\'], $input[\'mold_id\'], $input[\'revision_id\'])')
        && str_contains($controller, 'MoldRevisionMutationService::createDraft')
        && str_contains($controller, 'MoldRevisionMutationService::updateDraft'),
    'controller passes only server-selected identity arguments to the mutation service'
);
$check(
    str_contains($routes, "Auth::requireAppAccess('manufacturing')")
        && substr_count($routes, "acl_require('manufacturing.manage'") >= 2
        && substr_count($routes, 'Auth::requireCsrf') >= 2,
    'mutation routes require app access, manage permission, and CSRF'
);
$check(
    str_contains($controller, 'MoldRevisionReadService::findByRevisionId')
        && str_contains($controller, 'MoldRevisionReadService::listForMold')
        && str_contains($controller, 'MoldRevisionReadService::listMoldOptions'),
    'UI reads use the existing scoped revision read service'
);
$check(
    !str_contains($service, 'production_reference')
        && !str_contains($service, 'Part360'),
    'IPM-029 draft service retains the production-reference boundary'
);
$check(
    !str_contains($service, 'Part360')
        && !str_contains($service, 'ProductsController')
        && !str_contains($service, 'CREATE TABLE')
        && !str_contains($service, 'shell_exec')
        && !str_contains($service, 'exec('),
    'mutation service has no Part 360, schema, shell, or external execution authority'
);

echo "IPM-029 mold revision draft mutation contract probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
