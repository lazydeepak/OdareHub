<?php

declare(strict_types=1);

/**
 * Behavioral probe for OH-IPM-SETUP-EVIDENCE-01 (closeout).
 *
 * Tests the ProductionEntrySetupEvidenceProjection service against
 * canonical writer output, malformed values, identity mismatches,
 * missing/zero distinction, and operator admission parity.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/EntityRegistry.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionMutationException.php';
require_once $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';
require_once $root . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService as Admission;
use Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection as Proj;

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

// Build canonical writer output via buildPinnedFields
$context = new OrganizationMembershipContext(1, 3, 'test-fingerprint');
$canonicalRevision = [
    'revision_id' => 42,
    'mold_id' => 7,
    'organization_id' => 3,
    'product_id' => 15,
    'revision_no' => 3,
    'status' => 'released',
    'released_at' => '2026-12-01 10:00:00',
    'released_by_user_id' => 1,
    'cavity_count' => 4,
    'effective_cavity_count' => 3,
    'cycle_time_sec' => '28.50',
    'min_shot_g_required' => '45.20',
    'part_weight_g' => '12.34',
    'runner_sprue_weight_g' => '3.21',
    'min_clamp_ton_required' => '120.00',
    'runner_type' => 'cold',
    'mold_width_mm' => '300.00',
    'mold_height_mm' => '200.00',
    'mold_thickness_mm' => '50.00',
    'mold_changeover_duration_sec' => '1800.00',
    'setup_duration_sec' => '600.00',
    'expected_process_loss_pct' => '2.5000',
];
$assumptions = ['yield_pct' => 95];
$calculation = \Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator::calculate(
    $canonicalRevision,
    '100',
    $assumptions,
    null
);

// Use buildPinnedFields directly
$pinned = Admission::buildPinnedFields($canonicalRevision, $context, $assumptions, $calculation);
$canonicalSnapshot = $pinned['ipm_engineering_snapshot'];
$canonicalContractVersion = $pinned['ipm_contract_version'];

// --- Test 1: Valid entry using canonical writer output ---
$entry = [
    'ipm_mold_revision_id' => 42,
    'ipm_mold_id' => 7,
    'production_plan_id' => 99,
    'product_id' => 15,
    'organization_id' => 3,
    'ipm_engineering_snapshot' => $canonicalSnapshot,
    'ipm_contract_version' => $canonicalContractVersion,
];
$r = Proj::fromEntry($entry);
$check($r['available'] === true, 'T1: canonical entry snapshot is available');
$check($r['reason'] === 'ok', 'T1: reason is ok');
$check($r['revision_id'] === 42, 'T1: revision_id matches');
$check($r['mold_id'] === 7, 'T1: mold_id matches');
$check($r['fields']['cavity_count'] === 4, 'T1: cavity_count correct');
$check($r['fields']['cycle_time_sec'] === '28.5000', 'T1: cycle_time_sec correct');
$check($r['fields']['min_shot_g_required'] === '45.2000', 'T1: min_shot_g_required correct');
$check($r['fields']['part_weight_g'] === '12.3400', 'T1: part_weight_g correct');
$check($r['fields']['runner_sprue_weight_g'] === '3.2100', 'T1: runner_sprue_weight_g correct');
$check($r['fields']['min_clamp_ton_required'] === '120.0000', 'T1: min_clamp_ton_required correct');
$check($r['fields']['runner_type'] === 'cold', 'T1: runner_type correct');
$check($r['fields']['mold_width_mm'] === '300.0000', 'T1: mold_width_mm correct');
$check($r['fields']['mold_height_mm'] === '200.0000', 'T1: mold_height_mm correct');
$check($r['fields']['mold_thickness_mm'] === '50.0000', 'T1: mold_thickness_mm correct');
$check($r['fields']['mold_changeover_duration_sec'] === '1800.0000', 'T1: changeover correct');
$check($r['fields']['setup_duration_sec'] === '600.0000', 'T1: setup duration correct');
$check($r['revision_no'] === 3, 'T1: revision_no (3) distinct from revision_id (42)');

// --- Test 2: Valid plan using canonical writer output ---
$plan = [
    'id' => 99,
    'mold_revision_id' => 42,
    'mold_id' => 7,
    'product_id' => 15,
    'organization_id' => 3,
    'ipm_engineering_snapshot' => $canonicalSnapshot,
    'ipm_contract_version' => $canonicalContractVersion,
];
$rp = Proj::fromPlan($plan);
$check($rp['available'] === true, 'T2: canonical plan snapshot is available');
$check($rp['reason'] === 'ok', 'T2: reason is ok');
$check($rp['fields']['cavity_count'] === 4, 'T2: cavity_count from plan');

// --- Test 3: Missing persisted revision ID ---
$noRevEntry = array_merge($entry, ['ipm_mold_revision_id' => 0]);
$rn = Proj::fromEntry($noRevEntry);
$check($rn['available'] === false, 'T3: missing revision ID → unavailable');
$check($rn['reason'] === 'unlinked', 'T3: reason is unlinked');

// --- Test 4: Missing persisted mold ID ---
$noMoldEntry = array_merge($entry, ['ipm_mold_id' => 0]);
$rnm = Proj::fromEntry($noMoldEntry);
$check($rnm['available'] === false, 'T4: missing persisted mold_id → unavailable');
$check($rnm['reason'] === 'unlinked', 'T4: reason is unlinked');

// --- Test 5: Missing persisted plan ID ---
$noPlanEntry = array_merge($entry, ['production_plan_id' => 0]);
$rnp = Proj::fromEntry($noPlanEntry);
$check($rnp['available'] === false, 'T5: missing plan_id → unavailable');

// --- Test 6: Missing persisted product ID ---
$noProdEntry = array_merge($entry, ['product_id' => 0]);
$rnp2 = Proj::fromEntry($noProdEntry);
$check($rnp2['available'] === false, 'T6: missing product_id → unavailable');

// --- Test 7: Missing persisted org ID ---
$noOrgEntry = array_merge($entry, ['organization_id' => 0]);
$rno = Proj::fromEntry($noOrgEntry);
$check($rno['available'] === false, 'T7: missing org_id → unavailable');

// --- Test 8: Missing snapshot ---
$noSnapEntry = array_merge($entry, ['ipm_engineering_snapshot' => '']);
$rn2 = Proj::fromEntry($noSnapEntry);
$check($rn2['available'] === false, 'T8: missing snapshot → unavailable');
$check($rn2['reason'] === 'missing_snapshot', 'T8: reason is missing_snapshot');

// --- Test 9: Malformed JSON ---
$badJsonEntry = array_merge($entry, ['ipm_engineering_snapshot' => '{invalid json']);
$rb = Proj::fromEntry($badJsonEntry);
$check($rb['available'] === false, 'T9: malformed JSON → unavailable');
$check($rb['reason'] === 'malformed_snapshot', 'T9: reason is malformed_snapshot');

// --- Test 10: Incomplete snapshot (no revision key) ---
$incompleteSnap = json_encode(['identity' => ['mold_revision_id' => 42]], JSON_THROW_ON_ERROR);
$incEntry = array_merge($entry, ['ipm_engineering_snapshot' => $incompleteSnap]);
$ri = Proj::fromEntry($incEntry);
$check($ri['available'] === false, 'T10: incomplete snapshot → unavailable');
$check($ri['reason'] === 'incomplete_snapshot', 'T10: reason is incomplete_snapshot');

// --- Test 11: Missing embedded identity ---
$missingIdentSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['mold_revision_id' => 42], // missing mold_id, product_id, org_id
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$miEntry = array_merge($entry, ['ipm_engineering_snapshot' => $missingIdentSnap]);
$rmi = Proj::fromEntry($miEntry);
$check($rmi['available'] === false, 'T11: missing embedded identity → unavailable');
$check($rmi['reason'] === 'incomplete_snapshot', 'T11: reason is incomplete_snapshot');

// --- Test 12: Embedded identity mismatch (revision ID) ---
$mismatchSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 999, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchSnap]);
$rmm = Proj::fromEntry($mmEntry);
$check($rmm['available'] === false, 'T12: embedded revision mismatch → unavailable');
$check($rmm['reason'] === 'identity_mismatch', 'T12: reason is identity_mismatch');

// --- Test 13: Embedded identity mismatch (mold ID) ---
$mismatchMoldSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 999, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry2 = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchMoldSnap]);
$rmm2 = Proj::fromEntry($mmEntry2);
$check($rmm2['available'] === false, 'T13: embedded mold mismatch → unavailable');
$check($rmm2['reason'] === 'identity_mismatch', 'T13: reason is identity_mismatch');

// --- Test 14: Embedded identity mismatch (product ID) ---
$mismatchProdSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 999, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mpEntry = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchProdSnap]);
$rmp = Proj::fromEntry($mpEntry);
$check($rmp['available'] === false, 'T14: embedded product mismatch → unavailable');

// --- Test 15: Embedded identity mismatch (org ID) ---
$mismatchOrgSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 999, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$moEntry = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchOrgSnap]);
$rmo = Proj::fromEntry($moEntry);
$check($rmo['available'] === false, 'T15: embedded org mismatch → unavailable');

// --- Test 16: Empty contract version ---
$emptyContractSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
], JSON_THROW_ON_ERROR);
$ecEntry = array_merge($entry, ['ipm_engineering_snapshot' => $emptyContractSnap, 'ipm_contract_version' => '']);
$rec = Proj::fromEntry($ecEntry);
$check($rec['available'] === false, 'T16: empty contract version → unavailable');
$check($rec['reason'] === 'unsupported_contract', 'T16: reason is unsupported_contract');

// --- Test 17: Unsupported persisted contract version conceals supported snapshot ---
$hiddenUnsupportedSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$huEntry = array_merge($entry, [
    'ipm_engineering_snapshot' => $hiddenUnsupportedSnap,
    'ipm_contract_version' => 'ipm-999-v9',
]);
$rhu = Proj::fromEntry($huEntry);
$check($rhu['available'] === false, 'T17: unsupported persisted contract → unavailable');

// --- Test 18: Unsupported snapshot contract version ---
$badContractSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-999-v9',
], JSON_THROW_ON_ERROR);
$bcEntry = array_merge($entry, ['ipm_engineering_snapshot' => $badContractSnap]);
$rbc = Proj::fromEntry($bcEntry);
$check($rbc['available'] === false, 'T18: unsupported snapshot contract → unavailable');

// --- Test 19: Missing vs zero (cavity_count = 0) ---
$zeroCavityRevision = $canonicalRevision;
$zeroCavityRevision['cavity_count'] = 0;
$zeroSnap = json_encode([
    'revision' => $zeroCavityRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$zeroEntry = array_merge($entry, ['ipm_engineering_snapshot' => $zeroSnap]);
$rz = Proj::fromEntry($zeroEntry);
$check($rz['available'] === true, 'T19: zero cavity is still available');
$check($rz['fields']['cavity_count'] === 0, 'T19: zero cavity preserved as 0 (not null)');

// --- Test 20: Missing value (cavity_count = null) ---
$nullCavityRevision = $canonicalRevision;
$nullCavityRevision['cavity_count'] = null;
$nullSnap = json_encode([
    'revision' => $nullCavityRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$nullEntry = array_merge($entry, ['ipm_engineering_snapshot' => $nullSnap]);
$rn = Proj::fromEntry($nullEntry);
$check($rn['available'] === true, 'T20: null cavity still available');
$check($rn['fields']['cavity_count'] === null, 'T20: null cavity preserved as null (not 0)');

// --- Test 21: Negative decimal string rejected ---
$negRevision = $canonicalRevision;
$negRevision['cycle_time_sec'] = '-5.00';
$negSnap = json_encode([
    'revision' => $negRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$negEntry = array_merge($entry, ['ipm_engineering_snapshot' => $negSnap]);
$rneg = Proj::fromEntry($negEntry);
$check($rneg['available'] === true, 'T21: negative decimal snapshot still available');
$check($rneg['fields']['cycle_time_sec'] === null, 'T21: negative cycle_time → null');

// --- Test 22: Negative numeric value rejected ---
$negNumRevision = $canonicalRevision;
$negNumRevision['min_clamp_ton_required'] = -10.5;
$negNumSnap = json_encode([
    'revision' => $negNumRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$negNumEntry = array_merge($entry, ['ipm_engineering_snapshot' => $negNumSnap]);
$rnegn = Proj::fromEntry($negNumEntry);
$check($rnegn['fields']['min_clamp_ton_required'] === null, 'T22: negative numeric clamp → null');

// --- Test 23: Malformed field values ---
$malformedRevision = $canonicalRevision;
$malformedRevision['cavity_count'] = 'abc';
$malformedRevision['cycle_time_sec'] = true;
$malformedRevision['runner_type'] = ['array'];
$malformedSnap = json_encode([
    'revision' => $malformedRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry = array_merge($entry, ['ipm_engineering_snapshot' => $malformedSnap]);
$rmm = Proj::fromEntry($mmEntry);
$check($rmm['available'] === true, 'T23: malformed fields still available (snapshot valid)');
$check($rmm['fields']['cavity_count'] === null, 'T23: string cavity → null');
$check($rmm['fields']['cycle_time_sec'] === null, 'T23: bool cycle_time → null');
$check($rmm['fields']['runner_type'] === null, 'T23: array runner_type → null');

// --- Test 24: Unlinked entry ---
$unlinkedEntry = [
    'ipm_mold_revision_id' => 0,
    'ipm_engineering_snapshot' => '',
    'production_plan_id' => 0,
];
$ru = Proj::fromEntry($unlinkedEntry);
$check($ru['available'] === false, 'T24: unlinked entry → unavailable');
$check($ru['reason'] === 'unlinked', 'T24: reason is unlinked');
$check($ru['fields'] === [], 'T24: no fields disclosed');

// --- Test 25: No master data fallback (no DB calls) ---
$reflection = new \ReflectionClass(Proj::class);
$src = file_get_contents($reflection->getFileName());
$check(!str_contains($src, 'DB::') && !str_contains($src, 'App\\Core\\DB'), 'T25: projection performs no database queries');

// --- Test 26: Plan projection parity ---
$rp2 = Proj::fromPlan($plan);
$check($rp2['available'] === true, 'T26: plan projection available');
$check($rp2['persisted_plan_id'] === 99, 'T26: plan_id preserved');
$check($rp2['fields']['cavity_count'] === 4, 'T26: plan cavity_count correct');

// --- Test 27: Plan identity mismatch ---
$mismatchPlan = array_merge($plan, ['mold_revision_id' => 999]);
$rmp = Proj::fromPlan($mismatchPlan);
$check($rmp['available'] === false, 'T27: plan revision mismatch → unavailable');

// --- Test 28: Malformed nested values ---
$malformedSnap2 = json_encode([
    'revision' => array_merge($canonicalRevision, ['cycle_time_sec' => ['nested' => 'array']]),
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry2 = array_merge($entry, ['ipm_engineering_snapshot' => $malformedSnap2]);
$rmm2 = Proj::fromEntry($mmEntry2);
$check($rmm2['available'] === true, 'T28: malformed field still available (snapshot valid)');
$check($rmm2['fields']['cycle_time_sec'] === null, 'T28: array in decimal → null');

// --- Test 29: Revision number vs revision ID distinction ---
$check($r['revision_no'] === 3, 'T29: revision_no (3) distinct from revision_id (42)');
$check($r['revision_id'] === 42, 'T29: revision_id (42) distinct from revision_no (3)');

echo sprintf("Behavioral probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
