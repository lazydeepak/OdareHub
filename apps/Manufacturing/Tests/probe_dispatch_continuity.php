<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-DISPATCH-CONTINUITY-01.
 *
 * Exercises the actual pure dispatch-relationship admission helper
 * (contradictory populated references cannot be admitted as exact),
 * then asserts the bounded administrative corrections: strict identity
 * parsing, populated-link consistency on create/update, release-time
 * Product/link parity in DispatchWorkflow, and the released-governance
 * validation gate. No database is contacted; authenticated dispatch
 * interaction remains deferred qualification. This probe grants no
 * mutation authority and changes no release-quantity policy.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/ProcessingOperationService.php';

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

// --- Pure relationship admission (actual function) ---
$admitted = static fn(array $row, array $qcIds = [71], bool $qcAuthorized = true): bool =>
    ProductionOperationService::dispatchRelationshipAdmitted($row, 51, 11, 21, $qcIds, $qcAuthorized);

$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 11, 'qc_entry_id' => 71]) === true,
    'fully consistent populated references are admitted');
$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 11, 'qc_entry_id' => 99]) === false,
    'QC reference outside the admitted chain is contradictory and excluded');
$check($admitted(['product_id' => 21, 'production_entry_id' => 52, 'production_plan_id' => 11, 'qc_entry_id' => 71]) === false,
    'production reference contradicting an admitted QC chain is excluded');
$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 12, 'qc_entry_id' => 71]) === false,
    'plan reference contradicting the admitted plan is excluded');
$check($admitted(['product_id' => 22, 'production_entry_id' => 51, 'production_plan_id' => 11, 'qc_entry_id' => 71]) === false,
    'Product mismatch is excluded');
$check($admitted(['product_id' => 21, 'production_entry_id' => 0, 'production_plan_id' => 11, 'qc_entry_id' => 71]) === true,
    'QC-only exact anchor with agreeing plan is admitted');
$check($admitted(['product_id' => 21, 'production_entry_id' => 0, 'production_plan_id' => 12, 'qc_entry_id' => 71]) === false,
    'QC anchor with contradictory plan reference is excluded');
$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 0, 'qc_entry_id' => 0]) === true,
    'production-only exact anchor with absent optional references is admitted');
$check($admitted(['product_id' => 21, 'production_entry_id' => 0, 'production_plan_id' => 11, 'qc_entry_id' => 0]) === false,
    'plan-only contextual reference has no exact anchor and is excluded');
$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 11, 'qc_entry_id' => 71], [], false) === true,
    'without QC authority a populated QC reference admits only via the exact production link');
$check($admitted(['product_id' => 21, 'production_entry_id' => 0, 'production_plan_id' => 11, 'qc_entry_id' => 71], [], false) === false,
    'without QC authority a QC-only row cannot establish exactness');
$check($admitted(['product_id' => 21, 'production_entry_id' => 51, 'production_plan_id' => 11, 'qc_entry_id' => 71], [71, 72]) === true,
    'multiple admitted inspections of one entry remain legitimate anchors');
$check(ProductionOperationService::dispatchRelationshipAdmitted(['product_id' => 21, 'production_entry_id' => 51], 51, 0, 21, [], true) === true,
    'absent plan reference is not a contradiction when no plan is admitted');

// --- Projection filter contract ---
$productionSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$dispatchStart = strpos($productionSource, 'function exactDispatchEvidence');
$dispatchSegment = $dispatchStart === false ? '' : substr($productionSource, $dispatchStart, 5200);
$check(str_contains($dispatchSegment, 'dispatchRelationshipAdmitted('),
    'confined dispatch evidence post-filters every candidate through relationship admission');
$check(str_contains($dispatchSegment, 'd.production_plan_id'),
    'dispatch candidate rows carry the persisted plan reference for admission');

// --- Administrative bounded corrections (source contracts) ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php');
$check(str_contains($controller, 'function strictOptionalId') && str_contains($controller, 'Invalid record identifier.'),
    'admin dispatch identities use strict parsing instead of lossy coercion');
$check(str_contains($controller, "'daily_order_id' => self::strictOptionalId") && str_contains($controller, "'qc_entry_id' => self::strictOptionalId"),
    'sanitize rejects malformed linked identities instead of coercing them');
$check(str_contains($controller, 'function assertDispatchLinksConsistent'),
    'admin saves assert populated-link consistency');
$check(substr_count($controller, 'assertDispatchLinksConsistent($data)') >= 2,
    'link consistency is asserted on both create and update');
$check(str_contains($controller, 'countsAsReleased($targetStatus)')
    && str_contains($controller, 'DispatchWorkflow::transition($id, $targetStatus'),
    'released governance outcomes pass DispatchWorkflow release validation before persistence');
$check(str_contains($controller, 'DispatchWorkflow::recordTransition($id, is_array($preparedRelease'),
    'validated released governance records its lifecycle transition');

$workflow = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php');
$check(str_contains($workflow, 'function assertQcLinkParity') && str_contains($workflow, 'Linked QC entry belongs to a different product.'),
    'release validation rejects QC links belonging to another product');
