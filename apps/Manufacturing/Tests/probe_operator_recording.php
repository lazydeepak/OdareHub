<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-OPERATOR-RECORDING-01.
 *
 * Exercises the pure operator-assignment guard decision and facade
 * fail-closed pre-checks, then asserts the extraction contract: one
 * transaction owner, locked-plan guard before derivation/fingerprint,
 * fixed planned machine, confined Shell route, and gated form rendering.
 * No database is contacted; authenticated browser recording remains
 * deferred qualification.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/ProductionOperationService.php';

use Apps\Manufacturing\Services\ProductionOperationService;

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

// --- Pure assignment guard decision (actual function) ---
$scope = ['machine_ids' => [3, 4], 'part_ids' => [21], 'denied' => false, 'can_mutate' => true];
$plan = ['machine_id' => 3, 'product_id' => 21];
$decision = ProductionOperationService::recordingGuardDecision($plan, $scope);
$check($decision['allowed'] === true, 'assigned machine and Product with mutation authority is allowed');
$decision = ProductionOperationService::recordingGuardDecision(['machine_id' => 9, 'product_id' => 21], $scope);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_recording_machine_not_assigned',
    'unassigned machine is denied even when the planned machine is assigned');
$decision = ProductionOperationService::recordingGuardDecision(['machine_id' => 3, 'product_id' => 22], $scope);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_recording_product_not_assigned',
    'unassigned Product is denied');
$decision = ProductionOperationService::recordingGuardDecision($plan, ['machine_ids' => [], 'part_ids' => [], 'denied' => false, 'can_mutate' => true]);
$check($decision['allowed'] === true, 'empty assignment scope keeps its existing unrestricted meaning');
$decision = ProductionOperationService::recordingGuardDecision($plan, ['machine_ids' => [3], 'part_ids' => [21], 'denied' => false, 'can_mutate' => false]);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_recording_unauthorized',
    'read-only profile cannot record');
$decision = ProductionOperationService::recordingGuardDecision($plan, ['machine_ids' => [3], 'part_ids' => [21], 'denied' => true, 'can_mutate' => true]);
$check($decision['allowed'] === false, 'denied assignment scope cannot record');
$decision = ProductionOperationService::recordingGuardDecision($plan, null);
$check($decision['allowed'] === false, 'missing scope evidence fails closed');

// --- Facade fail-closed pre-checks (no database reached) ---
$threw = static function (callable $call): ?string {
    try {
        $call();
    } catch (\Throwable $e) {
        return $e->getMessage();
    }

    return null;
};
$check($threw(static fn() => ProductionOperationService::recordOperatorProductionEntry(['production_plan_id' => 'abc'], null)) === 'operator_recording_invalid_plan',
    'malformed plan identity is rejected before any authority or persistence work');
$check($threw(static fn() => ProductionOperationService::recordOperatorProductionEntry(['production_plan_id' => 5], null)) === 'operator_recording_unauthorized',
    'missing operator scope is denied before membership or persistence work');

// --- Recording-service ordering contracts ---
$recording = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php');
$deriveMachinePos = strpos($recording, "\$data['machine_id'] = (int)(\$plan['machine_id'] ?? 0);");
$fingerprintPos = strpos($recording, '::fingerprint(');
$guardPos = strpos($recording, '$planGuard($plan);');
$check($deriveMachinePos !== false && $fingerprintPos !== false && $deriveMachinePos < $fingerprintPos,
    'fixed planned machine is derived from the locked plan before fingerprinting');
$check($guardPos !== false && $fingerprintPos !== false && $guardPos < $fingerprintPos,
    'operator assignment guard runs on the locked plan before fingerprinting and persistence');
$check(str_contains($recording, 'function recordLinkedEntry(')
    && str_contains($recording, 'bool $fixedPlannedMachine = false'),
    'one reusable linked-recording operation exists with the bounded machine mode');
