<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-ADMIN-LOCK-01.
 *
 * Asserts that admin QC update/delete open their transaction before the
 * authoritative FOR UPDATE row read, validate the workflow lock against
 * that locked row, and only then perform QC, ledger or coverage work.
 * Every early exit and failure path rolls back. Authorization policy is
 * unchanged (the separate Owner-held permission decision). No database
 * is contacted; real two-connection concurrency remains unverified.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);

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

$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');

$updateStart = (int)strpos($controller, 'public static function update(array $input): void');
$deleteStart = (int)strpos($controller, 'public static function delete(int $id): void');
$approvalStart = (int)strpos($controller, 'public static function approvalAction', $deleteStart);
$update = substr($controller, $updateStart, $deleteStart - $updateStart);
$delete = substr($controller, $deleteStart, $approvalStart - $deleteStart);

// --- Update ordering ---
$begin = strpos($update, 'begin_transaction()');
$lockRead = strpos($update, 'SELECT * FROM qc_entries WHERE id=? FOR UPDATE');
$lockCheck = strpos($update, 'WorkflowPolicy::isLocked');
$entityUpdate = strpos($update, 'QCEntryService::update(');
$ledgerDelete = strpos($update, 'deleteLedgerForEntry($id)');
$ledgerSync = strpos($update, 'syncLedgerForEntry($id');
$commit = strpos($update, 'commit()');
$check($begin !== false && $lockRead !== false && $begin < $lockRead,
    'update: transaction begins before the locked row read');
$check($lockRead !== false && $lockCheck !== false && $lockRead < $lockCheck,
    'update: workflow lock is validated against the locked row');
$check($lockCheck !== false && $entityUpdate !== false && $lockCheck < $entityUpdate,
    'update: QC write happens after lock validation');
$check($lockCheck !== false && $ledgerDelete !== false && $ledgerSync !== false
    && $lockCheck < $ledgerDelete && $lockCheck < $ledgerSync,
    'update: ledger cleanup and resync happen after lock validation');
$check($commit !== false && $entityUpdate < $commit && $ledgerSync < $commit,
    'update: commit follows the QC and ledger writes');
$check(substr_count($update, 'rollback()') >= 4,
    'update: every early exit and failure path rolls back');
$check(str_contains($update, 'validateExactQuantities(') && str_contains($update, 'resolveTraceabilityLink($data, $existing)'),
    'update: exact-linked inspection validation is preserved');

// --- Delete ordering ---
$deleteBegin = strpos($delete, 'begin_transaction()');
$deleteLock = strpos($delete, 'SELECT * FROM qc_entries WHERE id=? FOR UPDATE');
$deleteLockCheck = strpos($delete, 'WorkflowPolicy::isLocked');
$deleteEntity = strpos($delete, 'QCEntryService::delete(');
$deleteLedger = strpos($delete, 'deleteLedgerForEntry($id)');
$deleteCommit = strpos($delete, 'commit()');
$check($deleteBegin !== false && $deleteLock !== false && $deleteBegin < $deleteLock,
    'delete: transaction begins before the locked row read');
$check($deleteLock !== false && $deleteLockCheck !== false && $deleteLock < $deleteLockCheck,
    'delete: workflow lock is validated against the locked row');
$check($deleteLockCheck !== false && $deleteLedger !== false && $deleteLockCheck < $deleteLedger,
    'delete: ledger cleanup happens after lock validation');
$check($deleteLockCheck !== false && $deleteEntity !== false && $deleteLockCheck < $deleteEntity,
    'delete: QC deletion happens after lock validation');
$check($deleteCommit !== false && $deleteEntity < $deleteCommit && $deleteLedger < $deleteCommit,
    'delete: commit follows the ledger and QC writes');
$check(substr_count($delete, 'rollback()') >= 2,
    'delete: early exits and failure path roll back');

// --- Separation from the held authorization policy ---
$check(!str_contains($update, 'qc_entries.leader.manage') && !str_contains($delete, 'qc_entries.leader.manage'),
    'no new permission policy is introduced by this lock fix');

echo sprintf("QC admin lock: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
