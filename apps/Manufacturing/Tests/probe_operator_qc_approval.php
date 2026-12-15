<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-OPERATOR-QC-APPROVAL-01.
 *
 * Exercises the actual pure confined-governance guard decision and the
 * presentation availability calculation (engine current-state derivation +
 * registry rules), then asserts the facade, shared-operation, route, and
 * view contracts. No database is contacted; authenticated governance
 * interaction and database-backed transitions remain deferred
 * qualification. The confined path must never target an unlinked
 * inspection, recording authority alone must not approve, and a
 * submit-only actor must not gain approve.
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
$decision = ProcessingOperationService::qcApprovalGuardDecision($entry, $processingScope, $productionScope, true, true, $planRow);
$check($decision['allowed'] === true, 'full intersection (capability, evidence, action, assignment) is allowed');

$deny = static function (?array $row, ?array $processing, ?array $production, bool $evidence, bool $action, string $reason, string $label, ?array $plan = null) use ($check, $planRow): void {
    $result = ProcessingOperationService::qcApprovalGuardDecision($row ?? [], $processing, $production, $evidence, $action, $plan ?? $planRow);
    $check($result['allowed'] === false && $result['reason'] === $reason, $label);
};
$deny($entry, ['part_ids' => [21], 'denied' => false, 'can_mutate' => false, 'qc_allowed' => true], $productionScope, true, true,
    'operator_qc_approval_unauthorized', 'read-only Processing profile cannot govern QC');
$deny($entry, ['part_ids' => [21], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => false], $productionScope, true, true,
    'operator_qc_approval_unauthorized', 'missing QC lane capability cannot govern QC (recording authority alone is insufficient)');
$deny($entry, $processingScope, ['machine_ids' => [3], 'part_ids' => [21], 'denied' => true, 'can_mutate' => true], true, true,
    'operator_qc_approval_unauthorized', 'denied production scope cannot govern QC');
$deny($entry, $processingScope, $productionScope, false, true,
    'operator_qc_approval_evidence_denied', 'missing QC evidence authority cannot govern QC');
$deny($entry, $processingScope, $productionScope, true, false,
    'operator_qc_approval_action_denied', 'missing action permission cannot govern QC (submit-only cannot approve)');
$row = $entry;
$row['product_id'] = 99;
$deny($row, $processingScope, $productionScope, true, true,
    'operator_qc_approval_product_not_assigned', 'Product outside Processing scope cannot govern QC');
$deny($row, ['part_ids' => [], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true], $productionScope, true, true,
    'operator_qc_approval_product_not_assigned', 'Product outside production scope cannot govern QC');
$noMachinePlan = $planRow;
$noMachinePlan['machine_id'] = 0;
$deny($entry, $processingScope, $productionScope, true, true,
    'operator_qc_approval_machine_not_assigned', 'missing current plan machine identity fails closed', $noMachinePlan);
$outOfScopePlan = $planRow;
$outOfScopePlan['machine_id'] = 8;
$deny($entry, $processingScope, $productionScope, true, true,
    'operator_qc_approval_machine_not_assigned', 'current plan machine outside assignment cannot govern QC even when the historical snapshot is assigned', $outOfScopePlan);
$deny($entry, $processingScope, $productionScope, true, true,
    'operator_qc_approval_machine_not_assigned', 'missing current plan evidence fails closed', []);
$snapshotRow = $entry;
$snapshotRow['planned_machine_id'] = 8;
$decision = ProcessingOperationService::qcApprovalGuardDecision($snapshotRow, $processingScope, $productionScope, true, true, $planRow);
$check($decision['allowed'] === true,
    'historical planned-machine snapshot outside scope does not override the current admitted plan machine');
$row = $entry;
$row['machine_id'] = 8;
$deny($row, $processingScope, $productionScope, true, true,
    'operator_qc_approval_machine_not_assigned', 'actual machine outside assignment cannot govern QC');
