<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for QC coordination visibility:
 * Pending + Ready-to-Dispatch detail rendering, RunNow quantity columns
 * with recorded-evidence labeling, failed-row exact-context navigation,
 * per-section empty states and truncation notes. No database is contacted;
 * row-level runtime qualification remains pending consolidated Owner
 * authorization (adapter/qc families).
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

$view = $read('apps/Manufacturing/Views/operator/qc.php');
$check(str_contains($view, '$qcPending'), 'view consumes pending dataset');
$check(str_contains($view, '$qcReady'), 'view consumes ready dataset');
$check(str_contains($view, 'operator.qc.pending.empty'), 'pending empty state localized');
$check(str_contains($view, 'operator.qc.ready.empty'), 'ready empty state localized');
$check(str_contains($view, 'operator.qc.run_now.empty'), 'run-now empty state localized');
$check(str_contains($view, 'operator.qc.failed.empty'), 'failed empty state localized');
$check(str_contains($view, 'operator.qc.showing_first'), 'truncation communicated when rows exceed display slice');
$check(str_contains($view, 'operator.qc.recorded_note'), 'recorded-quantities disclaimer rendered (zero remaining is not approval)');
$check(str_contains($view, 'operator.qc.ready_note'), 'ready-dispatch meaning distinguished from dispatch authorization');
$check(str_contains($view, "'remaining_qty'"), 'RunNow remaining quantity displayed');
$check(str_contains($view, "'checked_qty'"), 'RunNow checked quantity displayed');
$check(str_contains($view, "'pass_qty'") && str_contains($view, "'fail_qty'"), 'RunNow pass/fail quantities displayed');
$check(str_contains($view, "production_plan_id") && str_contains($view, 'operator.qc.record_inspection'), 'RunNow record-inspection contextual link preserved');
$check(str_contains($view, 'operator.qc.record_inspection') && str_contains($view, "?production_plan_id=<?php echo (int)\$qcRow['production_plan_id']; ?>&qc_plan_id="), 'RunNow record-inspection link present via integrated QC linkage resolver (exact plan + plan context)');
$check(str_contains($view, 'operator.qc.open_production'), 'failed/pending rows link to exact production context');
$check(str_contains($view, 'operator.qc.open_order'), 'ready rows link to daily order context');
$check(!str_contains($view, '/dispatch/create') && !str_contains($view, '/dispatch/release'), 'no dispatch mutation actions introduced');

$service = $read('apps/Manufacturing/modules/QCEntries/Services/QcLeaderDashboardService.php');
$check(str_contains($service, 'pe.production_plan_id'), 'pending rows carry production_plan_id for exact navigation');
$check(str_contains($service, 'q.production_plan_id'), 'failed rows carry production_plan_id');
$check(str_contains($service, "'ready_dispatch' => count(\$readyDispatch)"), 'ready KPI derives from same dataset as detail rows');
$check(str_contains($service, "'pending_qc' => count(\$pendingQc)"), 'pending KPI derives from same dataset as detail rows');

$lang = $read('apps/Shell/Resources/lang/en.php');
foreach (['operator.qc.recorded_note', 'operator.qc.ready_note', 'operator.qc.showing_first', 'operator.qc.pending.empty', 'operator.qc.ready.empty'] as $key) {
    $check(str_contains($lang, "'" . $key . "'"), 'lang en defines ' . $key);
}

$check(str_contains($view, "production?production_plan_id=<?php echo (int)\$qcRow['production_plan_id']; ?>\"") && substr_count($view, 'operator.qc.open_production') >= 2, 'pending and failed rows link exact production context conditionally (authoritative ids only)');

echo sprintf("QC visibility contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
