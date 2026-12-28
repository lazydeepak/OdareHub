<?php
declare(strict_types=1);

/**
 * Database-free probe for assembly-progress authorization (Pass 198).
 * Exercises the pure per-demand decision (denied user, restricted
 * product, cross-organization membership, legacy product lane, valid
 * access) plus source assertions pinning transaction ordering: locked
 * demand lookup, then authorization, then the entry write, with
 * rollback on failure. No database is contacted.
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

$scope = ['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'assembly_allowed' => true];
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 21, true, 5, 5) === ['allowed' => true, 'reason' => ''],
    'in-scope owned product with membership is admitted');
$check(ProcessingOperationService::assemblyProgressScopeDecision(null, 21, true, 5, 5)['allowed'] === false,
    'missing operator scope is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision(['part_ids' => [], 'denied' => true, 'can_mutate' => true, 'assembly_allowed' => true], 21, true, 5, 5)['allowed'] === false,
    'denied assignment scope is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision(['part_ids' => [21], 'denied' => false, 'can_mutate' => false, 'assembly_allowed' => true], 21, true, 5, 5)['allowed'] === false,
    'read-only assignment (no can_mutate) is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision(['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'assembly_allowed' => false], 21, true, 5, 5)['reason'] === 'operator_processing_module_denied',
    'missing assembly module authority is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 22, true, 5, 5)['reason'] === 'operator_processing_product_denied',
    'product outside assignment scope is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 21, false, 0, 5)['reason'] === 'operator_processing_organization_denied',
    'unresolved organization membership is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 21, true, 6, 5)['reason'] === 'operator_processing_organization_denied',
    'cross-organization membership is denied');
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 21, false, 0, 0) === ['allowed' => true, 'reason' => ''],
    'legacy NULL-organization product admitted on scope alone');
$check(ProcessingOperationService::assemblyProgressScopeDecision(['part_ids' => [], 'denied' => false, 'can_mutate' => true, 'assembly_allowed' => true], 21, true, 5, 5)['allowed'] === true,
    'empty part scope keeps its established unrestricted meaning');
$check(ProcessingOperationService::assemblyProgressScopeDecision($scope, 0, true, 5, 5)['allowed'] === false,
    'zero product identity is denied');

// --- Transaction ordering (source contract) ---
$source = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProcessingOperationService.php');
$start = strpos($source, 'function updateAssemblyProgress');
$end = $start === false ? false : strpos($source, 'function assemblyProgressScopeDecision', $start);
$method = ($start === false || $end === false) ? '' : substr($source, $start, $end - $start);
$lockPos = strpos($method, 'FOR UPDATE');
$authPos = strpos($method, 'assemblyProgressScopeDecision');
$writePos = strpos($method, 'INSERT INTO mfg_assembly_entries');
$check($lockPos !== false && $authPos !== false && $writePos !== false && $lockPos < $authPos && $authPos < $writePos,
    'locked demand lookup precedes authorization, which precedes the write');
$check(str_contains($method, 'begin_transaction') && str_contains($method, '$db->rollback()') && str_contains($method, '$db->commit()'),
    'assembly progress runs in a transaction with rollback on failure');
$check(str_contains($method, 'authenticated operator context'),
    'unauthenticated assembly progress is rejected before any read');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
