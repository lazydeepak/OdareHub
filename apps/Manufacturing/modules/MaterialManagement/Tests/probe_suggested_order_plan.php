<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 5));
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialCoverageCalculationService.php';

use Plugins\MaterialManagement\Services\MaterialCoverageCalculationService;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};
$plan = static fn (array $overrides): array => MaterialCoverageCalculationService::suggestedOrderPlan(
    (float)($overrides['shortage'] ?? 0),
    (float)($overrides['projectedAvailable'] ?? 0),
    (float)($overrides['safety'] ?? 0),
    (float)($overrides['projectedPhysical'] ?? 0),
    (float)($overrides['capacity'] ?? 0),
    (float)($overrides['pack'] ?? 0),
    (float)($overrides['minOrder'] ?? 0),
    (float)($overrides['lot'] ?? 0),
    (string)($overrides['firstShortage'] ?? ''),
    (string)($overrides['earliestDemand'] ?? ''),
    (int)($overrides['lead'] ?? 0)
);

// No need: covered demand and safety buffer intact.
$p = $plan(['projectedAvailable' => 50, 'safety' => 10, 'projectedPhysical' => 50]);
$assert($p['suggested_order_qty'] === 0.0 && $p['suggested_order_by'] === null && $p['suggested_order_reason'] === 'none', 'no shortage and buffer intact suggests zero');

// Pure shortage, no rounding inputs.
$p = $plan(['shortage' => 12.5, 'projectedAvailable' => -12.5, 'firstShortage' => '2026-01-20', 'lead' => 5]);
$assert($p['suggested_order_qty'] === 12.5 && $p['suggested_order_reason'] === 'net_need', 'shortage drives the suggestion when no rounding inputs are set');
$assert($p['suggested_order_by'] === '2026-01-15', 'order-by is first shortage minus lead time');

// Buffer recovery only (no demand shortage, projected below safety).
$p = $plan(['projectedAvailable' => 4, 'safety' => 10, 'firstShortage' => '', 'earliestDemand' => '2026-02-01', 'lead' => 3]);
$assert($p['suggested_order_qty'] === 6.0 && $p['suggested_order_reason'] === 'buffer_recovery', 'buffer recovery need wins when demand shortage is zero');
$assert($p['suggested_order_by'] === '2026-01-29', 'order-by falls back to earliest demand minus lead time');

// Pack rounding up, then min-order floor, then lot rounding.
$p = $plan(['shortage' => 13, 'projectedAvailable' => -13, 'pack' => 6]);
$assert($p['suggested_order_qty'] === 18.0, 'pack size rounds the suggestion up to a whole pack');
$p = $plan(['shortage' => 13, 'projectedAvailable' => -13, 'pack' => 6, 'minOrder' => 20]);
$assert($p['suggested_order_qty'] === 20.0, 'minimum order raises a pack-rounded suggestion');
$p = $plan(['shortage' => 13, 'projectedAvailable' => -13, 'pack' => 6, 'minOrder' => 20, 'lot' => 16]);
$assert($p['suggested_order_qty'] === 32.0, 'lot size rounds the final suggestion up to a whole lot');

// Storage cap: headroom bounds the suggestion (pack floor when capped).
$p = $plan(['shortage' => 90, 'projectedAvailable' => -90, 'projectedPhysical' => 30, 'capacity' => 100, 'pack' => 6]);
$assert($p['suggested_storage_capped'] === true && $p['suggested_order_qty'] === 66.0 && $p['suggested_storage_headroom_qty'] === 70.0, 'storage headroom caps the suggestion rounded down to whole packs');
$p = $plan(['shortage' => 90, 'projectedAvailable' => -90, 'projectedPhysical' => 95, 'capacity' => 100]);
$assert($p['suggested_order_qty'] === 5.0 && $p['suggested_storage_capped'] === true, 'without pack rounding the cap is the exact remaining headroom');
$p = $plan(['shortage' => 90, 'projectedAvailable' => -90, 'projectedPhysical' => 120, 'capacity' => 100]);
$assert($p['suggested_order_qty'] === 0.0 && $p['suggested_order_by'] === null && $p['suggested_storage_capped'] === true, 'already over capacity suggests zero with no order-by date');

// Unlimited storage: zero capacity never caps.
$p = $plan(['shortage' => 10, 'projectedAvailable' => -10, 'projectedPhysical' => 9999, 'capacity' => 0]);
$assert($p['suggested_order_qty'] === 10.0 && $p['suggested_storage_capped'] === false && $p['suggested_storage_headroom_qty'] === null, 'zero capacity means unlimited storage (never capped)');

// No anchor dates: order today.
$p = $plan(['shortage' => 3, 'projectedAvailable' => -3, 'lead' => 7]);
$assert($p['suggested_order_by'] === date('Y-m-d'), 'without shortage/demand anchors the order-by date is today');

// ── Plan-time advisory verdict (Pass 378) ──
$v = MaterialCoverageCalculationService::materialPreviewVerdict(10, 25, 40, 100);
$assert($v['has_shortage'] === false && $v['storage_risk'] === false && $v['shortage_qty'] === 0.0, 'verdict ok when available covers requirement and storage fits');
$v = MaterialCoverageCalculationService::materialPreviewVerdict(10, 6, 40, 100);
$assert($v['has_shortage'] === true && $v['shortage_qty'] === 4.0 && $v['storage_risk'] === false, 'verdict flags shortage with the exact shortfall');
$v = MaterialCoverageCalculationService::materialPreviewVerdict(10, 6, 140, 100);
$assert($v['has_shortage'] === true && $v['storage_risk'] === true, 'verdict flags shortage and storage risk independently');
$v = MaterialCoverageCalculationService::materialPreviewVerdict(10, 6, 9999, 0);
$assert($v['storage_risk'] === false, 'zero capacity is unlimited storage in the verdict (never at risk)');

echo "\nSuggested order plan probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
