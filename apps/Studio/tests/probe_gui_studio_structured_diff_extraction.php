<?php
declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService structured
 * diff/impact/simulation slice extraction (Track #3, phase 1).
 *
 * Locks current outputs of the 14 public slice methods behind
 * GuiStudioService, then asserts the extracted
 * GuiStudioStructuredDiffService produces identical outputs through
 * the delegating facade. Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Studio/Services/StudioDataContractService.php';
require_once $root . '/apps/Studio/Services/StudioDependencyGraphService.php';
require_once $root . '/apps/Studio/Services/GuiStudioService.php';
if (is_file($root . '/apps/Studio/Services/GuiStudioStructuredDiffService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioStructuredDiffService.php';
}

use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Services\GuiStudioStructuredDiffService;

$previousBundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud'],
        'fields' => [
            ['key' => 'title', 'type' => 'string', 'required' => true, 'default' => ''],
            ['key' => 'qty', 'type' => 'int', 'required' => false, 'default' => '0'],
            ['key' => 'legacy_note', 'type' => 'string', 'required' => false, 'default' => ''],
        ],
    ],
    'view_definition' => [
        'view' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'view_kind' => 'table', 'route_path' => '/apps/demo-app/orders'],
        'fields' => [],
    ],
    'navigation_definition' => [
        'navigation' => ['url' => '/apps/demo-app/orders', 'label' => 'Orders'],
    ],
];

$currentBundle = $previousBundle;
$currentBundle['module_manifest']['fields'] = [
    ['key' => 'title', 'type' => 'text', 'required' => true, 'default' => ''],
    ['key' => 'qty', 'type' => 'string', 'required' => false, 'default' => '0'],
    ['key' => 'sku', 'type' => 'string', 'required' => false, 'default' => ''],
];
$currentBundle['view_definition']['view']['view_kind'] = 'list';
$currentBundle['navigation_definition']['navigation']['label'] = 'Orders List';

$editorPost = [
    'se_editor_enabled' => '1',
    'studio_mode' => 'edit_existing',
    'se_module_key' => 'orders',
    'se_module_type' => 'crud',
    'se_fields_state' => json_encode([
        ['key' => 'title', 'type' => 'string', 'required' => true],
        ['key' => 'qty', 'type' => 'int'],
    ]),
    'se_view_kind' => 'table',
    'app_manifest' => json_encode(['app' => ['app_key' => 'demo_app']]),
    'module_manifest' => json_encode(['module' => ['app_key' => 'demo_app', 'module_key' => 'orders']]),
    'view_definition' => json_encode(['view' => ['app_key' => 'demo_app', 'module_key' => 'orders']]),
    'navigation_definition' => json_encode(['navigation' => ['url' => '/apps/demo-app/orders', 'label' => 'Orders']]),
];

$diff = GuiStudioService::computeStructuredDiff($previousBundle, $currentBundle);
$graph = GuiStudioService::buildDependencyGraph($currentBundle);
$impact = GuiStudioService::computeImpact($diff, $graph);
$simulation = GuiStudioService::simulateFutureState($previousBundle, $currentBundle, $diff);
$migrationPlan = GuiStudioService::buildMigrationPlan($diff);

$outputs = [
    'mapStructuredEditorPayload' => GuiStudioService::mapStructuredEditorPayload($editorPost),
    'decodeStructuredBundlePayload' => GuiStudioService::decodeStructuredBundlePayload([
        'app_manifest' => json_encode($previousBundle['app_manifest']),
        'module_manifest' => json_encode($previousBundle['module_manifest']),
        'view_definition' => json_encode($previousBundle['view_definition']),
        'navigation_definition' => json_encode($previousBundle['navigation_definition']),
    ]),
    'resolveStructuredPreviousBundle_create' => GuiStudioService::resolveStructuredPreviousBundle([], $currentBundle),
    'resolveStructuredPreviousBundle_edit' => GuiStudioService::resolveStructuredPreviousBundle(
        ['studio_mode' => 'edit_existing', 'se_previous_bundle' => json_encode($previousBundle)],
        $currentBundle
    ),
    'validateStudioFlowMode_create' => GuiStudioService::validateStudioFlowMode([]),
    'validateStudioFlowMode_edit_no_baseline' => GuiStudioService::validateStudioFlowMode(['studio_mode' => 'edit_existing']),
    'computeStructuredDiff' => $diff,
    'buildStructuredRiskEscalation' => GuiStudioService::buildStructuredRiskEscalation($diff, []),
    'buildMigrationPlan' => $migrationPlan,
    'buildDependencyGraph' => $graph,
    'computeImpact' => $impact,
    'validateImpactAcknowledgment' => GuiStudioService::validateImpactAcknowledgment($impact, []),
    'simulateFutureState' => $simulation,
    'validateSimulationOverride' => GuiStudioService::validateSimulationOverride($simulation, []),
    'validateMigrationPlanOverride' => GuiStudioService::validateMigrationPlanOverride($migrationPlan, []),
];

