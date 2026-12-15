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
$assert(str_contains($service, "q.workflow_state") && str_contains($service, "q.status = \\'Approved\\'"), 'read model exposes governed QC lifecycle state across workflow, approval and legacy status signals');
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

// --- OH-MFG-QC-EXACT-RECORDING-01: creation-vs-update decision path ---
$qcController = (string)file_get_contents(dirname(__DIR__) . '/Controllers/QCEntriesController.php');
$recordingServiceSource = (string)file_get_contents(dirname(__DIR__) . '/Services/QcEntryRecordingService.php');
$guardPos = strpos($recordingServiceSource, 'if ($existing !== null)');
$assertPos = strpos($recordingServiceSource, 'assertImmutableLink(');
$assert($guardPos !== false && $assertPos !== false && $guardPos < $assertPos,
    'immutable-link assertion is guarded to existing records only (creation is not retroactive attribution) in the recording service');
$assert(str_contains($recordingServiceSource, 'self::resolveTraceabilityLink($data, null, true)'),
    'creation resolves traceability with no existing record');
$assert(str_contains($qcController, 'resolveTraceabilityLink($data, $existing)'),
    'update resolves traceability against the persisted record');
$assert(substr_count($qcController, 'validateExactQuantities') >= 1 && str_contains($recordingServiceSource, 'validateExactQuantities'),
    'exact-linked create (service) and update (controller) both validate quantities explicitly');
$assert(str_contains($recordingServiceSource, "'pass_qty' => \$passText"),
    'exact-linked creation bypasses pass fabrication in the generic normalizer');
$assert(str_contains($qcController, 'QcTraceabilityService::resolveFormContext'),
    'add form resolves explicit entry context through the pure resolver');
$assert(str_contains($qcController, "'linked_context_failed'"),
    'add form receives the linked-context failure state');

$validQuantities = static function (float $checked, float $pass, float $fail): bool {
    try {
        QcTraceabilityService::validateExactQuantities($checked, $pass, $fail);
        return true;
    } catch (\Throwable) {
        return false;
    }
};
$assert($validQuantities(10, 4, 4), 'explicit pass/fail within checked is valid');
$assert($validQuantities(10, 10, 0), 'fully passed explicit inspection is valid');
$assert($validQuantities(10, 0, 0), 'unclassified remainder is not invented into a pass result by the validator');
$assert(!$validQuantities(0, 0, 0), 'zero checked quantity is rejected for exact inspections');
$assert(!$validQuantities(10, -1, 0), 'negative pass quantity is rejected');
$assert(!$validQuantities(10, 6, 5), 'pass plus fail exceeding checked is rejected');

$formOld = ['production_entry_id' => 11, 'organization_id' => 5, 'production_plan_id' => 21, 'checked_qty' => '10'];
$context = QcTraceabilityService::resolveFormContext($formOld, []);
$assert($context['old'] === $formOld && $context['explicit_entry_invalid'] === false,
    'no explicit navigation preserves rejected-input state');
$context = QcTraceabilityService::resolveFormContext($formOld, ['production_entry_id' => 11]);
$assert($context['old'] === $formOld, 'same-entry navigation preserves rejected-input state');
$context = QcTraceabilityService::resolveFormContext($formOld, ['production_entry_id' => 12]);
$assert($context['old'] === [] && $context['explicit_entry_invalid'] === false,
    'different explicit entry drops previous-attempt state');
$context = QcTraceabilityService::resolveFormContext($formOld, ['production_entry_id' => 'abc']);
$assert($context['explicit_entry_invalid'] === true && $context['old'] === ['production_entry_id' => 'abc'],
    'malformed explicit entry is flagged and retained raw for fail-closed submission');
$context = QcTraceabilityService::resolveFormContext($formOld, ['production_entry_id' => '05']);
$assert($context['explicit_entry_invalid'] === true,
    'non-canonical explicit entry reference is invalid, never normalized into a valid identity');
$context = QcTraceabilityService::resolveFormContext($formOld, ['organization_id' => 6]);
$assert(!isset($context['old']['organization_id']) && ($context['old']['production_entry_id'] ?? null) === 11,
    'organization switch drops organization-bound state while keeping the entry for fail-closed resolution');

