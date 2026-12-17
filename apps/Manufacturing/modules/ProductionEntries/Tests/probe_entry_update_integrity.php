<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ENTRY-UPDATE-INTEGRITY-01.
 *
 * Behaviorally exercises the in-transaction after-state verifier and
 * asserts the administrative update's single-transaction contract:
 * locked revalidation, plan->entry lock order, entry+ledger+audit in
 * one transaction, and independent post-commit effects. Source
 * contracts are asserted here; database rollback/concurrency behavior
 * remains deferred qualification and is not claimed by this probe.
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

// --- Behavioral after-state verification (actual method) ---
$verify = new ReflectionMethod(ProductionEntriesController::class, 'verifyUpdatedEntryState');
$expected = [
    'status' => 'Open',
    'production_date' => '2026-12-15',
    'shift' => 'Day',
    'notes' => 'note',
    'machine_id' => 7,
    'product_id' => 11,
    'produced_qty' => '10.0000',
    'rejected_qty' => '1.00',
    'good_qty' => '9',
];
$original = [
    'id' => 42,
    'status' => 'Draft',
    'production_plan_id' => 5,
    'organization_id' => 3,
    'planned_machine_id' => 7,
    'submission_identity' => 'sub-1',
    'ipm_mold_id' => null,
];
$after = array_merge($original, $expected, ['produced_qty' => '10.00', 'rejected_qty' => 1, 'good_qty' => 9.0]);

$accepts = static function (?array $afterState) use ($verify, $expected, $original): bool {
    try {
        $verify->invoke(null, $afterState, $expected, $original);

        return true;
    } catch (Throwable) {
        return false;
    }
};

$check($accepts($after), 'persisted after-state with decimal normalization is accepted');
$check($accepts(array_merge($original, $expected)), 'legitimate unchanged update (identical values) is accepted');
$check(!$accepts(null), 'missing after-state is rejected');
$check(!$accepts(array_merge($after, ['id' => 0])), 'after-state without the entry identity is rejected');
$check(!$accepts(array_merge($after, ['status' => 'Posted'])), 'unpersisted lifecycle state is rejected');
$check(!$accepts(array_merge($after, ['good_qty' => '8'])), 'unpersisted material quantity is rejected');
$check(!$accepts(array_merge($after, ['planned_machine_id' => 8])), 'changed immutable linked reference is rejected');
$check(!$accepts(array_merge($after, ['organization_id' => 4])), 'changed organization reference is rejected');
$normalized = array_merge($after, ['planned_machine_id' => '007', 'production_plan_id' => '5']);
$check($accepts($normalized), 'numeric-normalized immutable references remain accepted');

// --- Transaction structure contracts (source level) ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$start = strpos($controller, 'public static function update(array $input): void');
$end = $start === false ? false : strpos($controller, 'public static function delete(int $id): void', $start);
$segment = ($start === false || $end === false) ? '' : substr($controller, $start, $end - $start);

$check($start !== false && $end !== false, 'administrative update operation located');
$check(substr_count($segment, 'begin_transaction()') === 1, 'exactly one transaction is begun by the update');
$check(str_contains($segment, 'if (!$db->begin_transaction())'), 'transaction begin failure is checked');
$check(str_contains($segment, 'if (!$db->commit())'), 'transaction commit failure is checked and not reported as success');
$check(str_contains($segment, "if (\$transactionOpen) {\n                try {\n                    \$db->rollback();"), 'rollback is attempted only while a transaction is open');

$planLock = strpos($segment, "'SELECT id, organization_id FROM production_plans WHERE id=? LIMIT 1 FOR UPDATE'");
$entryLock = strpos($segment, "'SELECT * FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE'");
$check($planLock !== false && $entryLock !== false && $planLock < $entryLock, 'plan row locks before the entry row (established order)');
$check(str_contains($segment, 'Production entry plan relationship changed during update.'), 'locked plan relationship must match the preliminary lock target');
$check(strpos($segment, 'self::authorizeLinkedEntry($existing);') > $entryLock, 'authorization is revalidated against the locked entry');
$check(str_contains($segment, 'ProductionEntryService::update($id, $updateData, $context, $existing)'), 'EntityStore receives the locked original row');
$check(str_contains($segment, "SELECT production_plan_id FROM production_entries WHERE id=? LIMIT 1'"), 'preliminary read selects only the lock target');

$verifyPos = strpos($segment, 'self::verifyUpdatedEntryState(');
$auditPos = strpos($segment, "AuditLogService::logEvent(");
$commitPos = strpos($segment, 'if (!$db->commit())');
$check($verifyPos !== false && $auditPos !== false && $commitPos !== false && $verifyPos < $auditPos && $auditPos < $commitPos, 'after-state verification and lifecycle audit precede commit');
$check(str_contains($segment, "if (!(\$auditResult['ok'] ?? false))"), 'lifecycle audit success result is verified inside the transaction');
$check(str_contains($segment, 'AuditLogService::ensureSchema();'), 'audit schema initialization stays outside the transaction');

$check(str_contains($segment, 'self::deleteLedgerForEntry($id);') && str_contains($segment, 'self::syncLedgerForEntry($id, $data[\'product_id\'], $goodQty, $data[\'notes\'])'), 'ledger delete/rebuild runs inside the same transaction');
$check(str_contains($segment, "if (\$hadLedgerContribution && !\$posted)"), 'positive-to-zero contribution removal is detected');
$check(str_contains($segment, 'self::recalculateBalancesForProduct($oldProductId)'), 'changed-product balance recalculation is preserved');
$recalcAfterSync = strpos($segment, 'self::recalculateBalancesForProduct($data[\'product_id\'])');
$syncPos = strpos($segment, 'self::syncLedgerForEntry($id, $data[\'product_id\']');
$check($recalcAfterSync !== false && $syncPos !== false && $recalcAfterSync > $syncPos, 'affected product balances are recalculated after contribution removal');

$coveragePos = strpos($segment, 'CoverageService::recalculateForProducts(');
$handoffPos = strpos($segment, 'HandoffTrackingService::syncProductionEntry($id);');
$check($commitPos !== false && $coveragePos !== false && $handoffPos !== false && $coveragePos > $commitPos, 'coverage recalculation runs independently after commit');
$check($handoffPos !== false && $handoffPos > $commitPos, 'handoff synchronization runs independently after commit');
$check(str_contains($segment, '$postCommitWarnings[] = \'coverage\';') && str_contains($segment, '$postCommitWarnings[] = \'handoff\';'), 'post-commit failures are reported as pending sync, not rollback');

$balancePos = strpos($segment, 'self::recalculateBalancesForProduct($data[\'product_id\'])');
$check($balancePos !== false && $balancePos < $verifyPos, 'ledger balance rebuild completes before after-state verification');

// Terminal-state protection stays with the existing row policy (actual policy).
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';
$context = \App\Core\EntityContext::fromUser(['id' => 1]);
$check(\Plugins\ProductionEntries\ProductionEntryPolicies::canEdit(['status' => 'Posted'], $context) === false, 'Posted records remain non-editable under the existing policy');
$check(\Plugins\ProductionEntries\ProductionEntryPolicies::canEdit(['status' => 'Cancelled'], $context) === false, 'Cancelled records remain non-editable under the existing policy');
$check(str_contains($segment, 'assertReferenceImmutable($submittedReference, $existing)'), 'immutable linked references are revalidated against the locked row');

echo sprintf("Entry update integrity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