$hashOf = static function (mixed $value): string {
    return hash('sha256', (string)json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};

if (getenv('SLICE_DUMP') === '1') {
    foreach ($outputs as $name => $output) {
        echo $name . ' => ' . $hashOf($output) . "\n";
    }
    echo 'diff_summary => ' . json_encode($diff['summary'] ?? null) . "\n";
    exit(0);
}

$expectedHashes = [
    'mapStructuredEditorPayload' => '30003b87b8e750ab8f35ba3dc715b1e3efc8747285c7f57524d609b85d0bbbfd',
    'decodeStructuredBundlePayload' => '2a56d8f252ce05c8603653e675e747d9081091ebad2006ea3287751aece5874a',
    'resolveStructuredPreviousBundle_create' => '74eab849599abafda1553ae17f3ec83c6be19a4a5bf0c1f273806fd64ccb425f',
    'resolveStructuredPreviousBundle_edit' => '2a56d8f252ce05c8603653e675e747d9081091ebad2006ea3287751aece5874a',
    'validateStudioFlowMode_create' => '39d202370b4ec217e9e6675b5507a43cda9e6d0c5d80343827aa798be1f17b7b',
    'validateStudioFlowMode_edit_no_baseline' => 'b7355cb293b2260b47f2bee95110b186a1338e7b6b3fde25cfff681d2a6dad5a',
    'computeStructuredDiff' => 'e8ebc50752386239d0f084d679101621ca9b338cfde71e7d94310bc57dfa9208',
    'buildStructuredRiskEscalation' => '45319dfa171d349725f12c622597c8c6ee2f3557c1a7f6d37ec0829d7046141f',
    'buildMigrationPlan' => '07bbc4b616ba347008889a0c2d8890d39dd3c7ee7bd5fb3ebbde7dfd1c7c1dea',
    'buildDependencyGraph' => '5e61f4dc3957ad7c73fa32ea7b435482cc4357c8b35ff07147fcdc89a211e65d',
    'computeImpact' => '22ef0d7eda00a09a29ce44f41c6c0257316f1dbac5d2d5ad0d049f8afbc4069b',
    'validateImpactAcknowledgment' => '43db0d331d921d5e5a8fbd287d07f7aece8428831d94ed84e8ed9977359ab0d0',
    'simulateFutureState' => 'c965d883fa8dd618546cc89a67859ff0408fe05acf9dab7226bf8aa06d5e059c',
    'validateSimulationOverride' => '64252ee1a77814f6cec706160af9cb64efa27ebb65d77b347ef679a7bb1a2c9f',
    'validateMigrationPlanOverride' => '9a4cb3f07dc501d6ad7e37542d16f2c664cf6930a01c50edd3f76408d90c7c5b',
];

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

foreach ($expectedHashes as $name => $expectedHash) {
    $check(isset($outputs[$name]) && $hashOf($outputs[$name]) === $expectedHash, 'locked output: ' . $name);
}

$check(($diff['summary'] ?? null) === ['total' => 6, 'high' => 3, 'medium' => 1, 'low' => 2],
    'diff summary matches fixture expectation (3 high / 1 medium / 2 low)');

if (class_exists(GuiStudioStructuredDiffService::class)) {
    $direct = [
        'mapStructuredEditorPayload' => GuiStudioStructuredDiffService::mapStructuredEditorPayload($editorPost),
        'computeStructuredDiff' => GuiStudioStructuredDiffService::computeStructuredDiff($previousBundle, $currentBundle),
        'buildDependencyGraph' => GuiStudioStructuredDiffService::buildDependencyGraph($currentBundle),
        'computeImpact' => GuiStudioStructuredDiffService::computeImpact($diff, $graph),
        'simulateFutureState' => GuiStudioStructuredDiffService::simulateFutureState($previousBundle, $currentBundle, $diff),
        'buildMigrationPlan' => GuiStudioStructuredDiffService::buildMigrationPlan($diff),
    ];
    foreach ($direct as $name => $directOutput) {
        $check($directOutput === $outputs[$name], 'extracted service matches facade: ' . $name);
    }
}

echo sprintf("Structured diff slice characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