$decision = ProcessingOperationService::qcApprovalGuardDecision(
    $entry,
    ['part_ids' => [], 'denied' => false, 'can_mutate' => true, 'qc_allowed' => true],
    ['machine_ids' => [], 'part_ids' => [], 'denied' => false, 'can_mutate' => true],
    true,
    true,
    $planRow
);
$check($decision['allowed'] === true, 'explicit unrestricted assignment scopes keep their established meaning');
$row = $entry;
$row['status'] = 'Cancelled';
$decision = ProcessingOperationService::qcApprovalGuardDecision($row, $processingScope, $productionScope, true, true, $planRow);
$check($decision['allowed'] === true,
    'governance guard does not mechanically reuse the recording lifecycle predicate (engine owns QC eligibility)');

// --- Presentation availability (actual helper + engine derivation) ---
$allActions = ['submit' => true, 'approve' => true, 'reject' => true, 'reopen' => true, 'finalize' => true, 'cancel' => true];
$actionNames = static fn(array $governance): array => array_column($governance['actions'] ?? [], 'action');

$evidence = ['workflow_state' => 'submitted', 'approval_status' => 'Pending', 'qc_status' => 'Open', 'locked_at' => null];
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, true, $allActions, false, $planRow);
$check($actionNames($governance) === ['approve', 'reject', 'cancel'], 'submitted inspection offers approve/reject/cancel under full authorization');
$reject = null;
foreach ($governance['actions'] as $option) {
    if ($option['action'] === 'reject') {
        $reject = $option;
    }
}
$check(($reject['requires_reason'] ?? false) === true, 'reject presentation requires a reason');
$check($governance['locked'] === false, 'submitted inspection is not locked');

$submitOnly = ['submit' => true, 'approve' => false, 'reject' => false, 'reopen' => false, 'finalize' => false, 'cancel' => false];
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, true, $submitOnly, false, $planRow);
$check($actionNames($governance) === [], 'submit-only actor is offered no approve action on a submitted inspection');

$evidence = ['workflow_state' => 'reopened', 'approval_status' => 'Reopened', 'qc_status' => 'Approved', 'locked_at' => null];
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, true, $submitOnly, false, $planRow);
$check($actionNames($governance) === ['submit'], 'reopened inspection with stale legacy Approved status offers submit only (no stale approve/finalize)');

$evidence = ['workflow_state' => 'approved', 'approval_status' => 'Approved', 'qc_status' => 'Open', 'locked_at' => '2026-12-15 10:00:00'];
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, true, $allActions, true, $planRow);
$check($actionNames($governance) === ['reopen', 'finalize', 'unlock_override'], 'approved locked inspection offers reopen/finalize/unlock-override under full authorization');
$check($governance['locked'] === true, 'approved inspection reports locked state');
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, true, $allActions, false, $planRow);
$check(!in_array('unlock_override', $actionNames($governance), true), 'unlock override is hidden without its existing lock-override authority');

$evidence = ['workflow_state' => 'draft', 'approval_status' => 'Draft', 'qc_status' => 'Open', 'locked_at' => null];
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $entry, $processingScope, $productionScope, false, $allActions, false, $planRow);
$check($actionNames($governance) === [], 'without evidence authority no governance actions are presented');

$outOfScopeEntry = $entry;
$outOfScopeEntry['product_id'] = 99;
$governance = ProcessingOperationService::operatorQcApprovalActions($evidence, $outOfScopeEntry, $processingScope, $productionScope, true, $allActions, false, $planRow);
$check($actionNames($governance) === [], 'out-of-assignment entry presents no governance actions');

// --- Facade / shared-operation contracts ---
$processingSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProcessingOperationService.php');
$facadeStart = strpos($processingSource, 'function approveOperatorQcInspection');
$facadeSegment = $facadeStart === false ? '' : substr($processingSource, $facadeStart, 9000);
$check(str_contains($facadeSegment, 'operator_qc_approval_unlinked'),
    'facade rejects inspections without persisted exact linkage');
