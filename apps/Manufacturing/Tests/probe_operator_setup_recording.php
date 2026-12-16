<?php
declare(strict_types=1);

/**
 * Source-contract probe for OH-IPM-OPERATOR-SETUP-RECORDING-01.
 *
 * Verifies the confined setup/changeover duration recording:
 * - nullableOperatorDecimal handles null/blank/zero/valid/invalid.
 * - Both fields forwarded to the shared recording operation.
 * - Submission fingerprint includes both duration fields.
 * - Replay restoration includes both fields.
 * - Locale keys present.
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
$routeSrc = (string)file_get_contents($root . '/apps/Shell/routes.php');
$fingerprintSrc = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySubmissionIdentityService.php');

// --- 1. nullableOperatorDecimal handles null ---
$check(str_contains($serviceSrc, "if (\$value === null)"),
    'helper returns null for null input');
$check(str_contains($serviceSrc, "return null;") && str_contains($serviceSrc, "operator_recording_invalid_duration"),
    'helper rejects invalid input');

// --- 2. Both fields forwarded to shared recording ---
$check(str_contains($serviceSrc, "'setup_minutes' => self::nullableOperatorDecimal"),
    'setup_minutes forwarded from input');
$check(str_contains($serviceSrc, "'changeover_minutes' => self::nullableOperatorDecimal"),
    'changeover_minutes forwarded from input');

// --- 3. Submission fingerprint includes both fields ---
$check(str_contains($fingerprintSrc, "'setup_minutes' => \$data['setup_minutes']"),
    'fingerprint includes setup_minutes');
$check(str_contains($fingerprintSrc, "'changeover_minutes' => \$data['changeover_minutes']"),
    'fingerprint includes changeover_minutes');

// --- 4. Replay restoration includes both fields ---
$check(str_contains($routeSrc, "setup_minutes' => is_scalar"),
    'route restores setup_minutes in replay');
$check(str_contains($routeSrc, "changeover_minutes' => is_scalar"),
    'route restores changeover_minutes in replay');

// --- 5. View has input fields ---
$check(str_contains($viewSrc, 'name="setup_minutes"'),
    'view has setup_minutes input');
$check(str_contains($viewSrc, 'name="changeover_minutes"'),
    'view has changeover_minutes input');

// --- 6. View displays recorded durations ---
$check(str_contains($viewSrc, 'recorded.setup') || str_contains($viewSrc, 'recorded.setup'),
    'view has setup recorded column');
$check(str_contains($viewSrc, 'recorded.changeover') || str_contains($viewSrc, 'recorded.changeover'),
    'view has changeover recorded column');

// --- 7. Locale keys ---
$locales = ['en', 'ja', 'ne'];
$keys = [
    'operator.production.record.setup',
    'operator.production.record.changeover',
    'operator.production.recorded.setup',
    'operator.production.recorded.changeover',
];
foreach ($locales as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => !array_key_exists($key, $labels)));
    $check($missing === [], $locale . ' defines recording locale keys');
}

// --- 8. No new routes ---
$check(!str_contains($routeSrc, 'setup-recording') && !str_contains($routeSrc, 'duration-record'),
    'no new recording routes');

echo sprintf("Operator setup recording probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
