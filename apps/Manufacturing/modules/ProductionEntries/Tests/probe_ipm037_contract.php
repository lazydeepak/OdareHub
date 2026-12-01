<?php
declare(strict_types=1);

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReportingService;

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once dirname(__DIR__) . '/Services/ProductionEntryPlanReferenceService.php';
require_once dirname(__DIR__) . '/Services/ProductionEntryPlanReportingService.php';

$passed = 0;
$failed = 0;

$assert = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        return;
    }
    $failed++;
    fwrite(STDERR, "FAIL: {$label}\n");
};

$context = new OrganizationMembershipContext(7, 42, 'probe-membership');
$plan = [
    'id' => 9001,
    'organization_id' => 42,
    'machine_id' => 11,
    'product_id' => 501,
    'planned_qty' => '120.50',
    'status' => 'InProgress',
    'mold_id' => 301,
    'mold_revision_id' => 701,
    'mold_revision_no' => 4,
    'ipm_contract_version' => 'ipm-036-v1',
    'ipm_engineering_snapshot' => '{"cycle_seconds":"12.5"}',
    'ipm_assumptions_snapshot' => '{"cavities":2}',
    'ipm_calculation_snapshot' => '{"gross_requirement_kg":"1.25"}',
];

$reference = ProductionEntryPlanReferenceService::buildReference($plan, $context, 501);
$assert($reference['production_plan_id'] === 9001, 'plan identity is retained');
$assert($reference['organization_id'] === 42, 'organization identity is retained');
$assert($reference['ipm_mold_revision_id'] === 701, 'revision identity is retained');
$assert($reference['ipm_mold_revision_no'] === 4, 'revision number is retained');
$assert($reference['planned_qty_snapshot'] === '120.50', 'planned quantity is snapshotted');
$assert($reference['execution_reference_state'] === 'planning_reference', 'release boundary is explicit');
$assert($reference['ipm_contract_version'] === 'ipm-036-v1', 'contract version is retained');
$assert($reference['ipm_engineering_snapshot'] === $plan['ipm_engineering_snapshot'], 'engineering snapshot is retained');
$assert($reference['ipm_assumptions_snapshot'] === $plan['ipm_assumptions_snapshot'], 'assumption snapshot is retained');
$assert($reference['ipm_calculation_snapshot'] === $plan['ipm_calculation_snapshot'], 'calculation snapshot is retained');

$throws = static function (callable $callable): bool {
    try {
        $callable();
        return false;
    } catch (Throwable) {
        return true;
    }
};

$assert($throws(static fn() => ProductionEntryPlanReferenceService::buildReference($plan, $context, 502)), 'Product mismatch is rejected');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::buildReference(
    array_merge($plan, ['organization_id' => 43]),
    $context,
    501
)), 'organization mismatch is rejected');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::buildReference(
    array_merge($plan, ['status' => 'Planned']),
    $context,
    501
)), 'non-in-progress plan is rejected');

$quantities = ProductionEntryPlanReferenceService::validateQuantities('10.25', '1.20');
$assert($quantities['good_qty'] === '9.05', 'good quantity uses exact decimal subtraction');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::validateQuantities('1.00', '1.01')), 'rejected quantity cannot exceed produced quantity');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::validateQuantities('1.001', '0')), 'quantities reject excess decimal precision');
$assert(ProductionEntryPlanReferenceService::optionalPositiveId('9001') === 9001, 'positive plan ids are normalized strictly');
$assert(ProductionEntryPlanReferenceService::optionalPositiveId(null) === 0, 'missing optional plan ids remain legacy-compatible');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::optionalPositiveId('1abc')), 'malformed plan ids are rejected');

ProductionEntryPlanReferenceService::validateExecutionDetails([
    'start_at' => '2026-12-01 08:00:00',
    'finish_at' => '2026-12-01 09:30:00',
    'duration_minutes' => '90.00',
    'setup_minutes' => '10.00',
]);
$assert(true, 'valid execution details are accepted');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::validateExecutionDetails([
    'start_at' => '2026-12-01 10:00:00',
    'finish_at' => '2026-12-01 09:30:00',
])), 'finish before start is rejected');

$original = $reference + ['product_id' => 501];
ProductionEntryPlanReferenceService::assertReferenceImmutable(
    ['production_plan_id' => '9001', 'ipm_mold_revision_id' => '701'],
    $original
);
$assert(true, 'matching historical references remain immutable');
$assert($throws(static fn() => ProductionEntryPlanReferenceService::assertReferenceImmutable(
    ['ipm_mold_revision_id' => '702'],
    $original
)), 'revision changes are rejected');

$summary = ProductionEntryPlanReportingService::summarize($plan, [
    [
        'production_plan_id' => 9001,
        'produced_qty' => '60.00',
        'good_qty' => '58.00',
        'rejected_qty' => '2.00',
        'duration_minutes' => '90.00',
    ],
    [
        'production_plan_id' => 9001,
        'produced_qty' => '50.00',
        'good_qty' => '49.00',
        'rejected_qty' => '1.00',
        'duration_minutes' => null,
    ],
    ['production_plan_id' => 9999, 'produced_qty' => '1000.00', 'good_qty' => '1000.00'],
]);
$assert($summary['entry_count'] === 2, 'report counts only entries for the selected plan');
$assert($summary['recorded_total_qty'] === 110.0, 'report totals recorded output');
$assert($summary['recorded_good_qty'] === 107.0, 'report totals recorded good output');
$assert($summary['remaining_target_qty'] === 13.5, 'report calculates remaining planned target');
$assert($summary['recorded_duration_minutes'] === 90.0, 'report preserves recorded duration only');
$assert($summary['duration_state'] === 'recorded', 'duration state is explicit');
$assert($summary['staff_state'] === 'unresolved_staff_binding', 'staff boundary remains unresolved');
$assert($summary['material_state'] === 'unresolved_inventory_authority', 'material boundary remains unresolved');
$assert($summary['release_state'] === 'planning_reference_only', 'release boundary remains planning-only');

echo "IPM-037 ProductionEntries contract: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
