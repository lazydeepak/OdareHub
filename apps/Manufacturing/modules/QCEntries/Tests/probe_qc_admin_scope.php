<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-ADMIN-SCOPE-FIX-01.
 *
 * Exercises the pure admin QC mutation scope decision (permission, module
 * access, assignment product scope, organization membership) and asserts
 * the Owner-approved permission registration plus the enforcement order in
 * create/update/delete: existing and requested records are authorized
 * before any QC, ledger or coverage write. No database is contacted;
 * authenticated HTTP qualification remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/vendor/autoload.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php';

use Plugins\QCEntries\Controllers\QCEntriesController;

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

// --- Pure scope decision (actual function) ---
$scope = ['part_ids' => [21]];
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 21, true, 5, 5) === ['allowed' => true, 'reason' => ''],
    'authorized leader with matching organization and product is admitted');
$check(QCEntriesController::adminQcScopeDecision(false, true, $scope, 21, true, 5, 5)['reason'] === 'qc_admin_permission_denied',
    'missing qc_entries.leader.manage is denied');
$check(QCEntriesController::adminQcScopeDecision(true, false, $scope, 21, true, 5, 5)['reason'] === 'qc_admin_module_denied',
    'missing QC module access is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, null, 21, true, 5, 5)['reason'] === 'qc_admin_scope_missing',
    'missing assignment scope is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 0, true, 5, 5)['reason'] === 'qc_admin_product_missing',
    'missing product identity is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 22, true, 5, 5)['reason'] === 'qc_admin_product_denied',
    'restricted product is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, ['part_ids' => []], 22, true, 5, 5)['allowed'] === true,
    'empty part scope keeps its established unrestricted meaning');
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 21, true, 5, 0)['reason'] === 'qc_admin_product_missing',
    'product without organization is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 21, false, 0, 5)['reason'] === 'qc_admin_organization_denied',
    'unresolved organization membership is denied');
$check(QCEntriesController::adminQcScopeDecision(true, true, $scope, 21, true, 6, 5)['reason'] === 'qc_admin_organization_denied',
    'cross-organization membership is denied');

// --- Permission registration (existing ACL mechanism) ---
$acl = (string)file_get_contents($root . '/app/Core/AclPolicy.php');
$check(substr_count($acl, "'qc_entries.leader.manage'") === 2,
    'the approved permission is registered once for the QC leader role and once as description');
$check(str_contains($acl, "'qc_entries.leader.view'"),
    'the existing view permission remains registered and unchanged');
$check(str_contains($acl, "'qc_entries.leader.manage' => 'Create, edit, and delete QC entries within assigned organization and product scope.'"),
    'the manage permission carries an explicit mutation description');

// --- Controller enforcement ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$helperStart = (int)strpos($controller, 'private static function requireAdminQcScope');
$helperEnd = (int)strpos($controller, 'public static function create(array $input)', $helperStart);
$helper = substr($controller, $helperStart, $helperEnd - $helperStart);
$check(str_contains($helper, "AclPolicy::can('qc_entries.leader.manage'")
    && !str_contains($helper, 'qc_entries.leader.view'),
    'mutation authority uses manage, never the view permission');
$check(str_contains($helper, 'qcModuleAccessible(')
    && str_contains($helper, 'assignmentScopeForUser(')
    && str_contains($helper, 'ProductOrganizationScope::resolve(')
    && str_contains($helper, 'OrganizationMembershipContext'),
    'authorization combines module access, assignment scope and organization membership');
$check(str_contains($helper, 'QC plan does not match the selected product')
    && str_contains($helper, 'Production entry does not match the selected product'),
    'inconsistent plan or production linkage is rejected');

$createStart = (int)strpos($controller, 'public static function create(array $input)');
$createEnd = (int)strpos($controller, 'public static function createDraft', $createStart);
$create = substr($controller, $createStart, $createEnd - $createStart);
$createScope = strpos($create, 'self::requireAdminQcScope(');
$createInsert = strpos($create, 'QCEntryService::create(');
$createChain = strpos($create, 'recordExactInspection(');
$createPreflight = strpos($create, 'self::resolveTraceabilityLink($data, null)');
$check($createScope !== false && $createInsert !== false && $createScope < $createInsert,
    'create authorizes before the QC insert');
$check($createScope !== false && $createChain !== false && $createScope < $createChain,
    'exact-linked create authorizes before recording');
$check($createPreflight !== false && $createPreflight < $createScope,
    'exact-linked create derives scope from the authoritative chain');

$updateStart = (int)strpos($controller, 'public static function update(array $input)');
$updateEnd = (int)strpos($controller, 'public static function delete(int $id)', $updateStart);
$update = substr($controller, $updateStart, $updateEnd - $updateStart);
$updateLock = strpos($update, 'FOR UPDATE');
$updateExistingScope = strpos($update, 'self::requireAdminQcScope($existingProductId)');
$updateRequestedScope = strpos($update, 'self::requireAdminQcScope(', (int)$updateExistingScope + 1);
$updateWrite = strpos($update, 'QCEntryService::update(');
$check($updateLock !== false && $updateExistingScope !== false && $updateLock < $updateExistingScope,
    'update authorizes the locked existing record');
$check($updateRequestedScope !== false && $updateWrite !== false && $updateRequestedScope < $updateWrite,
    'update authorizes the requested linkage before writing');
$check(substr_count($update, '$db->rollback();') >= 4,
    'update rolls back on every scope denial and failure path');

$deleteStart = (int)strpos($controller, 'public static function delete(int $id)');
$deleteEnd = (int)strpos($controller, 'public static function approvalAction', $deleteStart);
$delete = substr($controller, $deleteStart, $deleteEnd - $deleteStart);
$deleteScope = strpos($delete, 'self::requireAdminQcScope($productId)');
$deleteWrite = strpos($delete, 'QCEntryService::delete(');
$check($deleteScope !== false && $deleteWrite !== false && $deleteScope < $deleteWrite,
    'delete authorizes the locked record before deleting');
$check(str_contains($delete, '$db->rollback();'),
    'delete rolls back on scope denial');

echo sprintf("Admin QC scope: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
