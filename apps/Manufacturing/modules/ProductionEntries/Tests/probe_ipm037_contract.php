<?php
declare(strict_types=1);

use Apps\Platform\Services\OrganizationMembershipContext;
use App\Core\EntityContext;
use Plugins\ProductionEntries\ProductionEntryHooks;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReportingService;

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/app/Core/EntityContext.php';
require_once dirname(__DIR__) . '/ProductionEntryHooks.php';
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
    'runtime' => '8.00',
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

$hookData = [
    'production_plan_id' => 9001,
    'produced_qty' => '10.25',
    'rejected_qty' => '1.20',
];
$hookContext = EntityContext::anonymous();
ProductionEntryHooks::beforeCreate($hookData, null, $hookContext);
ProductionEntryHooks::afterCreate($hookData, null, $hookContext);
$assert($hookData['good_qty'] === '9.05', 'EntityStore create hooks preserve exact IPM good quantity');
$updateData = ['produced_qty' => '1.00', 'rejected_qty' => '0.01'];
ProductionEntryHooks::beforeUpdate($updateData, ['production_plan_id' => 9001, 'product_id' => 501], $hookContext);
$assert($updateData['good_qty'] === '0.99', 'EntityStore update hooks preserve exact IPM good quantity');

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
$assert($summary['planned_runtime_hours'] === 8.0, 'report preserves planned runtime in hours');
$assert($summary['planned_duration_minutes'] === 480.0, 'report derives planned duration from plan runtime');
$assert($summary['quantity_state'] === 'recorded', 'report marks complete quantities as recorded');
$assert($summary['duration_state'] === 'recorded', 'duration state is explicit');
$assert($summary['staff_state'] === 'unresolved_staff_binding', 'staff boundary remains unresolved');
$assert($summary['material_state'] === 'unresolved_inventory_authority', 'material boundary remains unresolved');
$assert($summary['release_state'] === 'planning_reference_only', 'release boundary remains planning-only');

$zero = ProductionEntryPlanReportingService::summarize($plan, []);
$assert($zero['entry_count'] === 0 && $zero['recorded_good_qty'] === 0.0, 'report handles zero linked entries');
$overrun = ProductionEntryPlanReportingService::summarize(
    array_merge($plan, ['planned_qty' => '10.00']),
    [[
        'production_plan_id' => 9001,
        'produced_qty' => '12.00',
        'good_qty' => '11.00',
        'rejected_qty' => '1.00',
    ]]
);
$assert($overrun['overrun_qty'] === 1.0, 'report exposes production overrun');
$assert($overrun['actual_yield_pct'] === 91.67, 'report calculates yield from recorded quantities');
$incomplete = ProductionEntryPlanReportingService::summarize($plan, [[
    'production_plan_id' => 9001,
    'produced_qty' => '4.00',
    'rejected_qty' => null,
]]);
$assert($incomplete['quantity_state'] === 'incomplete_recorded_quantities'
    && $incomplete['recorded_good_qty'] === null
    && $incomplete['remaining_target_qty'] === null,
    'report does not convert missing actual quantities into zero');

$controllerSource = (string)file_get_contents(dirname(__DIR__) . '/Controllers/ProductionEntriesController.php');
$queueSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/QueueBoardService.php');
$hookSource = (string)file_get_contents(dirname(__DIR__) . '/ProductionEntryHooks.php');
$assert(substr_count($controllerSource, 'authorizeLinkedEntry(') >= 4, 'direct linked edit and delete paths recheck organization authority');
$assert(str_contains($controllerSource, 'ProductOrganizationScope::resolve($organizationId)'), 'linked-entry authorization uses the persisted organization');
$assert(str_contains($queueSource, 'GROUP BY production_plan_id, organization_id'), 'queue aggregation groups by plan and organization');
$assert(str_contains($queueSource, 'pe_agg.organization_id = pp.organization_id'), 'queue aggregation requires organization identity parity');
$assert(str_contains($hookSource, 'validateQuantities('), 'EntityStore hooks enforce exact IPM quantity integrity');
$recordingSource = (string)file_get_contents(dirname(__DIR__) . '/Services/ProductionEntryRecordingService.php');
$assert(str_contains($controllerSource, 'begin_transaction()'), 'linked IPM admission begins an existing database transaction');
$assert(str_contains($recordingSource, 'FOR UPDATE'), 'linked IPM admission locks the authoritative plan row (recording service)');
$assert(str_contains($recordingSource, '->commit()')
    && str_contains($recordingSource, '->rollback()'),
    'linked IPM admission commits or rolls back the existing transaction (recording service)');
$assert(str_contains($recordingSource, 'self::resolvePlanReference('), 'linked IPM admission locks before authoritative validation (recording service)');
$migrationSource = (string)file_get_contents(dirname(__DIR__) . '/migrations/002_ipm037_plan_references_and_actuals.sql');
$assert(str_contains($migrationSource, 'ADD COLUMN production_plan_id INT NULL'), 'IPM references remain nullable for legacy rows');
$assert(str_contains($migrationSource, 'ADD COLUMN organization_id INT NULL'), 'IPM organization references remain nullable for legacy rows');
$assert(!preg_match('/\b(UPDATE|DELETE|FOREIGN KEY)\b/i', $migrationSource), 'IPM migration contains no backfill or restrictive foreign key');

echo "IPM-037 ProductionEntries contract: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
