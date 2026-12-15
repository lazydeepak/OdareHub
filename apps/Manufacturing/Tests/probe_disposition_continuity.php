<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-DISPOSITION-CONTINUITY-01.
 *
 * Exercises the pure confined-disposition guard decision and facade
 * fail-closed pre-checks, then asserts the shared-operation contract:
 * locked-entry guard, QC parity, complete-summary source, confined route,
 * and gated form. No database is contacted; authenticated recording
 * remains deferred qualification.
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

// --- Pure disposition guard decision (actual function) ---
$scope = ['machine_ids' => [3], 'part_ids' => [21], 'denied' => false, 'can_mutate' => true];
$locked = ['id' => 51, 'organization_id' => 5, 'production_plan_id' => 11, 'product_id' => 21, 'machine_id' => 3, 'planned_machine_id' => 3, 'status' => 'Posted'];
$planRow = ['id' => 11, 'organization_id' => 5, 'product_id' => 21, 'machine_id' => 3];
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, true, $planRow);
$check($decision['allowed'] === true, 'capable assigned actor is allowed');
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, false, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_capability_denied',
    'missing dedicated disposition capability is denied first');
$decision = ProductionOperationService::dispositionGuardDecision($locked, null, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_unauthorized',
    'missing production scope fails closed');
$decision = ProductionOperationService::dispositionGuardDecision(
    $locked,
    ['machine_ids' => [3], 'part_ids' => [21], 'denied' => false, 'can_mutate' => false],
    true,
    $planRow
);
$check($decision['allowed'] === false, 'read-only production profile cannot record dispositions');
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, true, null);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_plan_not_admitted',
    'missing associated plan is denied (snapshot alone never admits)');
$mismatchPlan = $planRow;
$mismatchPlan['organization_id'] = 6;
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, true, $mismatchPlan);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_plan_not_admitted',
    'plan organization contradicting the entry is denied');
$mismatchPlan = $planRow;
$mismatchPlan['product_id'] = 22;
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, true, $mismatchPlan);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_plan_not_admitted',
    'plan Product contradicting the entry is denied');
$row = $locked;
$row['product_id'] = 22;
$planRow22 = $planRow;
$planRow22['product_id'] = 22;
$decision = ProductionOperationService::dispositionGuardDecision($row, $scope, true, $planRow22);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_product_not_assigned',
    'Product outside production assignment is denied (parity-consistent row)');
$row = $locked;
$row['machine_id'] = 9;
$decision = ProductionOperationService::dispositionGuardDecision($row, $scope, true, $planRow);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_machine_not_assigned',
    'actual machine outside assignment is denied');
$mismatchPlan = $planRow;
$mismatchPlan['machine_id'] = 9;
$decision = ProductionOperationService::dispositionGuardDecision($locked, $scope, true, $mismatchPlan);
$check($decision['allowed'] === false && $decision['reason'] === 'operator_disposition_machine_not_assigned',
    'admitted plan machine outside assignment is denied');
$decision = ProductionOperationService::dispositionGuardDecision(
    $locked,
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
$check($threw(static fn() => ProductionOperationService::recordOperatorDisposition(['production_entry_id' => 'abc'], null)) === 'operator_disposition_invalid_entry',
    'malformed entry identity is rejected before any authority or persistence work');
$check($threw(static fn() => ProductionOperationService::recordOperatorDisposition(['production_entry_id' => 5], null)) === 'operator_disposition_unauthorized',
    'missing operator authority is denied before capability, membership or persistence work');

// --- Disposition service transaction-time contracts ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionDispositionService.php');
$check(str_contains($service, '$lockedEntryGuard'),
    'disposition operation accepts a locked-entry guard at its transaction boundary');
$check(str_contains($service, 'product_id, machine_id, planned_machine_id, production_plan_id, status')
    || str_contains($service, 'planned_machine_id'),
    'locked entry projection carries assignment-relevant identity');
$check(str_contains($service, 'qc_entry_not_exactly_linked'),
    'optional QC reference retains its exact-link rejection contract');
$check(str_contains($service, "(int)(\$qc['product_id'] ?? 0) !== (int)(\$entry['product_id'] ?? 0)"),
    'optional QC reference enforces Product parity with the locked entry');
$check(str_contains($service, 'function summarizeComplete(')
    && str_contains($service, 'GROUP BY disposition'),
    'complete summary aggregates authoritative rows instead of the truncated preview list');
$check(str_contains($service, 'rejected_quantity_unavailable'),
    'missing rejected quantity is unavailable evidence, never silent zero');
$check(!str_contains($service, 'stock_ledger_entries'),
    'disposition recording creates no inventory movements');

// --- Facade / route / view contracts ---
$operation = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($operation, "AclPolicy::can('manufacturing.disposition.record'"),
    'facade enforces the dedicated disposition capability');
