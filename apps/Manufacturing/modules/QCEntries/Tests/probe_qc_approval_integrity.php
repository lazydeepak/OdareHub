<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-APPROVAL-INTEGRITY-01.
 *
 * Exercises the actual registered entity workflow guard, row policy, and
 * governance registry rules, then asserts the approval controller, routes,
 * create/update bypass closures, and admin presentation contracts. No
 * database is contacted; authenticated governance interaction remains
 * deferred qualification.
 */

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/app/Core/EntityRegistry.php';
require_once $root . '/app/Core/EntityWorkflowGuard.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/EntityDefinition.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/QCEntryPolicies.php';
require_once $root . '/apps/Manufacturing/modules/Workflow/Services/WorkflowRegistry.php';

use App\Core\EntityContext;
use App\Core\EntityWorkflowGuard;
use Plugins\QCEntries\QCEntryPolicies;
use Plugins\Workflow\Services\WorkflowRegistry;

\Plugins\QCEntries\register_qc_entry_entity();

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

// --- Registered entity lifecycle (actual guard) ---
$guard = new EntityWorkflowGuard();
$check($guard->getAllowedTransitions('QCEntry', 'Draft') === ['Open', 'Cancelled'],
    'entity Draft permits Open and Cancelled');
$check($guard->getAllowedTransitions('QCEntry', 'Open') === ['Submitted', 'Cancelled'],
    'entity Open permits Submitted and Cancelled');
$check($guard->getAllowedTransitions('QCEntry', 'Submitted') === ['Approved', 'Rejected', 'Cancelled'],
    'entity Submitted permits Approved, Rejected and Cancelled');
$check($guard->getAllowedTransitions('QCEntry', 'Approved') === []
    && $guard->getAllowedTransitions('QCEntry', 'Cancelled') === [],
    'Approved and Cancelled are terminal in the entity lifecycle');
$check($guard->canTransition('QCEntry', 'Draft', 'Approved') === false,
    'entity lifecycle rejects skipping approval states directly');
$check($guard->canTransition('QCEntry', 'Open', 'Submitted') === true,
    'entity lifecycle permits Open to Submitted');

// --- Row edit policy (actual policy) ---
$context = EntityContext::fromUser(['id' => 1]);
$check(QCEntryPolicies::canEdit(['status' => 'Draft'], $context) === true, 'Draft rows remain editable');
$check(QCEntryPolicies::canEdit(['status' => 'Open'], $context) === true, 'Open rows remain editable');
$check(QCEntryPolicies::canEdit(['status' => 'Submitted'], $context) === true, 'Submitted rows remain editable pending governance');
$check(QCEntryPolicies::canEdit(['status' => 'Approved'], $context) === false, 'Approved rows are not editable');
$check(QCEntryPolicies::canEdit(['status' => 'Cancelled'], $context) === false, 'Cancelled rows are not editable');
$check(QCEntryPolicies::canEdit(['status' => 'Rejected'], $context) === true, 'Rejected rows remain correctable under the existing policy');

// --- Governance registry rules (actual definitions) ---
$definition = WorkflowRegistry::entity(WorkflowRegistry::ENTITY_QC_ENTRY);
$transitions = is_array($definition['transitions'] ?? null) ? $definition['transitions'] : [];
$check(($transitions['submit']['to'] ?? '') === 'submitted'
    && ($transitions['submit']['permission'] ?? '') === 'workflow.qc_entry.submit',
    'governance submit targets submitted under its own permission');
$check(($transitions['approve']['from'] ?? []) === ['submitted']
    && ($transitions['approve']['permission'] ?? '') === 'workflow.qc_entry.approve',
    'governance approve is restricted to submitted records under its own permission');
$check(($transitions['reject']['permission'] ?? '') === 'workflow.qc_entry.reject'
    && ($transitions['reject']['reason_required'] ?? false) === true,
    'governance reject has its own permission and mandatory reason');
$check(($transitions['finalize']['permission'] ?? '') === 'workflow.qc_entry.finalize'
    && ($transitions['cancel']['permission'] ?? '') === 'workflow.qc_entry.cancel',
    'governance finalize and cancel carry their established permissions');

// --- Controller / route contracts ---
$controller = (string)file_get_contents(dirname(__DIR__) . '/Controllers/QCEntriesController.php');
$approvalStart = strpos($controller, 'public static function approvalAction');
$approvalEnd = strpos($controller, 'private static function syncLedgerForEntry', $approvalStart === false ? 0 : $approvalStart);
$approval = ($approvalStart !== false && $approvalEnd !== false && $approvalEnd > $approvalStart)
    ? substr($controller, $approvalStart, $approvalEnd - $approvalStart)
    : '';
$recordingServiceSource = (string)file_get_contents(dirname(__DIR__) . '/Services/QcEntryRecordingService.php');
$check(str_contains($approval, 'QcEntryRecordingService::transitionQcInspection('),
    'approval action delegates to the shared governance operation');
$check(str_contains($recordingServiceSource, 'WorkflowTransitionEngine::transition('),
    'shared operation delegates to the authoritative governance engine');
$check(str_contains($recordingServiceSource, 'validateForApproval'),
    'approve/finalize apply the established governance validation');
$check(str_contains($recordingServiceSource, 'ProductOrganizationScope::resolve'),
    'exact-linked approval admits organization through the persisted chain');
