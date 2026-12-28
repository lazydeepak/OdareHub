<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for the Machine Leader workspace
 * slice: next_queue / waiting_qc rendering from the existing scoped
 * service, unallocated_qc passthrough with non-attribution wording,
 * exact-plan navigation, recorded-evidence labeling, empty states and
 * truncation notes. No database is contacted; row-level runtime
 * qualification remains pending consolidated Owner authorization.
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

$adapter = $read('apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php');
$check(str_contains($adapter, "'unallocated_qc' => null"), 'adapter defaults include unallocated_qc');
$check(str_contains($adapter, "\$defaults['unallocated_qc'] = \$result['unallocated_qc'] ?? null;"), 'adapter passes unallocated_qc evidence through');
$check(str_contains($adapter, 'projectScopedData'), 'existing fail-closed scoped projection retained');

$view = $read('apps/Manufacturing/Views/operator/machines.php');
$check(str_contains($view, '$mchNextQueue'), 'view consumes next_queue dataset');
$check(str_contains($view, '$mchWaitingQc'), 'view consumes waiting_qc dataset');
$check(str_contains($view, 'operator.machines.next_queue.empty'), 'next-queue empty state localized');
$check(str_contains($view, 'operator.machines.waiting_qc.empty'), 'waiting-QC empty state localized');
$check(str_contains($view, 'operator.machines.unallocated.note'), 'unallocated evidence distinguished (not attributed to plan/machine)');
$check(str_contains($view, 'operator.qc.recorded_note'), 'recorded-vs-approved disclaimer present');
$check(str_contains($view, 'operator.qc.showing_first'), 'truncation communicated beyond display slice');
$check(str_contains($view, "production_plan_id=<?php echo (int)\$mRow['id']; ?>"), 'queue rows link to exact production plan context');
$check(str_contains($view, "'pending_qc_qty'"), 'pending inspection quantity displayed from authoritative calculation');
$check(!str_contains($view, '$mchExceptionKind === \'waiting_qc\' && $mchExceptionPlanId > 0'), 'waiting-QC exception no longer drops exact plan context for bare /qc');

$lang = $read('apps/Shell/Resources/lang/en.php');
foreach (['operator.machines.next_queue.empty', 'operator.machines.waiting_qc.empty', 'operator.machines.unallocated.note'] as $key) {
    $check(str_contains($lang, "'" . $key . "'"), 'lang en defines ' . $key);
}

$check(str_contains($view, "'produced_qty'"), 'exceptions table shows produced quantity from adapter dataset');
$check(str_contains($view, "'pending_qc_qty'"), 'exceptions table shows pending QC quantity from adapter dataset');
$check(str_contains($view, 'operator.machines.col.produced'), 'produced column uses existing localized key');
$check(str_contains($view, 'operator.qc.col.pending_qty'), 'pending QC column reuses QC localized key');

echo sprintf("Machine leader workspace contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