$check(str_contains($operation, 'ProductionDispositionService::record('),
    'facade delegates to the one authoritative append-only operation');
$check(str_contains($operation, "'can_disposition'"),
    'recorded-entry projection carries disposition eligibility');
$check(str_contains($operation, 'summarizeComplete('),
    'projection uses the complete summary, not the truncated list');

$routes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$routeStart = strpos($routes, "post('/u/production/disposition/record'");
$routeEnd = strpos($routes, "get('/u/processing'", $routeStart === false ? 0 : $routeStart);
$routeSegment = ($routeStart !== false && $routeEnd !== false && $routeEnd > $routeStart)
    ? substr($routes, $routeStart, $routeEnd - $routeStart)
    : '';
$check($routeSegment !== '' && str_contains($routeSegment, 'recordOperatorDisposition'),
    'confined disposition route invokes the operator facade');
$check(str_contains($routeSegment, 'normalizeOperatorRedirect') && str_contains($routeSegment, 'requireCsrf'),
    'confined disposition route retains CSRF and wrapper-confined destinations');
$check(!str_contains($routeSegment, '/apps/manufacturing/production-entries'),
    'confined disposition handler never redirects to administrative destinations');

$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');
$check(str_contains($composer, 'operator_disposition_old'),
    'rejected disposition input restores through the existing session lifecycle only');

$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($view, "recordedEntry['can_disposition']"),
    'disposition form renders only for disposition-eligible entries');
$check(str_contains($view, 'operator.production.disposition.remaining'),
    'remaining undispositioned quantity is presented from the complete summary');
$formStart = strpos($view, '/production/disposition/record');
$formSegment = $formStart === false ? '' : substr($view, $formStart, 2400);
$check($formSegment !== '' && !str_contains($formSegment, 'name="machine_id"') && !str_contains($formSegment, 'name="product_id"'),
    'confined disposition form accepts no machine/Product selection');

// --- Complete-summary and preview integrity contracts ---
$check(str_contains($service, 'function recentForEntry(') && str_contains($service, 'ORDER BY decided_at DESC'),
    'recent preview query returns the latest records, not the oldest bounded slice');
$check(str_contains($service, 'disposition_evidence_unavailable'),
    'invalid aggregate evidence fails closed instead of becoming zero');
$check(str_contains($operation, 'recentForEntry('),
    'operator projection uses the bounded recent-record query');
$check(str_contains($operation, "AclPolicy::canAny(['qc_entries.leader.view']"),
    'optional QC references require independent evidence-read authority');

// --- Optional QC reference authorization (bounded completion) ---
$facadePos = strpos($operation, 'function recordOperatorDisposition');
$facadeSegment = $facadePos === false ? '' : substr($operation, $facadePos, 4200);
$check(str_contains($facadeSegment, "canAny(['qc_entries.leader.view']"),
    'facade requires independent QC evidence authority when a QC reference is supplied');
$check(str_contains($facadeSegment, 'operator_disposition_qc_not_authorized'),
    'unauthorized QC references are rejected with a distinct reason');
$check(str_contains($operation, "'qc_entry_id' => null"),
    'preview rows strip QC identifiers when evidence authority is absent');

$check(str_contains($service, 'PHP_INT_MAX - $units'),
    'complete-summary aggregation guards integer overflow into unavailable evidence');

// --- Locale resources ---
$keys = [
    'operator.production.disposition.disposed',
    'operator.production.disposition.remaining',
    'operator.production.disposition.unavailable',
    'operator.production.disposition.none',
    'operator.production.disposition.kind',
    'operator.production.disposition.kind.rework',
    'operator.production.disposition.kind.reject',
    'operator.production.disposition.kind.scrap',
    'operator.production.disposition.kind.unknown',
    'operator.production.disposition.quantity',
    'operator.production.disposition.reason',
    'operator.production.disposition.qc_reference',
    'operator.production.disposition.note',
    'operator.production.disposition.submit',
    'operator.production.flash.disposition_recorded',
    'operator.production.error.disposition_failed',
    'operator.production.error.disposition_exceeded',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' shell locale defines every disposition label');
}

echo sprintf("Disposition continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