$check(str_contains($facadeSegment, "['qc_entries.leader.view']"),
    'facade requires independent QC evidence authority');
$check(str_contains($facadeSegment, 'qcApprovalRegistryPermission'),
    'facade resolves the requested action registry permission');
$check(str_contains($facadeSegment, 'canOverrideLock'),
    'facade enforces the existing lock-override contract for unlock_override');
$check(str_contains($facadeSegment, 'ProductOrganizationScope::resolve'),
    'facade proves persisted organization membership before delegation');
$check(str_contains($facadeSegment, 'QcEntryRecordingService::transitionQcInspection('),
    'facade delegates to the one shared governance operation');
$check(str_contains($facadeSegment, 'transitionQcInspection') && str_contains($facadeSegment, '$guard'),
    'facade supplies the locked-row guard to the shared operation');

$recordingServiceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php');
$check(str_contains($recordingServiceSource, 'Exact QC governance requires a linked ProductionEntry'),
    'shared operation refuses guarded governance of unlinked inspections');
$check(str_contains($recordingServiceSource, '$lockedPlan') && str_contains($recordingServiceSource, 'locked ProductionPlan does not match'),
    'shared operations lock and verify the current ProductionPlan before guard evaluation');

$productionSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($productionSource, 'operatorQcApprovalActions('),
    'confined projection attaches per-inspection governance availability');
$check(str_contains($productionSource, 'pe.planned_machine_id'),
    'recorded-entry projection carries planned machine identity for the guard');

// --- Route / view contracts ---
$routes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$check(str_contains($routes, "\$router->post('/u/production/qc/approval-action'"),
    'confined QC approval POST is registered through the Shell operator mechanism');
$check(str_contains($routes, 'approveOperatorQcInspection($_POST'),
    'confined route delegates to the Manufacturing facade');
$check(str_contains($routes, 'operator_qc_approval_action_denied') && str_contains($routes, 'qc_approval.invalid'),
    'confined feedback distinguishes denied from invalid outcomes');

$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, '/production/qc/approval-action'),
    'evidence cell posts governance actions to the confined route');
$check(str_contains($view, "name=\"qc_entry_id\"") && str_contains($view, "name=\"production_entry_id\""),
    'governance forms carry exact QC and entry identities');
$check(str_contains($view, '<details') && str_contains($view, 'qc_approval.governance'),
    'governance controls use a compact disclosure inside the evidence cell');
$check(str_contains($view, 'qc_governance') && str_contains($view, 'workflow_state'),
    'evidence cell distinguishes lifecycle, workflow, approval, and lock presentation');
$check(str_contains($view, "name=\"reason\" required"),
    'reason-required actions collect a mandatory reason in the form');

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'operator_qc_approval_old') && str_contains($composer, "'qc_approval_old'"),
    'failed confined governance input is restored for the exact inspection only');

// --- Locale resources ---
$approvalKeys = [
    'operator.production.qc_approval.governance',
    'operator.production.qc_approval.workflow',
    'operator.production.qc_approval.approval',
    'operator.production.qc_approval.locked',
    'operator.production.qc_approval.unlocked',
    'operator.production.qc_approval.reason',
    'operator.production.qc_approval.note',
    'operator.production.qc_approval.action.submit',
    'operator.production.qc_approval.action.approve',
    'operator.production.qc_approval.action.reject',
    'operator.production.qc_approval.action.reopen',
    'operator.production.qc_approval.action.finalize',
    'operator.production.qc_approval.action.cancel',
    'operator.production.qc_approval.action.unlock_override',
    'operator.production.qc_approval.applied',
    'operator.production.qc_approval.denied',
    'operator.production.qc_approval.invalid',
    'operator.production.qc_approval.failed',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($approvalKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' qc approval locale defines every governance label');
}

echo sprintf("Operator QC approval: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