$check(str_contains($recording, '$retryOpen = false'),
    'duplicate-recovery retry transaction terminates on every path');
$check(!str_contains($recording, 'header(') && !str_contains($recording, '$_SESSION'),
    'recording service owns no HTTP, session, flash or redirect behaviour');
$check(str_contains($recording, "status' => \$data['status']") || str_contains($recording, "'status' => \$data['status']"),
    'entry status remains server-controlled data, not a submitted selection');

// --- Admin controller delegation contracts ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(str_contains($controller, 'ProductionEntryRecordingService::recordLinkedEntry($input, $data)'),
    'administrative linked creation delegates to the shared recording operation');
$check(str_contains($recording, 'begin_transaction()'),
    'linked transaction ownership moved to the recording service');
$check(str_contains($controller, 'ProductionEntryRecordingService::syncLedgerForEntry'),
    'generic ledger sync delegates to the one authoritative implementation');

// --- Operator facade contracts ---
$operation = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($operation, 'function recordOperatorProductionEntry('), 'operator recording facade exists in the operator authority owner');
$check(str_contains($operation, 'ProductOrganizationScope::resolve'),
    'facade resolves organization membership through the existing authority');
$check(str_contains($operation, "'status' => 'Draft'"), 'operator recording fixes the existing Draft status semantics');
$check(str_contains($operation, '::isRecordablePlan($row)'),
    'queue presentation reuses the shared recordable-plan predicate');
$check(str_contains($operation, "'can_record'"), 'queue rows carry explicit recording eligibility');

// --- Shell route confinement contracts ---
$routes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$routeStart = strpos($routes, "post('/u/production/plan/record'");
$routeEnd = strpos($routes, "get('/u/processing'", $routeStart === false ? 0 : $routeStart);
$routeSegment = ($routeStart !== false && $routeEnd !== false && $routeEnd > $routeStart)
    ? substr($routes, $routeStart, $routeEnd - $routeStart)
    : '';
$check($routeSegment !== '', 'confined record route is registered');
$check(str_contains($routeSegment, 'recordOperatorProductionEntry'),
    'confined handler invokes the operator recording facade');
$check(str_contains($routeSegment, 'normalizeOperatorRedirect'),
    'confined handler resolves destinations through the wrapper redirect normalizer');
$check(str_contains($routeSegment, 'requireCsrf'),
    'confined handler retains CSRF protection');
$check(!str_contains($routeSegment, '/production-entries'),
    'confined handler never redirects to administrative entry destinations');

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'operator_production_old'),
    'rejected recording input is restored through the existing session lifecycle only');

// --- View contracts ---
$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, "planRow['can_record']"), 'recording form renders only for recordable rows');
$check(str_contains($view, 'name="submission_identity"'), 'recording form carries the existing submission identity');
$check(str_contains($view, 'operator.production.record.submit'), 'recording form uses localized submission labelling');
$formStart = strpos($view, '/production/plan/record');
$formSegment = $formStart === false ? '' : substr($view, $formStart, 2200);
$check($formSegment !== '' && !str_contains($formSegment, 'name="machine_id"') && !str_contains($formSegment, 'name="product_id"'),
    'operator form offers no machine/Product selection (planned identity is authoritative)');
$check(!str_contains($view, '/apps/manufacturing/production-plans'),
    'operator production view never escapes to administrative destinations');

// --- Transaction initialization (bounded correction) ---
$ensurePos = strpos($recording, 'AuditLogService::ensureSchema()');
$beginPos = strpos($recording, 'begin_transaction()');
$check($ensurePos !== false && $beginPos !== false && $ensurePos < $beginPos,
    'audit schema initialization precedes the recording transaction (no DDL inside it)');
$check(str_contains($controller, 'Production entry was recorded, but a follow-up step failed'),
    'admin feedback distinguishes a committed entry from follow-up failure');
