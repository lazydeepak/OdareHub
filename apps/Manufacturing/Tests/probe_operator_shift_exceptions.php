<?php

declare(strict_types=1);

/**
 * Database-free probe for the Manufacturing leader shift exception board.
 *
 * Exercises the pure exception consolidation, then asserts view and locale
 * boundaries. It never boots the application database or mutates anything.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php';

use Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter;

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

$row = static fn (int $machineId, string $machine, string $product, float $planned, string $status = 'InProgress'): array => [
    'machine_id' => $machineId,
    'machine_no' => $machine,
    'product_name' => $product,
    'planned_qty' => $planned,
    'produced_qty' => 0,
    'pending_qc_qty' => 0,
    'status' => $status,
];

// --- Pure consolidation ---
$check(MachinesAdapter::buildShiftExceptions([], [], []) === [], 'empty workboard yields no exceptions');

$ordered = MachinesAdapter::buildShiftExceptions(
    [$row(1, 'M-1', 'Part A', 10)],
    [$row(2, 'M-2', 'Part B', 20)],
    [$row(3, 'M-3', 'Part C', 30)]
);
$check(array_column($ordered, 'kind') === ['delayed', 'waiting_qc', 'risk'], 'exceptions are ordered delayed, waiting QC, then at risk');
$check(array_column($ordered, 'owner_role') === ['Machine Leader', 'QC Leader', null], 'responsible lanes follow existing ownership contracts; risk stays explicitly unknown (Pass 345)');
$riskQc = $row(21, 'M-21', 'Part R1', 10);
$riskQc['pending_qc_qty'] = 4;
$riskQc['product_id'] = 77;
$riskShortage = $row(22, 'M-22', 'Part R2', 10);
$riskShortage['demand_shortage_qty'] = 6;
$riskShortage['product_id'] = 78;
$riskCoverage = $row(23, 'M-23', 'Part R3', 10);
$riskCoverage['min_coverage_pct'] = 50;
$riskCoverage['product_id'] = 79;
$riskOrdered = MachinesAdapter::buildShiftExceptions([], [], [$riskQc, $riskShortage, $riskCoverage]);
$check(array_column($riskOrdered, 'owner_role') === ['QC Leader', 'Machine Leader', 'Machine Leader'], 'risk ownership follows documented order-risk defaults (Pass 346)');
$enriched = MachinesAdapter::applyDispatchStageOwnership($riskOrdered, [77], [78]);
$check(array_column($enriched, 'owner_role') === ['Dispatch Leader', 'Dispatch Leader', 'Machine Leader'], 'dispatch-stage evidence assigns Dispatch Leader with precedence over QC/machine signals (Pass 350)');
$check(array_column($enriched, 'product_id') === [77, 78, 79], 'exception rows carry product identity for dispatch-stage matching');
$check(array_column($ordered, 'machine_id') === [1, 2, 3], 'machine identity is preserved in order');

$duplicate = $row(5, 'M-5', 'Part E', 50);
$deduped = MachinesAdapter::buildShiftExceptions([$duplicate], [$duplicate], []);
$check(count($deduped) === 1, 'a row classified twice is listed once');
$check($deduped[0]['kind'] === 'delayed', 'the more urgent classification wins');

$many = [];
for ($i = 1; $i <= 25; $i++) {
    $many[] = $row($i, 'M-' . $i, 'Part ' . $i, $i);
}
$check(count(MachinesAdapter::buildShiftExceptions($many, [], [])) === 20, 'the exception list is bounded to 20 rows');

$mixed = MachinesAdapter::buildShiftExceptions([null, 'x', $row(9, 'M-9', 'Part J', 9)], [], []);
$check(count($mixed) === 1 && $mixed[0]['machine_id'] === 9, 'non-array rows are ignored');

$sparse = MachinesAdapter::buildShiftExceptions([['machine_id' => '7']], [], []);
$check(
    $sparse[0]['machine_id'] === 7 && $sparse[0]['machine'] === '' && $sparse[0]['product'] === ''
    && $sparse[0]['planned_qty'] === null && $sparse[0]['status'] === '',
    'missing row fields normalize without inference'
);

// --- Adapter wiring ---
$adapterSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php');
$check(
    str_contains($adapterSource, 'buildShiftExceptions(')
    && str_contains($adapterSource, "(array)(\$result['risk_jobs'] ?? [])"),
    'adapter consolidates delayed, waiting QC, and at-risk rows'
);

// --- View boundary ---
$viewSource = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/machines.php');
$check(
    str_contains($viewSource, 'shift_exceptions')
    && str_contains($viewSource, 'operator.machines.exceptions.title'),
    'operator machines view renders the exception board'
);
$check(
    str_contains($viewSource, '/machines?machine_id=') && !str_contains($viewSource, 'href="/apps'),
    'exception links stay inside the operator address space'
);

// --- Owner-scoped localization ---
$requiredKeys = [
    'operator.machines.exceptions.title',
    'operator.machines.exceptions.kind',
    'operator.machines.exceptions.kind.delayed',
    'operator.machines.exceptions.kind.waiting_qc',
    'operator.machines.exceptions.kind.risk',
    'operator.machines.exceptions.open',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $path = $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $labels = is_file($path) ? require $path : [];
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($requiredKeys, static fn (string $key): bool => !isset($labels[$key])));
    $empty = array_values(array_filter($requiredKeys, static fn (string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [] && $empty === [], $locale . ' owner locale defines every board label with real content');
}

echo sprintf("Manufacturing shift exception board: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
