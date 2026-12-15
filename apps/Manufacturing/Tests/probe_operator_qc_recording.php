<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-OPERATOR-QC-RECORDING-01.
 *
 * Exercises the pure confined-QC guard decision and facade fail-closed
 * pre-checks, then asserts the shared-operation contract: audit
 * initialization before the transaction, locked-entry guard before
 * persistence, admitted-chain derivation, confined route, and gated form.
 * No database is contacted; authenticated recording remains deferred
 * qualification. Duplicate-submission limitation: QC has no durable
 * submission identity, so no replay protection is claimed.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/ProcessingOperationService.php';

use Apps\Manufacturing\Services\ProcessingOperationService;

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

// --- Pure guard decision (actual function) ---
$processingScope = ['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true];
$productionScope = ['machine_ids' => [3], 'part_ids' => [21], 'denied' => false, 'can_mutate' => true];
$entry = ['id' => 51, 'production_plan_id' => 11, 'organization_id' => 5, 'product_id' => 21, 'machine_id' => 3, 'planned_machine_id' => 3, 'status' => 'Open'];
$planRow = ['id' => 11, 'organization_id' => 5, 'product_id' => 21, 'machine_id' => 3];
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === true, 'assigned Product/machine with QC capability is allowed');
foreach (['Draft', 'Posted'] as $status) {
    $row = $entry;
    $row['status'] = $status;
    $check(ProcessingOperationService::qcRecordingGuardDecision($row, $processingScope, $productionScope, true, $planRow)['allowed'] === true,
        $status . ' entries follow the existing traceability admission eligibility');
}
$row = $entry;
$row['status'] = 'Cancelled';
$decision = ProcessingOperationService::qcRecordingGuardDecision($row, $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_cancelled',
    'cancelled execution is never eligible for new confined inspections');
$row = $entry;
$row['status'] = 'InProgress';
$decision = ProcessingOperationService::qcRecordingGuardDecision($row, $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_lifecycle_ineligible',
    'unknown lifecycle states are not eligible merely because they are not Cancelled');
$row = $entry;
unset($row['status']);
$decision = ProcessingOperationService::qcRecordingGuardDecision($row, $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_lifecycle_ineligible',
    'missing lifecycle identity fails closed');
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, $processingScope, $productionScope, false, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_evidence_denied',
    'missing independent evidence-read authority blocks recording');
$decision = ProcessingOperationService::qcRecordingGuardDecision(
    $entry,
    ['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => false],
    $productionScope,
    true,
    $planRow
);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_unauthorized',
    'QC capability denial blocks recording regardless of assignment');
$decision = ProcessingOperationService::qcRecordingGuardDecision(
    $entry,
    ['part_ids' => [21], 'denied' => false, 'can_mutate' => false, 'qc_allowed' => true],
    $productionScope,
    true,
    $planRow
);
$check($decision['allowed'] === false, 'read-only processing profile cannot record inspections');
$decision = ProcessingOperationService::qcRecordingGuardDecision(['product_id' => 22, 'machine_id' => 3, 'planned_machine_id' => 3, 'status' => 'Open'], $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_product_not_assigned',
    'Product outside QC assignment scope is denied');
$decision = ProcessingOperationService::qcRecordingGuardDecision(
    ['product_id' => 21, 'machine_id' => 3, 'planned_machine_id' => 3, 'status' => 'Open'],
    $processingScope,
    ['machine_ids' => [3], 'part_ids' => [99], 'denied' => false, 'can_mutate' => true],
    true,
    $planRow
);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_product_not_assigned',
    'Product outside production assignment scope is independently denied');
$decision = ProcessingOperationService::qcRecordingGuardDecision(['product_id' => 21, 'machine_id' => 9, 'planned_machine_id' => 3, 'status' => 'Open'], $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_machine_not_assigned',
    'actual machine outside production assignment scope is denied');
$decision = ProcessingOperationService::qcRecordingGuardDecision(['product_id' => 21, 'machine_id' => 3, 'planned_machine_id' => 9, 'status' => 'Open'], $processingScope, $productionScope, true, $planRow);
$check($decision['allowed'] === true,
    'historical planned-machine snapshot outside scope does not override the current admitted plan machine');
$outOfScopePlan = $planRow;
$outOfScopePlan['machine_id'] = 9;
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, $processingScope, $productionScope, true, $outOfScopePlan);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_machine_not_assigned',
    'current plan machine outside production assignment scope is denied even when the snapshot is assigned');
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, $processingScope, $productionScope, true);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_qc_recording_machine_not_assigned',
    'missing current plan evidence fails closed');
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, null, $productionScope, true, $planRow);
$check($decision['allowed'] === false, 'missing QC scope evidence fails closed');
$decision = ProcessingOperationService::qcRecordingGuardDecision($entry, $processingScope, null, true, $planRow);
$check($decision['allowed'] === false, 'missing production scope evidence fails closed');
$decision = ProcessingOperationService::qcRecordingGuardDecision(
    $entry,
    ['part_ids' => [], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true],
    ['machine_ids' => [], 'part_ids' => [], 'denied' => false, 'can_mutate' => true],
    true,
    $planRow
);
$check($decision['allowed'] === true, 'empty assignment scopes keep their unrestricted meaning');