$check(str_contains($workflow, 'Linked QC entry does not belong to the linked production entry.'),
    'release validation rejects QC links contradicting the linked production entry');
$check(str_contains($workflow, 'assertLinkedProductParity') && str_contains($workflow, 'Linked daily order belongs to a different product.'),
    'release validation rejects daily-order links belonging to another product');

// --- Confined exact dispatch context (source contracts) ---
$contextStart = strpos($productionSource, 'function dispatchExactContext');
$contextSegment = $contextStart === false ? '' : substr($productionSource, $contextStart, 18000);
$check(str_contains($contextSegment, 'normalizeOperatorId') && str_contains($contextSegment, "return \$empty('invalid')"),
    'exact context strictly parses identifiers and fails invalid without fallback');
$check(str_contains($contextSegment, "canAny(['dispatch_entries.leader.view']"),
    'exact context requires established dispatch visibility authority');
$check(str_contains($contextSegment, '$qcId > 0 && !$qcVisible'),
    'explicit QC context independently requires QC evidence authority');
$check(str_contains($contextSegment, 'ProductOrganizationScope::resolve'),
    'exact context proves persisted organization membership through the upstream chain');
$check(!str_contains($contextSegment, 'ensureSchema') && !str_contains($contextSegment, 'INSERT') && !str_contains($contextSegment, 'UPDATE dispatch_entries'),
    'exact context read performs no schema initialization or writes');

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'dispatchExactContext($exactInput') && str_contains($composer, '$rows = [];'),
    'dispatch workspace consumes exact context and suppresses the general window under exact navigation');
$check(str_contains($composer, "'exact_context' => \$exactContext"),
    'composer exposes the exact-context result to the existing dispatch view');

$dispatchView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/dispatch.php');
$check(str_contains($dispatchView, 'operator.dispatch.exact.title'),
    'existing dispatch workspace presents the linked-records section');
$check(str_contains($dispatchView, 'operator.dispatch.exact.back') && str_contains($dispatchView, '/production?production_plan_id='),
    'exact context offers a confined return to the production record');
$check(str_contains($dispatchView, 'completion_status') && str_contains($dispatchView, 'workflow_state') && str_contains($dispatchView, 'dispatch_status'),
    'exact rows keep business, governance, and completion states separate');

$productionView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($productionView, '/fulfillment?tab=dispatch&amp;dispatch_entry_id='),
    'handoff dispatch evidence links into the confined exact dispatch context');

foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach (['operator.dispatch.exact.title', 'operator.dispatch.exact.invalid', 'operator.dispatch.exact.denied', 'operator.dispatch.exact.unavailable', 'operator.dispatch.exact.none', 'operator.dispatch.exact.back', 'operator.dispatch.exact.clear'] as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' dispatch exact-context locale defines every label');
}

// --- Governance-authorization closeout contracts ---
$candidateStart = strpos($productionSource, 'function admitDispatchCandidate');
$candidateSegment = $candidateStart === false ? '' : substr($productionSource, $candidateStart, 5200);
$planFetchPos = strpos($candidateSegment, 'FROM production_plans WHERE id = ?');
$machineCondPos = strpos($candidateSegment, 'if ($machineIds !== [])');
$check($planFetchPos !== false && $machineCondPos !== false && $planFetchPos < $machineCondPos,
    'persisted plan is established before and independently of machine-scope restrictions');
$check(str_contains($candidateSegment, "'organization_id'] ?? 0) !== (int)(\$entry['organization_id']")
    && str_contains($candidateSegment, "'product_id'] ?? 0) !== \$productId"),
    'plan organization and Product parity are required');
$check(str_contains($candidateSegment, "'qc_exact' => \$qcExact"),
    'QC completeness is distinguished from exact QC attribution');
$check(str_contains($productionSource, 'function admitDispatchUpstreamContext'),
    'empty exact collections establish upstream context admission explicitly');
$check(str_contains($productionSource, "canAccessModule(\$user, 'dispatch')"),
    'dispatch module access is established independently of production access');
$check(str_contains($productionSource, 'dispatches_limited'),
    'bounded dispatch preview is disclosed in the projection');

$controllerSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php');
$approvalStart = strpos($controllerSource, 'function approvalAction');
$approvalSegment = $approvalStart === false ? '' : substr($controllerSource, $approvalStart, 14000);
$check(substr_count($approvalSegment, 'WorkflowTransitionEngine::validateTransition') >= 2,
    'reject and lifecycle governance branches enforce engine permission/state/reason validation');
$check(str_contains($approvalSegment, "['reopen']['permission']"),
    'unlock override enforces the reopen registry permission');
$check(str_contains($approvalSegment, 'begin_transaction') && str_contains($approvalSegment, 'auditWorkflowLifecycle'),
    'released governance mutation commits atomically and records its lifecycle audit');

$shellRoutes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$check(str_contains($shellRoutes, 'dispatchModuleAccessible($operatorRoute') && str_contains($shellRoutes, "['can_mutate']"),
    'legacy confined dispatch create enforces established mutation and module restrictions');

echo sprintf("Dispatch continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
