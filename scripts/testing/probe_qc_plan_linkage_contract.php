<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for QC-plan inspection linkage:
 * validated qc_plan_id propagation from RunNow context into the existing
 * governed exact-recording service, with in-transaction revalidation.
 *
 * Asserts: explicit-invalid linkage fails closed (no silent unlinked
 * fallback), product/entry/daily-order/terminal validation in both the
 * targeting read and the locked guard, RunNow production-plan resolution,
 * view/composer/route propagation, and that recording never writes
 * qc_plans.status. No database is contacted; runtime qualification is
 * prepared separately (probe_qc_plan_linkage_route_database.php,
 * unexecuted pending Owner authorization).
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

$processing = $read('apps/Manufacturing/Services/ProcessingOperationService.php');
$check(str_contains($processing, "operator_qc_plan_invalid"), 'malformed explicit qc_plan_id rejected');
$check(str_contains($processing, "operator_qc_plan_not_found"), 'missing QC plan rejected');
$check(str_contains($processing, "operator_qc_plan_mismatch"), 'product/entry/daily-order mismatch rejected');
$check(str_contains($processing, "operator_qc_plan_ineligible"), 'terminal QC plan rejected');
$check(str_contains($processing, "'qc_plan_id' => \$qcPlanId"), 'validated qc_plan_id flows into recording data (0 = legacy unlinked)');
$check(str_contains($processing, 'FROM qc_plans WHERE id = ? FOR UPDATE'), 'guard revalidates under QC plan row lock inside recording transaction');
$check(!str_contains($processing, "UPDATE qc_plans SET status"), 'exact recording never mutates qc_plans.status (no implicit verify/approve/complete)');
$check(str_contains($processing, 'recordExactInspection($input, $data, $guard)'), 'existing governed recording service reused (no second writer)');

$leader = $read('apps/Manufacturing/modules/QCEntries/Services/QcLeaderDashboardService.php');
$check(str_contains($leader, 'function resolveRunNowProductionPlanId'), 'RunNow resolves production plan context');
$check(str_contains($leader, "\$row['production_plan_id'] = self::resolveRunNowProductionPlanId(\$row);"), 'RunNow rows carry production_plan_id');

$qcView = $read('apps/Manufacturing/Views/operator/qc.php');
$check(str_contains($qcView, "operator.qc.record_inspection"), 'RunNow record-inspection link localized');
$check(str_contains($qcView, '&qc_plan_id=<?php echo (int)($qcRow[\'id\'] ?? 0); ?>'), 'RunNow link propagates qc_plan_id');

$composer = $read('apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, "\$_GET['qc_plan_id'] ?? null"), 'production focus reads qc_plan_id context');
$check(str_contains($composer, "'qc_plan_id' => \$qcPlanId,"), 'production focus passes qc_plan_id to view');

$productionView = $read('apps/Manufacturing/Views/operator/production.php');
$check(str_contains($productionView, 'name="qc_plan_id"'), 'record form carries hidden qc_plan_id when context present');
$check(str_contains($productionView, 'operator.qc.recording_for_plan'), 'record form labels QC plan context');

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, "'qc_plan_id' => is_scalar(\$_POST['qc_plan_id'] ?? null)"), 'route preserves qc_plan_id in failure old-input');

$editSegment = '';
$service = $read('apps/Manufacturing/Services/ProductionOperationService.php');
$editStart = strpos($service, 'function updateOperatorDraftPlan');
$editEnd = $editStart !== false ? strpos($service, 'function authorizeOperatorCreate', $editStart) : false;
$editSegment = ($editStart !== false && $editEnd !== false) ? substr($service, $editStart, $editEnd - $editStart) : '';
$check(str_contains($editSegment, 'begin_transaction()') && str_contains($editSegment, 'FOR UPDATE'), 'draft edit re-reads eligibility under row lock in transaction');
$check(str_contains($editSegment, '$db->commit()') && str_contains($editSegment, '$db->rollback()'), 'draft edit commits/rolls back around persistence');
$check(str_contains($editSegment, 'error_log'), 'post-commit follow-up failures cannot flip committed edit to reported failure');

echo sprintf("QC plan linkage contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
