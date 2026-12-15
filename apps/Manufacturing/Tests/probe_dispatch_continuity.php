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

echo sprintf("Dispatch continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
