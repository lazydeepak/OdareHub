<?php
declare(strict_types=1);

/**
 * Behavioral probe for OH-IPM-SETUP-EVIDENCE-01.
 *
 * Tests the ProductionEntrySetupEvidenceProjection service against
 * representative canonical writer output, malformed values, identity
 * mismatches, and missing/zero distinction.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';

use Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection as Proj;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) { $passed++; echo "PASS: {$label}\n"; return; }
    $failed++;
    echo "FAIL: {$label}\n";
};

// Build a canonical writer-style snapshot
$canonicalRevision = [
    'revision_id' => 42,
    'mold_id' => 7,
    'organization_id' => 3,
    'product_id' => 15,
    'revision_no' => 3,
    'status' => 'released',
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
    'released_at' => '2026-12-01 10:00:00',
    'released_by_user_id' => 1,
];
$canonicalSnapshot = json_encode([
    'revision' => $canonicalRevision,
    'identity' => [
        'organization_id' => 3,
        'mold_id' => 7,
        'mold_revision_id' => 42,
        'product_id' => 15,
        'revision_no' => 3,
    ],
    'release' => [
        'released_at' => '2026-12-01 10:00:00',
        'released_by_user_id' => 1,
    ],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);

// --- Test 1: Valid entry snapshot ---
$entry = [
    'ipm_mold_revision_id' => 42,
    'ipm_mold_id' => 7,
    'production_plan_id' => 99,
    'product_id' => 15,
    'organization_id' => 3,
    'ipm_engineering_snapshot' => $canonicalSnapshot,
    'ipm_contract_version' => 'ipm-036-v1',
];
$r = Proj::fromEntry($entry);
$check($r['available'] === true, 'T1: valid entry snapshot is available');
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

// --- Test 2: Valid plan snapshot ---
$plan = [
    'id' => 99,
    'mold_revision_id' => 42,
    'mold_id' => 7,
    'product_id' => 15,
    'organization_id' => 3,
    'ipm_engineering_snapshot' => $canonicalSnapshot,
    'ipm_contract_version' => 'ipm-036-v1',
];
$rp = Proj::fromPlan($plan);
$check($rp['available'] === true, 'T2: valid plan snapshot is available');
$check($rp['reason'] === 'ok', 'T2: reason is ok');
$check($rp['fields']['cavity_count'] === 4, 'T2: cavity_count from plan');

// --- Test 3: Identity mismatch (revision ID) ---
$mismatchEntry = array_merge($entry, ['ipm_mold_revision_id' => 99]);
$rm = Proj::fromEntry($mismatchEntry);
$check($rm['available'] === false, 'T3: mismatched revision ID → unavailable');
$check($rm['reason'] === 'identity_mismatch', 'T3: reason is identity_mismatch');
$check($rm['fields'] === [], 'T3: no fields disclosed on mismatch');

// --- Test 4: Missing persisted revision ID ---
$noRevEntry = array_merge($entry, ['ipm_mold_revision_id' => 0]);
$rn = Proj::fromEntry($noRevEntry);
$check($rn['available'] === false, 'T4: missing revision ID → unavailable');
$check($rn['reason'] === 'unlinked', 'T4: reason is unlinked');

// --- Test 5: Missing snapshot ---
$noSnapEntry = array_merge($entry, ['ipm_engineering_snapshot' => '']);
$rn2 = Proj::fromEntry($noSnapEntry);
$check($rn2['available'] === false, 'T5: missing snapshot → unavailable');
$check($rn2['reason'] === 'missing_snapshot', 'T5: reason is missing_snapshot');

// --- Test 6: Malformed JSON ---
$badJsonEntry = array_merge($entry, ['ipm_engineering_snapshot' => '{invalid json']);
$rb = Proj::fromEntry($badJsonEntry);
$check($rb['available'] === false, 'T6: malformed JSON → unavailable');
$check($rb['reason'] === 'malformed_snapshot', 'T6: reason is malformed_snapshot');

// --- Test 7: Incomplete snapshot (no revision key) ---
$incompleteSnap = json_encode(['identity' => ['mold_revision_id' => 42]], JSON_THROW_ON_ERROR);
$incEntry = array_merge($entry, ['ipm_engineering_snapshot' => $incompleteSnap]);
$ri = Proj::fromEntry($incEntry);
$check($ri['available'] === false, 'T7: incomplete snapshot → unavailable');
$check($ri['reason'] === 'incomplete_snapshot', 'T7: reason is incomplete_snapshot');

// --- Test 8: Unsupported contract version ---
$badContractSnap = json_encode(array_merge(json_decode($canonicalSnapshot, true), ['contract_version' => 'ipm-999-v9']), JSON_THROW_ON_ERROR);
$bcEntry = array_merge($entry, ['ipm_engineering_snapshot' => $badContractSnap]);
$rbc = Proj::fromEntry($bcEntry);
$check($rbc['available'] === false, 'T8: unsupported contract → unavailable');
$check($rbc['reason'] === 'unsupported_contract', 'T8: reason is unsupported_contract');

// --- Test 9: Missing vs zero (cavity_count = 0) ---
$zeroCavityRevision = $canonicalRevision;
$zeroCavityRevision['cavity_count'] = 0;
$zeroSnap = json_encode([
    'revision' => $zeroCavityRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$zeroEntry = array_merge($entry, ['ipm_engineering_snapshot' => $zeroSnap]);
$rz = Proj::fromEntry($zeroEntry);
$check($rz['available'] === true, 'T9: zero cavity is still available');
$check($rz['fields']['cavity_count'] === 0, 'T9: zero cavity preserved as 0 (not null)');

// --- Test 10: Missing value (cavity_count = null) ---
$nullCavityRevision = $canonicalRevision;
$nullCavityRevision['cavity_count'] = null;
$nullSnap = json_encode([
    'revision' => $nullCavityRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$nullEntry = array_merge($entry, ['ipm_engineering_snapshot' => $nullSnap]);
$rn = Proj::fromEntry($nullEntry);
$check($rn['available'] === true, 'T10: null cavity still available');
$check($rn['fields']['cavity_count'] === null, 'T10: null cavity preserved as null (not 0)');

// --- Test 11: Malformed field values ---
$malformedRevision = $canonicalRevision;
$malformedRevision['cavity_count'] = 'abc';
$malformedRevision['cycle_time_sec'] = true;
$malformedRevision['runner_type'] = ['array'];
$malformedRevision['min_clamp_ton_required'] = -5;
$malformedSnap = json_encode([
    'revision' => $malformedRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry = array_merge($entry, ['ipm_engineering_snapshot' => $malformedSnap]);
$rmm = Proj::fromEntry($mmEntry);
$check($rmm['available'] === true, 'T11: malformed fields still available (snapshot valid)');
$check($rmm['fields']['cavity_count'] === null, 'T11: string cavity → null');
$check($rmm['fields']['cycle_time_sec'] === null, 'T11: bool cycle_time → null');
$check($rmm['fields']['runner_type'] === null, 'T11: array runner_type → null');
$check($rmm['fields']['min_clamp_ton_required'] === null, 'T11: negative clamp → null');

// --- Test 12: Unlinked entry (no revision) ---
$unlinkedEntry = [
    'ipm_mold_revision_id' => 0,
    'ipm_engineering_snapshot' => '',
    'production_plan_id' => 0,
];
$ru = Proj::fromEntry($unlinkedEntry);
$check($ru['available'] === false, 'T12: unlinked entry → unavailable');
$check($ru['reason'] === 'unlinked', 'T12: reason is unlinked');
$check($ru['fields'] === [], 'T12: no fields disclosed');

// --- Test 13: Embedded identity mismatch (mold_id) ---
$mismatchMoldSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 999, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry2 = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchMoldSnap]);
$rmm2 = Proj::fromEntry($mmEntry2);
$check($rmm2['available'] === false, 'T13: embedded mold_id mismatch → unavailable');
$check($rmm2['reason'] === 'identity_mismatch', 'T13: reason is identity_mismatch');

// --- Test 14: Embedded identity mismatch (product_id) ---
$mismatchProdSnap = json_encode([
    'revision' => $canonicalRevision,
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 999, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mpEntry = array_merge($entry, ['ipm_engineering_snapshot' => $mismatchProdSnap]);
$rmp = Proj::fromEntry($mpEntry);
$check($rmp['available'] === false, 'T14: embedded product_id mismatch → unavailable');

// --- Test 15: Missing persisted mold_id not inferred from snapshot ---
$noMoldEntry = array_merge($entry, ['ipm_mold_id' => 0]);
$rnm = Proj::fromEntry($noMoldEntry);
$check($rnm['available'] === true, 'T15: missing persisted mold_id still available (revision present)');
$check($rnm['mold_id'] === null, 'T15: mold_id is null (not inferred from snapshot)');

// --- Test 16: No master data fallback ---
// Verify that the projection never reads from products or part_molds tables
$reflection = new \ReflectionClass(Proj::class);
$methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC | \ReflectionMethod::IS_PRIVATE | \ReflectionMethod::IS_STATIC);
$dbMethods = ['fetchOne', 'fetchAll', 'query', 'conn'];
$hasDbCall = false;
foreach ($methods as $m) {
    $src = file_get_contents($reflection->getFileName());
    foreach ($dbMethods as $dbMethod) {
        if (str_contains($src, "DB::{$dbMethod}") || str_contains($src, "App\\Core\\DB::{$dbMethod}")) {
            $hasDbCall = true;
        }
    }
}
$check(!$hasDbCall, 'T16: projection performs no database queries (no master-data fallback)');

// --- Test 17: Revision number vs revision ID distinction ---
$check($r['revision_no'] === 3, 'T17: revision_no (3) distinct from revision_id (42)');
$check($r['revision_id'] === 42, 'T17: revision_id (42) distinct from revision_no (3)');

// --- Test 18: Plan-based projection ---
$rp2 = Proj::fromPlan($plan);
$check($rp2['available'] === true, 'T18: plan projection available');
$check($rp2['persisted_plan_id'] === 99, 'T18: plan_id preserved');
$check($rp2['fields']['cavity_count'] === 4, 'T18: plan cavity_count correct');

// --- Test 19: Plan identity mismatch ---
$mismatchPlan = array_merge($plan, ['mold_revision_id' => 999]);
$rmp = Proj::fromPlan($mismatchPlan);
$check($rmp['available'] === false, 'T19: plan revision mismatch → unavailable');

// --- Test 20: Malformed nested values (array in decimal field) ---
$malformedSnap2 = json_encode([
    'revision' => array_merge($canonicalRevision, ['cycle_time_sec' => ['nested' => 'array']]),
    'identity' => ['organization_id' => 3, 'mold_id' => 7, 'mold_revision_id' => 42, 'product_id' => 15, 'revision_no' => 3],
    'contract_version' => 'ipm-036-v1',
], JSON_THROW_ON_ERROR);
$mmEntry2 = array_merge($entry, ['ipm_engineering_snapshot' => $malformedSnap2]);
$rmm2 = Proj::fromEntry($mmEntry2);
$check($rmm2['available'] === true, 'T20: malformed field still available (snapshot valid)');
$check($rmm2['fields']['cycle_time_sec'] === null, 'T20: array in decimal → null');

echo sprintf("Behavioral probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
