<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ORG-INPUT-01.
 *
 * Verifies the three-state organization input contract and that every in-scope
 * consumer branches through it, so invalid input can never become a legacy
 * selection or reach the membership resolver.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput as Input;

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

$matrix = [
    'absent null' => [null, Input::ABSENT],
    'empty string' => ['', Input::ABSENT],
    'string zero' => ['0', Input::ABSENT],
    'integer zero' => [0, Input::ABSENT],
    'canonical string' => ['42', Input::SELECTED],
    'positive integer' => [42, Input::SELECTED],
    'maximum integer' => [PHP_INT_MAX, Input::SELECTED],
    'leading zero' => ['01', Input::INVALID],
    'numeric prefix' => ['1abc', Input::INVALID],
    'decimal' => ['1.5', Input::INVALID],
    'scientific' => ['1e2', Input::INVALID],
    'negative string' => ['-1', Input::INVALID],
    'negative integer' => [-1, Input::INVALID],
    'nonempty array' => [['x'], Input::INVALID],
    'empty array' => [[], Input::INVALID],
    'nested array' => [[['1']], Input::INVALID],
    'float' => [1.9, Input::INVALID],
    'boolean true' => [true, Input::INVALID],
    'boolean false' => [false, Input::INVALID],
    'whitespace padded' => [' 42 ', Input::INVALID],
    'overflow string' => ['999999999999999999999', Input::INVALID],
];

foreach ($matrix as $label => [$raw, $expected]) {
    $parsed = Input::parse($raw);
    $check($parsed['state'] === $expected, $label . ' is classified as ' . $expected);
    $check(Input::allowsLegacyBranch($parsed) === ($expected === Input::ABSENT),
        $label . ' reaches the legacy branch only when absent');
    $check(Input::selectedId($parsed) === ($expected === Input::SELECTED ? $parsed['id'] : null),
        $label . ' exposes an id only when selected');
    $check(Input::isInvalid($parsed) === ($expected === Input::INVALID),
        $label . ' reports invalidity exactly');
}

$check(Input::parse(['organization_id' => '5'])['state'] === Input::INVALID, 'wrapped payload is not unwrapped');
$check(Input::parse('000')['state'] === Input::INVALID, 'multiple zeros are not the absent sentinel');

// --- Consumer boundary (source-level) ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$queue = (string)file_get_contents($root . '/apps/Manufacturing/Services/QueueBoardService.php');

foreach ([
    'ProductionEntries index/report/export/addForm' => $controller,
    'canonical Production Queue' => $queue,
] as $label => $source) {
    $check(str_contains($source, 'OrganizationSelectionInput::parse('), $label . ' parses through the shared contract');
    $check(str_contains($source, 'OrganizationSelectionInput::allowsLegacyBranch('), $label . ' gates the legacy branch explicitly');
    $check(str_contains($source, 'OrganizationSelectionInput::isInvalid('), $label . ' distinguishes invalid input');
    $check(preg_match('/\(int\)\(\$_GET\[\x27organization_id\x27\]/', $source) !== 1, $label . ' no longer casts the raw organization input');
}

$check(str_contains($controller, "array_key_exists('organization_id', \$old)"), 'addForm resolves old-input precedence without null coalescing');
$check(str_contains($controller, "array_key_exists('organization_id', \$_GET)"), 'addForm falls back to raw request input explicitly');
$check(str_contains($queue, '$organizationInvalid ? [] : DemandExecutionService'), 'invalid selection suppresses the demand projection');
$check(str_contains($queue, '$organizationInvalid ? [] : StageTransitionService'), 'invalid selection suppresses the stage projection');

$views = [
    'ProductionEntries index' => 'apps/Manufacturing/modules/ProductionEntries/Views/index.php',
    'monitoring report' => 'apps/Manufacturing/modules/ProductionEntries/Views/report.php',
    'queue fallback view' => 'apps/Manufacturing/Views/production_plans/queue.php',
    'canonical queue view' => 'apps/Manufacturing/modules/ProductionQueue/Views/index.php',
];
foreach ($views as $label => $path) {
    $source = (string)file_get_contents($root . '/' . $path);
    $check(str_contains($source, 'manufacturing.organization_selection_invalid'), $label . ' presents the invalid selection state');
}

foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $check(trim((string)($labels['manufacturing.organization_selection_invalid'] ?? '')) !== '',
        $locale . ' locale defines the invalid selection message');
}

echo sprintf("Organization input integrity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
