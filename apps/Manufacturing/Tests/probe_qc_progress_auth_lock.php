<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-PROGRESS-AUTH-LOCK-01.
 *
 * Exercises the pure per-plan authorization decision (denied user,
 * restricted product, cross-organization membership, missing context and
 * valid access) plus the fail-closed pre-database rejection of a missing
 * user context. Source assertions pin the transaction ordering: locked
 * plan lookup, then authorization, then the contextual write and plan
 * status update, with rollback on failure. No database is contacted;
 * two-connection concurrency qualification remains deferred.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/ProcessingOperationService.php';

use Apps\Manufacturing\Services\ProcessingOperationService;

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

// --- Pure per-plan decision (actual function) ---
$scope = ['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true];
$check(ProcessingOperationService::qcProgressScopeDecision($scope, 21, true, 5, 5) === ['allowed' => true, 'reason' => ''],
    'in-scope product with membership is admitted');
$check(ProcessingOperationService::qcProgressScopeDecision(null, 21, true, 5, 5)['allowed'] === false,
    'missing operator scope is denied');
$check(ProcessingOperationService::qcProgressScopeDecision(['part_ids' => [], 'denied' => true, 'can_mutate' => true, 'qc_allowed' => true], 21, true, 5, 5)['allowed'] === false,
    'denied assignment scope is denied');
$check(ProcessingOperationService::qcProgressScopeDecision(['part_ids' => [21], 'denied' => false, 'can_mutate' => false, 'qc_allowed' => true], 21, true, 5, 5)['allowed'] === false,
    'read-only assignment (no can_mutate) is denied');
$check(ProcessingOperationService::qcProgressScopeDecision(['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => false], 21, true, 5, 5)['reason'] === 'operator_processing_module_denied',
    'missing QC module authority is denied');
$check(ProcessingOperationService::qcProgressScopeDecision($scope, 22, true, 5, 5)['reason'] === 'operator_processing_product_denied',
    'product outside assignment scope is denied');
$check(ProcessingOperationService::qcProgressScopeDecision($scope, 21, true, 5, 0)['reason'] === 'operator_processing_product_missing',
    'product without organization is denied');
$check(ProcessingOperationService::qcProgressScopeDecision($scope, 21, false, 0, 5)['reason'] === 'operator_processing_organization_denied',
    'unresolved organization membership is denied');
$check(ProcessingOperationService::qcProgressScopeDecision($scope, 21, true, 6, 5)['reason'] === 'operator_processing_organization_denied',
    'cross-organization membership is denied');
$check(ProcessingOperationService::qcProgressScopeDecision(['part_ids' => [], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true], 21, true, 5, 5)['allowed'] === true,
    'empty part scope keeps its established unrestricted meaning');

// --- Pure ownership decision (actual function) ---
$check(ProcessingOperationService::qcProgressOwnershipDecision(null, false, false, false) === ['action' => 'conflict', 'reason' => 'ownership_table_missing', 'entry_id' => 0],
    'a missing ownership table fails closed');
$check(ProcessingOperationService::qcProgressOwnershipDecision(['qc_entry_id' => 5], true, false, true) === ['action' => 'update', 'reason' => 'owned_entry', 'entry_id' => 5],
    'a valid marker updates only its owned entry');
$check(ProcessingOperationService::qcProgressOwnershipDecision(['qc_entry_id' => 5], false, false, true)['reason'] === 'ownership_marker_invalid',
    'an inconsistent marker conflicts');
$check(ProcessingOperationService::qcProgressOwnershipDecision(null, false, true, true)['reason'] === 'unverified_contextual_ownership',
    'an unmarked contextual row stays ambiguous');
$check(ProcessingOperationService::qcProgressOwnershipDecision(null, false, false, true) === ['action' => 'create', 'reason' => 'no_contextual_entry', 'entry_id' => 0],
    'creation is allowed only when no contextual row exists');

// --- Executed fail-closed pre-database rejections ---
$rejected = static function (callable $operation, string $expected): bool {
    try {
        $operation();
    } catch (\RuntimeException $e) {
        return str_contains($e->getMessage(), $expected);
    }
    return false;
};
$check($rejected(static fn () => ProcessingOperationService::updateQcProgress(['qc_plan_id' => 0], ['id' => 7]), 'QC plan is required'),
    'invalid plan id is rejected before any database work');
$check($rejected(static fn () => ProcessingOperationService::updateQcProgress(['qc_plan_id' => 1], null), 'authenticated operator context'),
    'missing user context is rejected before any database work');
$check($rejected(static fn () => ProcessingOperationService::updateQcProgress(['qc_plan_id' => 1], ['id' => 0]), 'authenticated operator context'),
    'user without identity is rejected before any database work');

// --- Source ordering and contracts ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProcessingOperationService.php');
$methodStart = (int)strpos($service, 'public static function updateQcProgress');
$methodEnd = (int)strpos($service, 'private static function coverageRows', $methodStart);
$method = substr($service, $methodStart, $methodEnd - $methodStart);

$positions = [
    'user check' => strpos($method, 'authenticated operator context'),
    'transaction' => strpos($method, 'begin_transaction()'),
    'locked plan' => strpos($method, 'FOR UPDATE'),
    'authorization' => strpos($method, 'qcProgressScopeDecision('),
    'ownership select' => strpos($method, 'FROM qc_progress_entry_ownership WHERE qc_plan_id=?'),
    'ambiguity select' => strpos($method, 'FROM qc_entries WHERE qc_plan_id=? AND production_entry_id IS NULL'),
    'contextual insert' => strpos($method, 'INSERT INTO qc_entries'),
    'plan status' => strpos($method, 'UPDATE qc_plans'),
];
$ordered = true;
$previous = -1;
foreach ($positions as $position) {
    if ($position === false || $position < $previous) {
        $ordered = false;
        break;
    }
    $previous = $position;
}
$check($ordered, 'user check < transaction < locked plan < authorization < ownership/ambiguity select < insert < plan status');

$conflictPos = strpos($method, 'QC progress conflict');
$insertPos = strpos($method, 'INSERT INTO qc_entries');
$planStatusPos = strpos($method, 'UPDATE qc_plans');
$check($conflictPos !== false && $insertPos !== false && $conflictPos < $insertPos,
    'an ambiguous existing row is rejected before any QC entry insert');
$check($conflictPos !== false && $planStatusPos !== false && $conflictPos < $planStatusPos,
    'an ambiguous existing row leaves the plan status untouched');
$check(str_contains($method, 'qc_progress_entry_ownership')
    && str_contains($method, 'FOR UPDATE')
    && str_contains($method, 'INSERT INTO qc_progress_entry_ownership'),
    'the progress writer validates the marker and creates it atomically');
$migration = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/migrations/004_qc_progress_entry_ownership.sql');
$check(str_contains($migration, 'qc_plan_id INT NOT NULL PRIMARY KEY')
    && str_contains($migration, 'UNIQUE KEY uniq_qc_progress_entry')
    && substr_count($migration, 'ON DELETE CASCADE') === 2,
    'the ownership migration defines one marker per plan and entry with cascades');
$check(str_contains($migration, 'no backfill'),
    'the ownership migration performs no backfill');
$check(str_contains($method, "SHOW TABLES LIKE 'qc_progress_entry_ownership'"),
    'the progress writer detects a missing ownership table');
$parentEntries = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/migrations/001_qc_entries.sql');
$parentPlans = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCPlans/migrations/001_qc_plans.sql');
$check(str_contains($parentEntries, 'id INT AUTO_INCREMENT PRIMARY KEY')
    && str_contains($parentEntries, 'ENGINE=InnoDB')
    && str_contains($parentPlans, 'id INT AUTO_INCREMENT PRIMARY KEY')
    && str_contains($parentPlans, 'ENGINE=InnoDB'),
    'both parent tables are signed INT InnoDB identities');
$check(str_contains($migration, 'qc_entry_id INT NOT NULL')
    && str_contains($migration, 'ENGINE=InnoDB'),
    'the ownership migration matches the parent key types and engine');
$runner = (string)file_get_contents($root . '/app/Core/PluginManager.php');
$check(str_contains($runner, '/*.sql')
    && str_contains($runner, 'WHERE plugin=? AND filename=?'),
    'the existing migration runner discovers this file and skips already-applied filenames');

$rollbackPos = strpos($method, 'rollback()');
$commitPos = strpos($method, 'commit()');
$check($rollbackPos !== false && $commitPos !== false && $previous < $rollbackPos && $rollbackPos < $commitPos,
    'rollback guards the write block and commit runs after it');
$check(str_contains($method, 'production_entry_id IS NULL'),
    'exact-linked inspections stay excluded from contextual adoption');
$check(str_contains($method, 'self::operatorScope($user)')
    && str_contains($method, 'ProductOrganizationScope::resolve(')
    && str_contains($method, 'OrganizationMembershipContext'),
    'authorization intersects operator scope, product scope and organization membership');
$check(!str_contains($method, 'CREATE TABLE') && !str_contains($method, 'ALTER TABLE') && !str_contains($method, 'UNIQUE'),
    'no schema or uniqueness change is introduced');

$route = (string)file_get_contents($root . '/apps/Manufacturing/Routes/execution.php');
$routeStart = (int)strpos($route, "qc-update");
$routeBody = substr($route, $routeStart, 400);
$check(str_contains($routeBody, "Auth::requireAppAccess('manufacturing')")
    && str_contains($routeBody, 'Auth::requireCsrf('),
    'route keeps app access and CSRF gates');

echo sprintf("QC progress auth+lock: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