// --- Facade fail-closed pre-checks (no database reached) ---
$threw = static function (callable $call): ?string {
    try {
        $call();
    } catch (\Throwable $e) {
        return $e->getMessage();
    }

    return null;
};
$check($threw(static fn() => ProcessingOperationService::recordOperatorQcInspection(['production_entry_id' => 'abc'], null)) === 'operator_qc_recording_invalid_entry',
    'malformed entry identity is rejected before any authority or persistence work');
$check($threw(static fn() => ProcessingOperationService::recordOperatorQcInspection(['production_entry_id' => 5], null)) === 'operator_qc_recording_unauthorized',
    'missing operator authority is denied before membership or persistence work');

// --- Recording-service ordering contracts ---
$recording = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php');
$ensurePos = strpos($recording, 'AuditLogService::ensureSchema()');
$workflowPos = strpos($recording, 'WorkflowGovernance::ensureSchema()');
$beginPos = strpos($recording, 'begin_transaction()');
$check($ensurePos !== false && $workflowPos !== false && $beginPos !== false && $ensurePos < $beginPos && $workflowPos < $beginPos,
    'workflow and audit initialization precede the transaction (no lazy DDL inside it)');
$guardPos = strpos($recording, '$entryGuard(');
$createPos = strpos($recording, 'QCEntryService::create(');
$check($guardPos !== false && $createPos !== false && $guardPos < $createPos,
    'entry guard runs on the locked row before persistence');
$check(str_contains($recording, "'product_id' => \$link['product_id']"),
    'inspection Product derives from the admitted chain, never from submitted values');
$check(str_contains($recording, 'function recordExactInspection('),
    'one shared exact-inspection operation exists');
$check(!str_contains($recording, 'header(') && !str_contains($recording, '$_SESSION'),
    'recording service owns no HTTP or session behaviour');

$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$check(str_contains($controller, 'QcEntryRecordingService::recordExactInspection('),
    'administrative exact creation delegates to the shared operation');
$check(str_contains($controller, 'QcEntryRecordingService::syncLedgerForEntry'),
    'generic ledger sync delegates to the one authoritative implementation');

$processing = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProcessingOperationService.php');
$check(str_contains($processing, "ProductOrganizationScope::resolve"),
    'confined facade resolves persisted organization membership');
$check(str_contains($processing, "'status' => 'Open'"),
    'confined inspection status is server-controlled existing Open semantics');

// --- Shell route confinement contracts ---
$routes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$routeStart = strpos($routes, "post('/u/production/qc/record'");
$routeEnd = strpos($routes, "get('/u/processing'", $routeStart === false ? 0 : $routeStart);
$routeSegment = ($routeStart !== false && $routeEnd !== false && $routeEnd > $routeStart)
    ? substr($routes, $routeStart, $routeEnd - $routeStart)
    : '';
$check($routeSegment !== '', 'confined QC record route is registered');
$check(str_contains($routeSegment, 'recordOperatorQcInspection'),
    'confined handler invokes the operator QC facade');
$check(str_contains($routeSegment, 'normalizeOperatorRedirect'),
    'confined handler resolves destinations through the wrapper normalizer');
$check(str_contains($routeSegment, 'requireCsrf'), 'confined handler retains CSRF protection');
$check(!str_contains($routeSegment, '/apps/manufacturing/qc-entries'),
    'confined handler never redirects to administrative QC destinations');

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'operator_qc_old'),
    'rejected QC input restores through the existing session lifecycle only');

// --- View contracts ---
$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, "recordedEntry['can_record_qc']"),
    'inspection form renders only for recordable entries');
$formStart = strpos($view, '/production/qc/record');
$formSegment = $formStart === false ? '' : substr($view, $formStart, 2600);
$check($formSegment !== '' && !str_contains($formSegment, 'name="machine_id"')
    && !str_contains($formSegment, 'name="product_id"') && !str_contains($formSegment, 'name="qc_plan_id"'),
    'confined inspection form accepts no machine/Product/plan selection');
$check(!str_contains($view, '/apps/manufacturing/qc-entries'),
    'operator production view never escapes to administrative QC destinations');

// --- Locked-chain admission contracts ---
$traceability = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php');
$check(str_contains($traceability, 'FOR UPDATE'),
    'traceability admission supports a bounded locking option for transaction-time use');
$check(str_contains($recording, 'self::resolveTraceabilityLink($data, null, true)'),
    'recording service admits through the locked execution chain');
$check(str_contains($recording, 'does not match the admitted execution chain'),
    'locked entry evidence is compared against the admitted chain before guard evaluation');
$check(str_contains($recording, "'checked_qty' => \$checkedText"),
    'canonical validated decimal texts reach persistence without floatround-tripping');

// --- Locale resources ---
$keys = [
    'operator.production.qc_record.type',
    'operator.production.qc_record.checked',
    'operator.production.qc_record.pass',
    'operator.production.qc_record.fail',
    'operator.production.qc_record.remarks',
    'operator.production.qc_record.submit',
    'operator.production.flash.qc_recorded',
    'operator.production.error.qc_recording',
    'operator.production.error.qc_recording_partial',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' shell locale defines every QC recording label');
}

echo sprintf("Operator QC recording: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
