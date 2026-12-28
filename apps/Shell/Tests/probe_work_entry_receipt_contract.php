<?php
declare(strict_types=1);

/**
 * Database-free probe for Work Entry material-receipt delegation
 * (Pass 188). Exercises the real purpose-scoped receipt token, then
 * asserts the Shell integration: receipt delegates to the owning
 * MaterialManagementService (no direct material_ledger writes remain
 * in the composer) and the token is issued/consumed around the save.
 * Disposable service-level stock behavior is covered by the existing
 * material-consumption contract/concurrency probes.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';

use Plugins\QCEntries\Services\QcSubmissionTokenService as Tokens;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

// --- Purpose isolation for the receipt token ---
$_SESSION = [];
$receipt = Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_RECEIPT);
$check(!Tokens::consume($receipt, purpose: Tokens::PURPOSE_WORK_ENTRY_MATERIAL),
    'a receipt token cannot authorize material consumption');
$check(!Tokens::consume($receipt, purpose: Tokens::PURPOSE_INSPECTION),
    'a receipt token cannot authorize an inspection submission');
$check(Tokens::consume($receipt, purpose: Tokens::PURPOSE_WORK_ENTRY_RECEIPT),
    'the receipt token remains usable for its own purpose after wrong-purpose attempts');
$check(!Tokens::consume($receipt, purpose: Tokens::PURPOSE_WORK_ENTRY_RECEIPT),
    'the receipt token is single-use after consumption');

// Prune (triggered by any later issue) must preserve the receipt purpose.
$_SESSION = [];
$survivor = Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_RECEIPT);
Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_MATERIAL);
$check(Tokens::consume($survivor, purpose: Tokens::PURPOSE_WORK_ENTRY_RECEIPT),
    'receipt purpose survives prune normalization');

// --- Shell integration contracts ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$savePos = strpos($composer, 'function saveReceiveMaterial');
$check($savePos !== false, 'saveReceiveMaterial exists');
$saveSegment = $savePos === false ? '' : substr($composer, $savePos, 2400);
$check(str_contains($saveSegment, 'MaterialManagementService::postLedgerAdjustment'), 'receipt save delegates to MaterialManagementService');
$check(str_contains($saveSegment, "'movement_type' => 'receipt'"), 'receipt save uses the canonical receipt movement');
$check(str_contains($saveSegment, '\'ledger_reference\' => $poRef !== \'\' ? $poRef : null'), 'receipt save preserves the PO reference as ledger_reference');
$check(!str_contains($composer, 'INSERT INTO material_ledger'), 'no direct material_ledger writes remain in WorkEntryComposer');

$fieldsPos = strpos($composer, 'function fieldsReceiveMaterial');
$fieldsSegment = $fieldsPos === false ? '' : substr($composer, $fieldsPos, 1200);
$check(str_contains($fieldsSegment, 'PURPOSE_WORK_ENTRY_RECEIPT') && str_contains($fieldsSegment, 'receipt_submission_token'), 'receive form issues a purpose-scoped receipt token');

$casePos = strpos($composer, "case 'receive/material':");
$consumePos = $casePos === false ? false : strpos($composer, 'PURPOSE_WORK_ENTRY_RECEIPT', $casePos);
$saveCallPos = $casePos === false ? false : strpos($composer, 'saveReceiveMaterial($post', $casePos);
$check($consumePos !== false && $saveCallPos !== false && $consumePos < $saveCallPos, 'receipt token is consumed before the save runs');

// --- Owning-service sign contract ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php');
$coverageService = (string)file_get_contents($root . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialCoverageCalculationService.php');
$check(str_contains($coverageService, '\'opening\', \'receipt\', \'return\', \'adjustment_plus\' => $qty') && str_contains($service, 'normalizeQtyDeltaForMovement'), 'owning services enforce positive sign for receipt movements (normalization extracted Pass 257)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
