<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ENTRY-DELETE-INTEGRITY-01.
 *
 * Behaviorally exercises the deletion after-state verifier and
 * asserts the administrative delete's single-transaction contract:
 * locked revalidation, plan->entry lock order, ledger+service+audit
 * in one transaction regardless of ledger-table availability,
 * disposition restriction preservation, and independent post-commit
 * effects. No QC/Dispatch retention policy is asserted or introduced;
 * database rollback/concurrency behavior remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php';

use Plugins\ProductionEntries\Controllers\ProductionEntriesController;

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

// --- Behavioral deletion verification (actual method) ---
$verify = new ReflectionMethod(ProductionEntriesController::class, 'verifyDeletedEntryState');
$accepts = static function (?array $after, bool $result) use ($verify): bool {
    try {
        $verify->invoke(null, $after, $result);

        return true;
    } catch (Throwable) {
        return false;
    }
};
$check($accepts(null, true), 'successful service result with absent entry is accepted');
$check(!$accepts(['id' => 42], true), 'surviving entry after delete is rejected');
$check(!$accepts(null, false), 'failed service result is rejected even when the row is absent');

// --- Transaction structure contracts (source level) ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$start = strpos($controller, 'public static function delete(int $id): void');
$end = $start === false ? false : strpos($controller, 'private static function deleteLedgerForEntry', $start);
$segment = ($start === false || $end === false) ? '' : substr($controller, $start, $end - $start);

$check($start !== false && $end !== false, 'administrative delete operation located');
$check(substr_count($segment, 'begin_transaction()') === 1, 'exactly one transaction is begun by the delete');
$check(str_contains($segment, 'if (!$db->begin_transaction())'), 'transaction begin failure is checked');
$check(str_contains($segment, 'if (!$db->commit())'), 'transaction commit failure is checked and not reported as success');
$check(str_contains($segment, "if (\$transactionOpen) {\n                try {\n                    \$db->rollback();"), 'rollback is attempted only while a transaction is open');
$check(substr_count($segment, 'ProductionEntryService::delete($id, $context)') === 1,
    'service deletion runs exactly once, inside the transaction (ledger present or absent)');
$check(str_contains($segment, "AuditLogService::ensureSchema();"), 'audit schema initialization stays outside the transaction');

$planLock = strpos($segment, "'SELECT id FROM production_plans WHERE id=? LIMIT 1 FOR UPDATE'");
$entryLock = strpos($segment, "'SELECT * FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE'");
$check($planLock !== false && $entryLock !== false && $planLock < $entryLock, 'plan row locks before the entry row (established order)');
$check(str_contains($segment, 'Production entry plan relationship changed during deletion.'), 'locked plan relationship must match the preliminary lock target');
$check(strpos($segment, 'self::authorizeLinkedEntry($existing);') > $entryLock, 'authorization is revalidated against the locked entry');
$check(str_contains($segment, "SELECT production_plan_id FROM production_entries WHERE id=? LIMIT 1'"), 'preliminary read selects only the lock target');

$verifyPos = strpos($segment, 'self::verifyDeletedEntryState(');
$auditPos = strpos($segment, 'AuditLogService::logEvent(');
$commitPos = strpos($segment, 'if (!$db->commit())');
$check($verifyPos !== false && $auditPos !== false && $commitPos !== false && $verifyPos < $auditPos && $auditPos < $commitPos, 'deletion verification and lifecycle audit precede commit');
$check(str_contains($segment, "if (!(\$auditResult['ok'] ?? false))"), 'lifecycle audit success result is verified inside the transaction');
$check(str_contains($segment, "AuditLogService::ACTION_DELETED"), 'lifecycle deletion audit action is preserved');

$disposePos = strpos($segment, 'production_dispositions WHERE production_entry_id=?');
$check($disposePos !== false && str_contains($segment, 'Production entry has recorded dispositions and cannot be deleted.'),
    'established disposition restriction is refused explicitly under the entry lock');
$check($disposePos !== false && $disposePos > $entryLock && $disposePos < $verifyPos,
    'disposition restriction is checked against locked evidence before deletion');

$check(str_contains($segment, 'self::deleteLedgerForEntry($id);') && str_contains($segment, 'self::recalculateBalancesForProduct($productId)'),
    'ledger removal and affected Product balance recalculation run inside the transaction');
$check(!str_contains($segment, 'DELETE FROM qc_entries') && !str_contains($segment, 'DELETE FROM dispatch_entries'),
    'no dependent QC or Dispatch records are cascade-deleted');
$check(!preg_match('/\b(?:SELECT|FROM|JOIN)\s+(?:qc_entries|dispatch_entries)\b/i', $segment),
    'dependent owner-module tables are not queried by this controller (IPM-042 boundary preserved)');

$coveragePos = strpos($segment, 'CoverageService::recalculateForProducts(');
$handoffPos = strpos($segment, 'HandoffTrackingService::syncProductionEntry($id);');
$check($commitPos !== false && $coveragePos !== false && $handoffPos !== false && $coveragePos > $commitPos && $handoffPos > $commitPos,
    'coverage and handoff run independently after confirmed commit');
$check(str_contains($segment, '$postCommitWarnings[] = \'coverage\';') && str_contains($segment, '$postCommitWarnings[] = \'handoff\';'),
    'post-commit failures are reported as pending sync, not deletion failure');

echo sprintf("Entry delete integrity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
