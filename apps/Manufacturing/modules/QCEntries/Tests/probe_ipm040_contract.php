<?php
declare(strict_types=1);

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

use Plugins\QCEntries\Services\QcTraceabilityService;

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
$throws = static function (callable $callback): bool {
    try {
        $callback();
        return false;
    } catch (\Throwable) {
        return true;
    }
};

$migration = file_get_contents(__DIR__ . '/../migrations/003_ipm040_execution_linkage.sql') ?: '';
$entity = file_get_contents(__DIR__ . '/../EntityDefinition.php') ?: '';
$controller = file_get_contents(__DIR__ . '/../Controllers/QCEntriesController.php') ?: '';
$service = file_get_contents(__DIR__ . '/../Services/QcTraceabilityService.php') ?: '';

$assert(str_contains($migration, 'production_entry_id INT NULL'), 'migration adds nullable exact execution identity');
$assert(str_contains($migration, 'idx_qc_entries_production_entry'), 'migration indexes exact execution identity');
$assert(str_contains($migration, 'Existing QC rows remain NULL-linked'), 'migration preserves legacy rows');
$assert(str_contains($entity, "'production_entry_id'"), 'entity declares exact execution identity');
$assert(str_contains($controller, 'QcTraceabilityService::admitProductionEntry'), 'controller uses admission service');
$assert(str_contains($service, 'Legacy QC entries cannot receive retroactive IPM attribution'), 'legacy attribution is rejected');
$assert(str_contains($controller, "'organization_id'"), 'linked admission accepts organization evidence');
$assert(str_contains($service, 'pe.id = q.production_entry_id'), 'read model joins exact QC execution identity');
$assert(str_contains($service, 'pe.organization_id = ?'), 'read model scopes persisted execution organization');
$assert(str_contains($service, 'pp.organization_id = pe.organization_id'), 'read model preserves plan organization parity');
$assert(str_contains($service, 'q.product_id = pe.product_id'), 'read model requires QC/Product execution parity');
$assert(str_contains($service, 'q.production_plan_id = pe.production_plan_id'), 'read model requires QC/ProductionEntry plan parity');
$assert(str_contains($service, "CASE WHEN q.status = \\'Approved\\'"), 'read model exposes explicit QC lifecycle state');
$assert(str_contains($service, 'incomplete_snapshot_chain'), 'read model exposes incomplete historical attribution');
$assert(str_contains($service, 'quality_state'), 'read model does not invent a quality KPI');
$assert(!str_contains($service, 'production_date = q'), 'read model does not infer linkage by date');
$assert(!str_contains($service, 'JOIN qc_entries q ON q.product_id'), 'read model does not infer linkage by Product');

$existingLegacy = ['production_entry_id' => null, 'production_plan_id' => null];
$assert(QcTraceabilityService::assertImmutableLink($existingLegacy, 0, 0) === null, 'legacy unlinked row remains compatible');
$assert($throws(static fn(): mixed => QcTraceabilityService::assertImmutableLink($existingLegacy, 9, 0)), 'legacy row cannot be attributed on update');
$existingLinked = ['production_entry_id' => 9, 'production_plan_id' => 4];
$assert(QcTraceabilityService::assertImmutableLink($existingLinked, 0, 0) === null, 'linked row preserves omitted immutable identity');
$assert($throws(static fn(): mixed => QcTraceabilityService::assertImmutableLink($existingLinked, 10, 4)), 'linked execution identity cannot change');
$assert($throws(static fn(): mixed => QcTraceabilityService::assertImmutableLink($existingLinked, 9, 5)), 'linked plan identity cannot change');
$assert(QcTraceabilityService::optionalPositiveId('12') === 12, 'linked identifiers preserve exact positive strings');
$assert(QcTraceabilityService::optionalPositiveId('') === 0, 'empty optional linked identifier remains unlinked');
$assert($throws(static fn(): mixed => QcTraceabilityService::optionalPositiveId('12abc')), 'malformed linked identifier fails closed');

echo "IPM-040 contract probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
