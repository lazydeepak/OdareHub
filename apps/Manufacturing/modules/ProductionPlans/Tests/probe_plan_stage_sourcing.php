<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 5));
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/PartExecutionRouteResolver.php';

use Plugins\Products\Services\PartExecutionRouteResolver;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

// In-house product, no plan overrides: every stage in-house.
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'in_house', 'fulfillment_mode' => 'company_to_destination', 'requires_assembly' => 1, 'requires_processing' => 1, 'requires_ipm_qc' => 1],
    []
);
$assert(($r['stage_owners']['production'] ?? '') === 'in_house', 'in-house product defaults production=in_house');
$assert(($r['stage_owners']['processing'] ?? '') === 'in_house', 'in-house product with processing defaults processing=in_house');
$assert(($r['stage_owners']['dispatch'] ?? '') === 'in_house', 'in-house product defaults dispatch=in_house');
$assert(str_contains(PartExecutionRouteResolver::planStageSummary($r), 'production=in-house'), 'summary renders stage owners');

// In-house production, third-party processing (explicit override wins).
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'in_house', 'fulfillment_mode' => 'company_to_destination', 'requires_assembly' => 1, 'requires_processing' => 1, 'requires_ipm_qc' => 1],
    ['processing_by' => 'third_party']
);
$assert(($r['stage_owners']['production'] ?? '') === 'in_house' && ($r['stage_owners']['processing'] ?? '') === 'third_party' && ($r['stage_owners']['dispatch'] ?? '') === 'in_house', 'explicit third-party processing overrides only the processing stage');

// Third-party production via company: TP production, in-house processing/dispatch by default.
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'third_party', 'fulfillment_mode' => 'third_party_to_company_to_destination', 'requires_processing' => 1, 'requires_ipm_qc' => 1],
    []
);
$assert(($r['stage_owners']['production'] ?? '') === 'third_party', 'third-party product defaults production=third_party');
$assert(($r['stage_owners']['processing'] ?? '') === 'in_house', 'third-party via company defaults processing=in_house');
$assert(($r['stage_owners']['dispatch'] ?? '') === 'in_house', 'third-party via company defaults dispatch=in_house');

// Third-party direct: TP production + TP dispatch, no internal processing.
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'third_party', 'fulfillment_mode' => 'third_party_to_destination', 'requires_processing' => 1, 'requires_ipm_qc' => 1],
    []
);
$assert(($r['stage_owners']['production'] ?? '') === 'third_party' && ($r['stage_owners']['dispatch'] ?? '') === 'third_party', 'direct supplier route defaults production+dispatch=third_party');
$assert(($r['stage_owners']['processing'] ?? '') === 'none', 'direct supplier route has no internal processing stage by default');

// Explicit in-house production on a third-party product wins over the product default.
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'third_party', 'fulfillment_mode' => 'third_party_to_company_to_destination', 'requires_processing' => 0, 'requires_ipm_qc' => 0],
    ['production_by' => 'in_house', 'dispatch_by' => 'third_party']
);
$assert(($r['stage_owners']['production'] ?? '') === 'in_house' && ($r['stage_owners']['dispatch'] ?? '') === 'third_party', 'explicit in-house production + third-party dispatch overrides win');

// Invalid sourcing values fall back to product defaults.
$r = PartExecutionRouteResolver::resolvePlanRoute(
    ['supply_mode' => 'in_house', 'fulfillment_mode' => 'company_to_destination', 'requires_processing' => 0, 'requires_ipm_qc' => 0],
    ['production_by' => 'banana']
);
$assert(($r['stage_owners']['production'] ?? '') === 'in_house', 'invalid stage values are ignored (inherit)');

echo "\nPlan stage sourcing probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