$check(str_contains($recordingServiceSource, 'canOverrideLock'),
    'unlock override keeps its existing lock-authority and reason requirements');
$check(str_contains($recordingServiceSource, 'FOR UPDATE'),
    'transition locks the authoritative records before mutation');
$check(str_contains($controller, "in_array(\$data['status'], ['Draft', 'Open'], true)"),
    'creation cannot enter approval-sensitive initial states');
$check(str_contains($controller, 'Approval-sensitive status changes must use the governed approval actions'),
    'ordinary edit cannot produce approval-sensitive outcomes; governed actions own them');
$check(str_contains($controller, 'getAllowedTransitions'),
    'edit presentation consumes the registered entity workflow directly');

$routes = (string)file_get_contents(dirname(__DIR__) . '/routes.php');
foreach (['workflow.qc_entry.submit', 'workflow.qc_entry.approve', 'workflow.qc_entry.reject', 'workflow.qc_entry.reopen', 'workflow.qc_entry.finalize', 'workflow.qc_entry.cancel'] as $key) {
    $check(str_contains($routes, "'" . $key . "'"), 'approval route gate retains established key ' . $key);
}

$view = (string)file_get_contents(dirname(__DIR__) . '/Views/edit.php');
$check(str_contains($view, '<select class="input" name="status">'),
    'admin status is presented as applicable-state select, not free text');
$check(!str_contains($view, 'name="status" value='),
    'free-text status input is removed');
$check(str_contains($view, 'qc_entries.lifecycle_locked_notice'),
    'terminal records render the localized non-editable notice');

// --- Locale resources ---
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require dirname(__DIR__) . '/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $check(trim((string)($labels['qc_entries.lifecycle_status_label'] ?? '')) !== ''
        && trim((string)($labels['qc_entries.lifecycle_locked_notice'] ?? '')) !== '',
        $locale . ' qc locale defines every lifecycle label');
}

// --- Behavioral quality-state derivation (actual service helper) ---
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';
$qualityState = static fn(mixed $workflow, mixed $approval, mixed $status): string =>
    \Plugins\QCEntries\Services\QcTraceabilityService::qualityStateFor($workflow, $approval, $status);

// approve -> reopen -> resubmit -> approve, with a stale legacy Approved
// entity status present throughout: only the two governed approvals read
// as approved.
$journey = [
    ['approved', 'Approved', 'Approved', 'approved'],
    ['reopened', 'Reopened', 'Approved', 'not_final'],
    ['submitted', 'Pending', 'Approved', 'not_final'],
    ['approved', 'Approved', 'Approved', 'approved'],
    ['finalized', 'Approved', 'Open', 'approved'],
    ['rejected', 'Rejected', 'Approved', 'not_final'],
    ['cancelled', 'Cancelled', 'Approved', 'not_final'],
    ['draft', '', 'Approved', 'not_final'],
    ['some-unrecognized-state', '', 'Approved', 'not_final'],
    [null, 'Approved', 'Open', 'approved'],
    ['', 'Approved', 'Open', 'approved'],
    [null, 'Reopened', 'Approved', 'not_final'],
    [null, null, 'Approved', 'approved'],
    ['', '', 'Approved', 'approved'],
    [null, null, 'Open', 'not_final'],
    [[], 'Approved', 'Approved', 'not_final'],
];
foreach ($journey as $index => [$workflow, $approvalState, $legacyStatus, $expected]) {
    $check($qualityState($workflow, $approvalState, $legacyStatus) === $expected,
        'quality derivation case ' . ($index + 1) . ' (' . var_export($workflow, true) . '/' . $approvalState . '/' . $legacyStatus . ') is ' . $expected);
}

// --- Governed-evidence precedence + seam contracts (completion round) ---
$traceability = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php');
$workflowApprovedPos = strpos($traceability, "\\'approved\\', \\'finalized\\'");
$approvalStatusPos = strpos($traceability, "q.approval_status = \\'Approved\\'");
$legacyStatusPos = strpos($traceability, "q.status = \\'Approved\\'");
$check($workflowApprovedPos !== false && $approvalStatusPos !== false && $legacyStatusPos !== false
    && $workflowApprovedPos < $approvalStatusPos && $approvalStatusPos < $legacyStatusPos,
    'quality derivation precedence: governance signals before legacy status fallback');
$check(str_contains($traceability, "COALESCE(q.workflow_state, \\'\\') != \\'\\'"),
    'non-approved governance states block stale legacy approved signals');
$check(str_contains($recordingServiceSource, 'Exact QC governance requires a linked ProductionEntry'),
    'guarded seam invocation requires exact linkage (legacy branch unreachable)');
$check(str_contains($recordingServiceSource, "(int)(\$row['production_plan_id'] ?? 0) <= 0")
    && str_contains($recordingServiceSource, "(int)(\$link['production_plan_id'] ?? 0) !== (int)(\$row['production_plan_id'] ?? 0)"),
    'exact-linked governance requires positive persisted plan identity with QC-to-plan parity');
$check(str_contains($recordingServiceSource, 'NotificationService::ensureSchema'),
    'notification initialization precedes the governance transaction');
$check(str_contains($controller, "str_starts_with(\$candidate, '//')"),
    'administrative return destinations reject protocol-relative external URLs');

echo sprintf("QC approval integrity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
