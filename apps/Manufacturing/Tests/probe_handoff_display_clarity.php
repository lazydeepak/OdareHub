<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-TRACKING-CLARITY-01.
 *
 * Asserts that the admin and operator handoff displays label the existing
 * QC-to-dispatch indicator as quantity readiness and state that it neither
 * authorizes dispatch nor establishes QC approval, while reusing the
 * existing authorized quality state. Presentation-only: the views must not
 * query or mutate handoff tracking, and every new label must exist in
 * en/ja/ne. No database is contacted.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);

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

if (!defined('APP_NAME')) {
    define('APP_NAME', 'OdareHub');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '0.5.0');
}

$adminView = (string)file_get_contents($root . '/apps/Manufacturing/Views/handoffs/index.php');
$operatorView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');

// --- Admin display ---
$check(str_contains($adminView, "'qc_to_dispatch'")
    && str_contains($adminView, 'ops.cross_role_handoff.qc_quantity_readiness'),
    'admin board labels the QC stage as quantity readiness');
$check(str_contains($adminView, 'ops.cross_role_handoff.qc_quantity_readiness_note'),
    'admin board explains that the indicator is not dispatch authorization or QC approval');
$check(str_contains($adminView, "stage_label"),
    'admin board keeps the existing label for every other stage');
$check(!str_contains($adminView, 'DB::') && !str_contains($adminView, 'handoff_tracking'),
    'admin display change adds no query or tracking mutation');

// --- Operator display ---
$check(str_contains($operatorView, 'operator.production.handoff.qc_quantity_readiness'),
    'operator handoff labels the QC indicator as quantity readiness');
$check(str_contains($operatorView, 'operator.production.handoff.qc_quantity_readiness_note'),
    'operator handoff explains that the indicator is not dispatch authorization or QC approval');
$check(str_contains($operatorView, "\$handoffQcRow['quality_state']")
    && str_contains($operatorView, 'operator.production.handoff.quality_state'),
    'operator handoff reuses the existing authorized QC quality state');
$check(str_contains($operatorView, 'operator.production.handoff.note'),
    'the existing general tracking caveat remains visible');
$check(str_contains($operatorView, '$entryHandoff') && str_contains($operatorView, '$handoffQcRows'),
    'operator display still consumes the authorization-prepared handoff evidence');
$check(!str_contains($operatorView, 'exactTracking(') && !str_contains($operatorView, 'AclPolicy::'),
    'operator display adds no new authorization or tracking query');
$check(!str_contains($operatorView, 'UPDATE handoff_tracking')
    && !str_contains($operatorView, 'INSERT INTO handoff_tracking'),
    'operator display change does not mutate tracking');

// --- Localization coverage ---
foreach (['en', 'ja', 'ne'] as $locale) {
    $adminLabels = require $root . '/app/Locale/' . $locale . '.php';
    $adminLabels = is_array($adminLabels) ? $adminLabels : [];
    $check(trim((string)($adminLabels['ops.cross_role_handoff.qc_quantity_readiness'] ?? '')) !== ''
        && trim((string)($adminLabels['ops.cross_role_handoff.qc_quantity_readiness_note'] ?? '')) !== '',
        $locale . ' defines the admin QC quantity-readiness labels');

    $shellLabels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $shellLabels = is_array($shellLabels) ? $shellLabels : [];
    $check(trim((string)($shellLabels['operator.production.handoff.qc_quantity_readiness'] ?? '')) !== ''
        && trim((string)($shellLabels['operator.production.handoff.qc_quantity_readiness_note'] ?? '')) !== ''
        && trim((string)($shellLabels['operator.production.handoff.quality_state'] ?? '')) !== '',
        $locale . ' defines the operator QC quantity-readiness labels');
}

// --- Authorization surface unchanged ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/Routes/handoffs.php');
$check(str_contains($routes, "Auth::requireRouteAccess('/apps/manufacturing/handoffs')"),
    'admin handoff route authorization is unchanged');

echo sprintf("Handoff display clarity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