$qcAddView = (string)file_get_contents(dirname(__DIR__) . '/Views/add.php');
$failedPos = strpos($qcAddView, 'if (!empty($linked_context_failed))');
$firstFormPos = strpos($qcAddView, '<form');
$assert($failedPos !== false && $firstFormPos !== false && $failedPos < $firstFormPos,
    'failed linked context renders no usable QC form');
$assert(!str_contains($qcAddView, "(int)(\$old['production_entry_id']"),
    'linked entry hidden field is no longer lossy-cast');

$processingSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProcessingOperationService.php');
$assert(str_contains($processingSource, 'production_entry_id IS NULL'),
    'contextual QC progress writer never selects exact-linked records for overwrite');

$entryDetailController = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$assert(str_contains($entryDetailController, "'can_open_qc'"),
    'entry detail derives QC-open visibility from the existing leader-view authority');
$entryDetailView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$assert(str_contains($entryDetailView, '/apps/manufacturing/qc-entries/add?production_entry_id='),
    'entry detail links to the canonical exact-entry QC creation destination');

$qcRoutes = (string)file_get_contents(dirname(__DIR__) . '/routes.php');
$assert(str_contains($qcRoutes, "'/apps/manufacturing/qc-entries/add'"),
    'canonical QC add route is registered for exact-entry navigation');

foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require dirname(__DIR__) . '/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $assert(trim((string)($labels['qc_entries.plan_reference_invalid'] ?? '')) !== '',
        $locale . ' qc locale defines the invalid-reference label');
}

// --- OH-MFG-QC-EXACT-RECORDING-01 correction: raw quantity + strict context ---
$exactQuantities = static function (mixed $checked, mixed $pass, mixed $fail): ?array {
    try {
        return QcTraceabilityService::validateExactQuantities($checked, $pass, $fail);
    } catch (\Throwable) {
        return null;
    }
};
$assert($exactQuantities('12abc', '0', '0') === null, 'malformed checked quantity cannot coerce to a valid number');
$assert($exactQuantities('10', '1.005', '0') === null, 'excess scale beyond DECIMAL(14,2) fails closed');
$assert($exactQuantities('999999999999.99', '0', '0') === ['999999999999.99', '0.00', '0.00'],
    'maximum DECIMAL(14,2) quantity is accepted canonically');
$assert($exactQuantities('9999999999999.99', '0', '0') === null, 'whole-part overflow beyond DECIMAL(14,2) fails closed');
$assert($exactQuantities([1], '0', '0') === null, 'array quantity fails closed');
$assert($exactQuantities('', '0', '0') === null, 'omitted checked quantity fails closed');
$assert($exactQuantities('10', '', '') === ['10.00', '0.00', '0.00'],
    'omitted pass/fail keep unclassified-zero semantics without fabrication');
$assert($exactQuantities('10', '6', '5') === null, 'pass plus fail exceeding checked fails closed on raw values');
$assert($exactQuantities(10, 4, 4) === ['10.00', '4.00', '4.00'], 'integer raw quantities canonicalize');

$context = QcTraceabilityService::resolveFormContext($formOld, ['organization_id' => 'abc']);
$assert(($context['explicit_organization_invalid'] ?? null) === true && !isset($context['old']['organization_id']),
    'malformed explicit organization is flagged, never discarded into persisted derivation');
$context = QcTraceabilityService::resolveFormContext($formOld, ['organization_id' => '05']);
$assert(($context['explicit_organization_invalid'] ?? null) === true,
    'non-canonical explicit organization is invalid rather than normalized');

$assert(str_contains($recordingServiceSource, "validateExactQuantities(\n            \$input['checked_qty']"),
    'creation validates quantities from raw submitted input before lossy conversion (recording service)');
$assert(str_contains($controller, 'validateExactQuantities(') && str_contains($recordingServiceSource, 'validateExactQuantities('),
    'exact quantity validation covers both create (service) and update (controller)');
$assert(str_contains($controller, 'Explicit linked context contradicts the admitted execution chain'),
    'contradictory explicit identities fail closed in the add form');
$assert(str_contains($qcAddView, 'is_array($linked_entry ?? null)'),
    'linked form presents admitted Product/Plan as fixed context');

echo "IPM-040 contract probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
