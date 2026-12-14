<?php
declare(strict_types=1);

/**
 * Database-free probe for disposition and shift-handover authority (C1-C3).
 *
 * Exercises the pure quantity and summary helpers, then asserts schema,
 * service, and handoff-stage boundaries. No database is booted.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionDispositionService.php';

use Plugins\ProductionEntries\Services\ProductionDispositionService;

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

// --- Disposition vocabulary ---
$check(ProductionDispositionService::normalizeDisposition(' Rework ') === 'rework', 'rework is normalized');
$check(ProductionDispositionService::normalizeDisposition('scrap') === 'scrap', 'scrap is accepted');
$check(ProductionDispositionService::normalizeDisposition('yield') === null, 'unknown disposition is rejected');
$check(ProductionDispositionService::normalizeDisposition(['scrap']) === null, 'non-string disposition is rejected');

// --- Exact decimal quantities ---
$check(ProductionDispositionService::quantityUnits('12.5') === 125000, 'decimal is parsed exactly');
$check(ProductionDispositionService::quantityUnits('12.5000') === 125000, 'trailing zeros are equivalent');
$check(ProductionDispositionService::quantityUnits('0.0001') === 1, 'smallest unit is preserved');
$check(ProductionDispositionService::quantityUnits('01') === null, 'leading zeros are rejected');
$check(ProductionDispositionService::quantityUnits('-1') === null, 'negative quantity is rejected');
$check(ProductionDispositionService::quantityUnits('1.23456') === null, 'more than four decimals is rejected');
$check(ProductionDispositionService::quantityUnits('9999999999.9998') === 99999999999998, 'near-maximum column quantity is exact');
$check(ProductionDispositionService::quantityUnits('9999999999.9999') === ProductionDispositionService::MAX_QUANTITY_UNITS, 'maximum column quantity parses');
$check(ProductionDispositionService::quantityUnits('10000000000.0000') === 100000000000000, 'the general parser still supports values above the column bound');
$check(ProductionDispositionService::quantityUnits('999999999999.99') === 9999999999999900, 'the maximum DECIMAL(14,2) rejected quantity parses exactly');
$check(ProductionDispositionService::quantityUnits(str_repeat('9', 400)) === null, 'oversized numeric strings are rejected without overflow');
$check(ProductionDispositionService::submittedQuantityUnits('0.0001') === 1, 'the smallest submitted quantity is accepted');
$check(ProductionDispositionService::submittedQuantityUnits('9999999999.9999') === ProductionDispositionService::MAX_QUANTITY_UNITS, 'the submitted boundary accepts the column maximum');
$check(ProductionDispositionService::submittedQuantityUnits('10000000000.0000') === null, 'the submitted boundary rejects above DECIMAL(14,4)');
$check(ProductionDispositionService::submittedQuantityUnits('999999999999.99') === null, 'a large aggregate is not a valid submitted quantity');
$check(ProductionDispositionService::submittedQuantityUnits(str_repeat('9', 400)) === null, 'oversized submitted quantities are rejected without overflow');
$check(ProductionDispositionService::submittedQuantityUnits('0') === null, 'zero is not a positive submitted quantity');
$check(ProductionDispositionService::formatUnits(ProductionDispositionService::MAX_QUANTITY_UNITS) === '9999999999.9999', 'maximum column quantity round-trips exactly');
$check(ProductionDispositionService::formatUnits(9999999999999900) === '999999999999.9900', 'aggregate quantities round-trip exactly');
$check(ProductionDispositionService::formatUnits(1) === '0.0001', 'smallest unit round-trips exactly');
$overflowOutcome = ProductionDispositionService::record(1, null, str_repeat('9', 400), 'scrap', 'reason', '', 7, null);
$check(($overflowOutcome['state'] ?? '') === 'rejected', 'out-of-range submitted quantity reaches the existing invalid outcome');
$check(ProductionDispositionService::formatUnits(125000) === '12.5000', 'formatting is exact');

// --- Pure summary ---
$summary = ProductionDispositionService::summarize(
    ['rejected_qty' => '10.0000'],
    [
        ['quantity' => '4.0000', 'disposition' => 'rework'],
        ['quantity' => '6.0000', 'disposition' => 'scrap'],
    ]
);
$check($summary['state'] === 'recorded', 'recorded dispositions are summarized');
$check($summary['disposed_quantity'] === '10.0000' && $summary['remaining_quantity'] === '0.0000', 'disposed and remaining quantities are exact');
$check($summary['rework_quantity'] === '4.0000' && $summary['scrap_quantity'] === '6.0000', 'disposition split is preserved');
$check($summary['over_disposed'] === false, 'fully disposed is not over-disposed');
$check($summary['semantics'] === 'quantity_evidence_only', 'summary is labelled quantity evidence only');
foreach (['yield', 'defect_rate', 'quality_score', 'efficiency'] as $forbidden) {
    $check(!array_key_exists($forbidden, $summary), $forbidden . ' is not derived');
}

$over = ProductionDispositionService::summarize(['rejected_qty' => '5'], [['quantity' => '6', 'disposition' => 'scrap']]);
$check($over['over_disposed'] === true && $over['remaining_quantity'] === '0.0000', 'over-disposition is disclosed without a negative remainder');
$check(ProductionDispositionService::summarize(['rejected_qty' => '5'], [])['state'] === 'unrecorded', 'absent dispositions are unrecorded');
$check(ProductionDispositionService::summarize(['rejected_qty' => '1'], [['quantity' => '1', 'disposition' => 'other']])['unknown_quantity'] === '1.0000', 'unknown rows are counted separately');

// --- Schema contract ---
$migration = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/migrations/004_production_dispositions.sql');
$check(str_contains($migration, 'CREATE TABLE IF NOT EXISTS production_dispositions'), 'dispositions have an owned table');
$check(str_contains($migration, 'organization_id INT NULL') && str_contains($migration, 'quantity DECIMAL(14,4)'), 'dispositions are organization-owned exact quantities');
foreach (['fk_production_dispositions_entry', 'fk_production_dispositions_organization', 'fk_production_dispositions_qc', 'fk_production_dispositions_user'] as $fk) {
    $check(str_contains($migration, $fk), $fk . ' is declared');
}
$check(!preg_match('/^\s*(?:UPDATE|DELETE)\b/mi', $migration), 'the migration rewrites no existing evidence');

// --- Service contract ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionDispositionService.php');
$check(str_contains($service, 'WHERE id=? AND organization_id=?') && str_contains($service, 'production_entry_id=? AND organization_id=?'), 'reads require persisted organization ownership');
$check(str_contains($service, 'FOR UPDATE'), 'rejected quantity is locked before recording');
$check(str_contains($service, '$alreadyUnits + $quantityUnits > $rejectedUnits'), 'dispositions are bounded by the rejected quantity');
$check(str_contains($service, 'WHERE id=? AND production_entry_id=?'), 'QC links must be exact');
$check(str_contains($service, 'begin(') && str_contains($service, 'commit(') && str_contains($service, 'rollback('), 'recording is transactional');
$check(!str_contains($service, 'UPDATE production_dispositions') && !str_contains($service, 'DELETE FROM production_dispositions'), 'disposition evidence is append-only');

// --- Handover stage reuses the existing ledger ---
$handoff = (string)file_get_contents($root . '/apps/Manufacturing/Services/HandoffBoardService.php');
$check(str_contains($handoff, "STAGE_SHIFT_HANDOVER = 'shift_handover'"), 'shift handover is an explicit handoff stage');
$check(str_contains($handoff, 'Shift Handover'), 'shift handover has an SLA entry');
$tracking = (string)file_get_contents($root . '/plugins/Base/migrations/003_handoff_tracking.sql');
$check(str_contains($tracking, 'stage VARCHAR(50)'), 'the existing handoff ledger accepts the stage without a new table');

// --- Recording surface contract ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/routes.php');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$view = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$manifest = (string)file_get_contents($root . '/apps/Manufacturing/manifest.json');

$check(str_contains($routes, '/production-entries/disposition'), 'a disposition recording route exists');
$check(str_contains($routes, "AclPolicy::can('manufacturing.disposition.record'"), 'the route requires the explicit disposition permission');
$check(str_contains($manifest, '"manufacturing.disposition.record"'), 'the permission is owner-declared in the app manifest');
$check(str_contains($controller, 'recordDisposition(') && str_contains($controller, 'canRecordDisposition('), 'the controller records only under the permission');
$check(str_contains($controller, 'resolveMonitoringContext'), 'the controller reuses persisted organization admission');
$check(str_contains($view, '/production-entries/disposition') && str_contains($view, "t('production_entries.disposition.title')"), 'the edit view renders the disposition surface');
$check(!preg_match('/(?:yield|defect_rate|quality_score)/i', $view), 'the view derives no quality metrics');
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $check(isset($labels['production_entries.disposition.title'])
        && isset($labels['production_entries.disposition.kind.rework'])
        && trim((string)($labels['production_entries.disposition.description'] ?? '')) !== '',
        $locale . ' disposition labels are owner-scoped and populated');
}

echo sprintf("Disposition and handover: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
