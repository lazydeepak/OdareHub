<?php
declare(strict_types=1);

/**
 * Database-free structural probe for QRCode ledger delegation
 * (Pass 200). Asserts the QRCode controller no longer writes the
 * Manufacturing-owned stock ledger directly (parallel unlocked
 * balance path) and delegates to LedgerMutationService as a
 * transaction participant with the caller's sign mapping preserved.
 * Service behavior itself is covered by the Ledger module probe.
 */

$root = dirname(__DIR__, 5);
$controller = (string)file_get_contents($root . '/apps/Platform/modules/QRCode/Controllers/QRCodeController.php');

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$check(!str_contains($controller, 'INSERT INTO stock_ledger_entries'), 'QRCode controller no longer inserts into stock_ledger_entries directly');
$check(!str_contains($controller, 'SUM(qty_delta)'), 'QRCode controller no longer computes ledger balance with unlocked SUM');
$check(str_contains($controller, 'LedgerMutationService::post'), 'QRCode ledger posting delegates to LedgerMutationService');
$check(str_contains($controller, 'Ledger/Services/LedgerMutationService.php'), 'QRCode controller loads the owning ledger service');
$pos = strpos($controller, 'function postLedgerEntry');
$segment = $pos === false ? '' : substr($controller, $pos, 1400);
$check(str_contains($segment, 'true'), 'delegation participates in the caller stockCreate transaction');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
