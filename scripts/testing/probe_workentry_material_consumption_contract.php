<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Work Entry material consumption:
 * the Shell composer must delegate to the owning MaterialManagement
 * service (material existence + never-below-zero + transactional guards)
 * instead of inserting directly into material_ledger.
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;
    return is_file($file) ? (string)file_get_contents($file) : '';
};

$composer = $read('apps/Shell/Composers/WorkEntryComposer.php');
$service = $read('apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php');

$start = strpos($composer, 'private function saveMaterialConsumption');
$end = $start === false ? false : strpos($composer, "\n    }", $start);
$method = ($start === false || $end === false) ? '' : substr($composer, $start, $end - $start);

$check($method !== '', 'saveMaterialConsumption method present');
$check(str_contains($method, 'MaterialManagementService::postLedgerAdjustment'), 'consumption delegates to MaterialManagementService::postLedgerAdjustment');
$check(str_contains($method, "'movement_type' => 'issue_to_production'"), 'delegated movement is issue_to_production');
$check(str_contains($method, "'reference_type' => 'work_entry_consume'"), 'ledger reference type preserved as work_entry_consume');
$check(!str_contains($method, 'INSERT INTO material_ledger'), 'no direct material_ledger insert remains in the composer path');
$check(!str_contains($method, "'CONSUME'"), 'legacy unnormalized CONSUME movement removed');
$check(str_contains($service, 'Selected material was not found.'), 'service rejects unknown materials');
$check(str_contains($service, 'Ledger entry would drive stock below zero.'), 'service rejects stock-driving-below-zero issues');
$check(str_contains($composer, 'work_entry.flash.save_failed'), 'delegation errors surface through the existing save-failed flash');
$serviceStart = strpos($service, 'function postLedgerAdjustment');
$serviceEnd = $serviceStart === false ? false : strpos($service, "\n    public static function", $serviceStart);
$serviceMethod = ($serviceStart === false || $serviceEnd === false) ? '' : substr($service, $serviceStart, $serviceEnd - $serviceStart);
$check(str_contains($serviceMethod, 'FOR UPDATE'), 'service locks the material row inside the transaction');
$lockPos = strpos($serviceMethod, 'FOR UPDATE');
$snapshotPos = strpos($serviceMethod, 'currentStockSnapshot');
$check($lockPos !== false && $snapshotPos !== false && $lockPos < $snapshotPos, 'row lock precedes the stock snapshot read');
$check(str_contains($composer, 'PURPOSE_WORK_ENTRY_MATERIAL'), 'composer uses the purpose-scoped material token');
$check(str_contains($composer, 'material_submission_token'), 'consumption form carries the material submission token');

echo sprintf("WorkEntry material consumption contract: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
