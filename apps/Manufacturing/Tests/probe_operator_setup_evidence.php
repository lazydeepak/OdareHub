<?php
declare(strict_types=1);

/**
 * Source-contract probe for OH-IPM-OPERATOR-SETUP-EVIDENCE-01.
 *
 * Verifies the confined operator setup evidence display:
 * - ProductionOperationService prepares setup_evidence via the projection service.
 * - Operator view renders prepared values (no independent JSON decoding).
 * - Shell locale keys present for all three languages.
 * - No independent DB queries or snapshot interpretation in the view.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) { $passed++; echo "PASS: {$label}\n"; return; }
    $failed++;
    echo "FAIL: {$label}\n";
};

$serviceSrc = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$viewSrc = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');

// --- 1. Service uses projection service ---
$check(str_contains($serviceSrc, 'ProductionEntrySetupEvidenceProjection'),
    'service references projection service');
$check(str_contains($serviceSrc, 'ProductionEntrySetupEvidenceProjection::fromPlan'),
    'service calls fromPlan for each queue row');
$check(str_contains($serviceSrc, 'setup_evidence'),
    'service prepares setup_evidence field on queue rows');
$check(str_contains($serviceSrc, 'setup_evidence_reason'),
    'service prepares setup_evidence_reason field');

// --- 2. Service does not independently decode snapshots ---
$check(!str_contains($serviceSrc, 'json_decode'),
    'service does not independently decode snapshots (projection handles it)');

// --- 3. View renders prepared values only ---
$check(str_contains($viewSrc, 'setup_evidence'),
    'operator view references setup_evidence');
$check(!str_contains($viewSrc, 'json_decode'),
    'operator view does not decode JSON (Shell is consumer only)');
$check(!str_contains($viewSrc, 'ipm_engineering_snapshot'),
    'operator view does not reference raw snapshot (no independent interpretation)');

// --- 4. Shell locale keys present ---
$locales = ['en', 'ja', 'ne'];
$keys = [
    'operator.production.setup_evidence.title',
    'operator.production.setup_evidence.note',
    'operator.production.setup_evidence.plan',
    'operator.production.setup_evidence.revision',
    'operator.production.setup_evidence.cavity',
    'operator.production.setup_evidence.cycle',
    'operator.production.setup_evidence.shot',
    'operator.production.setup_evidence.clamp',
    'operator.production.setup_evidence.runner',
    'operator.production.setup_evidence.changeover',
];
foreach ($locales as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => !array_key_exists($key, $labels)));
    $check($missing === [], $locale . ' Shell locale defines all operator setup evidence keys');
}

// --- 5. Descriptive disclaimer present ---
$check(str_contains($viewSrc, 'setup_evidence.note'),
    'operator view includes descriptive-semantics note');

// --- 7. Authorization: membership check before setup evidence ---
$check(str_contains($serviceSrc, 'membershipProven'),
    'service checks membership before preparing setup evidence');

// --- 8. Raw snapshot fields stripped from outward payload ---
$check(str_contains($serviceSrc, "unset(\$row[\$rawField])"),
    'service strips raw IPM snapshot fields from queue payload');

// --- 6. No new routes or mutations ---
$routesSrc = (string)file_get_contents($root . '/apps/Shell/routes.php');
$check(!str_contains($routesSrc, 'setup-evidence') && !str_contains($routesSrc, 'setup_evidence'),
    'no new operator routes for setup evidence');

echo sprintf("Operator setup evidence probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