$check(!str_contains($controller, "'Create failed: ' . \$outcome['post_commit_error']"),
    'committed entries are never reported as failed creations');
$check(str_contains($controller, "\$outcome['ledger_posted']"),
    'admin ledger feedback reflects actual ledger insertion, not table availability');

// --- Recorded-entry visibility contracts (OH-MFG-EXECUTION-QC-01) ---
$check(substr_count($operation, 'pe.production_plan_id = ?') >= 2,
    'recorded entries and status summary bind the exact plan identity');
$check(str_contains($operation, 'pe.organization_id = ?'),
    'recorded entries bind the admitted persisted organization');
$check(str_contains($operation, "pe.status = 'Posted'"),
    'posted achievement sums only Posted entries');
$check(str_contains($operation, 'QcTraceabilityService::entries'),
    'QC evidence reuses the exact-link read model');
$check(str_contains($operation, "AclPolicy::canAny(['qc_entries.leader.view']"),
    'QC evidence requires its independent leader-view authorization');
$check(str_contains($operation, "'recorded_entries_state'"),
    'operator focus carries the recorded-entries admission state');
$check(str_contains($composer, "'recorded_entries'") && str_contains($composer, "'recorded_entries_state'"),
    'composer forwards recorded-entry visibility to the confined view');
$check(str_contains($view, 'operator.production.recorded.title')
    && str_contains($view, 'operator.production.recorded.qc_none'),
    'operator view presents recorded entries and QC evidence states');
$check(str_contains($view, 'name="qc_plan_id"')
    && str_contains($view, 'operator.qc.recording_for_plan')
    && str_contains($view, "(int)(\$production['qc_plan_id'] ?? 0) > 0"),
    'operator view propagates validated QC-plan context into the exact-entry recording form (QC linkage slice; server revalidates)');

// --- Entry-level scope correction (OH-MFG-ENTRY-LIFECYCLE-01) ---
$check(substr_count($operation, 'pe.product_id = ?') >= 1 && str_contains($operation, '$entryScopeSql'),
    'recorded rows and summary share the entry-level Product parity predicate');
$check(str_contains($operation, 'pe.machine_id IN ({$machinePlaceholders})'),
    'actual-machine assignment scope is enforced per entry, not only per plan');
$check(substr_count($operation, '{$entryScopeSql}') === 2,
    'identical entry-scope predicates bind both the preview rows and the status summary');
$check(str_contains($operation, "'denied'"),
    'admission denial is distinguished from evidence retrieval failure');
$check(str_contains($view, 'operator.production.recorded.preview_note'),
    'preview limit is labeled against the complete status summary');
$check(str_contains($view, 'operator.production.recorded.denied'),
    'denied recorded-entry state is presented distinctly');

// --- Locale resources ---
$keys = [
    'operator.production.record.date',
    'operator.production.record.shift',
    'operator.production.record.produced',
    'operator.production.record.rejected',
    'operator.production.record.notes',
    'operator.production.record.submit',
    'operator.production.flash.recorded',
    'operator.production.flash.record_replayed',
    'operator.production.error.recording',
    'operator.production.error.recording_partial',
    'operator.production.recorded.title',
    'operator.production.recorded.empty',
    'operator.production.recorded.unavailable',
    'operator.production.recorded.posted_good',
    'operator.production.recorded.posted_incomplete',
    'operator.production.recorded.date',
    'operator.production.recorded.shift',
    'operator.production.recorded.good',
    'operator.production.recorded.qc',
    'operator.production.recorded.qc_none',
    'operator.production.recorded.qc_unavailable',
    'operator.production.recorded.qc_read_model_unavailable',
    'operator.production.recorded.qc_approved',
    'operator.production.recorded.qc_not_final',
    'operator.production.recorded.qc_incomplete',
    'operator.production.recorded.preview_note',
    'operator.production.recorded.denied',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' shell locale defines every recording label');
}

echo sprintf("Operator recording: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
