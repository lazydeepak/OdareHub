<?php
declare(strict_types=1);

/**
 * Characterization probe for the StudioController landing/home
 * context builders (Pass 273): customization-studio landing model,
 * governed-tool home cards, global library context, and studio
 * data-contract / dependency-graph contexts.
 *
 * Runs in-process against the repo tree (inventory/registry
 * services scan shipped metadata deterministically). Absolute
 * APP_ROOT paths and timestamp-like values are normalized before
 * hashing. Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = getenv('STUDIO_LANDING_PROBE_ROOT') ?: dirname(__DIR__, 3);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'Apps\\Studio\\Services\\';
    if (str_starts_with($class, $prefix)) {
        $file = $root . '/apps/Studio/Services/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
require_once $root . '/vendor/autoload.php';
require_once $root . '/apps/Studio/Controllers/StudioController.php';
if (is_file($root . '/apps/Studio/Services/StudioLandingContextService.php')) {
    require_once $root . '/apps/Studio/Services/StudioLandingContextService.php';
}

use Apps\Studio\Controllers\StudioController;

$call = static function (string $method, array $args = []): mixed {
    $m = new ReflectionMethod(StudioController::class, $method);
    return $m->invoke(null, ...$args);
};

$landingModel = $call('buildCustomizationStudioLandingModel');
$homeCards = $call('homeCards');

$router = new \App\Core\Router();
$router->get('/apps/studio', static fn(): string => 'home');
$router->get('/apps/studio/tools/label-designer', static fn(): string => 'label');
$globalLibraryContext = $call('buildGlobalLibraryContext', [$router, []]);
$globalLibrarySelected = $call('buildGlobalLibraryContext', [$router, ['library_item' => '/apps/studio']]);

$bundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud'],
        'fields' => [
            ['key' => 'title', 'type' => 'string'],
            ['key' => 'qty', 'type' => 'int'],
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
$dataContractContext = $call('buildStudioDataContractContext', [[], $bundle]);
$dependencyGraphContext = $call('buildStudioDependencyGraphContext', [[], $dataContractContext, $bundle]);

$normalize = static function (mixed $value) use (&$normalize): mixed {
    if (is_string($value)) {
        return str_replace(APP_ROOT, '<root>', $value);
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        if (is_string($key) && preg_match('/(_at|_time|timestamp|generated_at|modified_at)$/i', $key)) {
            $out[$key] = '<volatile>';
            continue;
        }
        $out[$key] = $normalize($item);
    }
    return $out;
};

$outputs = [
    'customizationLanding' => $landingModel,
    'homeCards' => $homeCards,
    'globalLibraryContext' => $globalLibraryContext,
    'globalLibrarySelected' => $globalLibrarySelected,
    'dataContractContext' => $dataContractContext,
    'dependencyGraphContext' => $dependencyGraphContext,
];

$hashOf = static function (mixed $value) use ($normalize): string {
    return hash('sha256', (string)json_encode($normalize($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};

if (getenv('SLICE_DUMP') === '1') {
    foreach ($outputs as $name => $output) {
        echo $name . ' => ' . $hashOf($output) . "\n";
    }
    exit(0);
}

$expectedHashes = [
    'customizationLanding' => '683541838abb9a7f85152da8eeecb603d0088b9d364a0fc034c05231a762b753',
    'homeCards' => '855ea433cec5c212454946e440adfff202aff1770ad81202f2abe624041f5ee3',
    'globalLibraryContext' => '5837157412f12fb7dd5ec8053b753de70bfb697f0f76d46315bcbeeb190e0a01',
    'globalLibrarySelected' => '34d3f1c32c331f745ba806a9997e44fc5798627b890b0abd43ec90d4ade8da8a',
    'dataContractContext' => '6a4df8c256bd31217401e4dde8bcc93b4b6d07ba2263a5b5853ed8f531c4d4a6',
    'dependencyGraphContext' => 'b479792ed7c45182b17ae2cdc9a7d0714fe9f76b6a63e85d3cf7324e6b4bcb33',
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

$check(($landingModel['runtime_status'] ?? '') === 'disabled_preview_skeleton', 'customization landing runtime status preserved');
$styleKeys = array_map(static fn(array $t): string => (string)($t['key'] ?? ''), (array)($landingModel['style_tools'] ?? []));
$check(in_array('theme_doctor', $styleKeys, true) && in_array('css_token_editor', $styleKeys, true) && in_array('special_effects', $styleKeys, true), 'customization landing lists style tools');
$homeIds = array_map(static fn(array $c): string => (string)($c['id'] ?? ''), (array)$homeCards);
$check(in_array('workflow_analyze', $homeIds, true) && in_array('legacy_all_in_one', $homeIds, true), 'home cards include workflow + legacy entries');
$check(($globalLibraryContext['selected_id'] ?? '') === '' && array_key_exists('selected', $globalLibraryContext), 'global library context without selection keeps empty selected id');
$check(is_array($dataContractContext) && $dataContractContext !== [], 'data contract context resolves bundle');
$check(is_array($dependencyGraphContext) && $dependencyGraphContext !== [], 'dependency graph context resolves bundle + contract');

if (class_exists('Apps\\Studio\\Services\\StudioLandingContextService')) {
    $directLanding = \Apps\Studio\Services\StudioLandingContextService::buildCustomizationStudioLandingModel();
    $check($normalize($directLanding) === $normalize($landingModel), 'extracted service matches controller: buildCustomizationStudioLandingModel');
    $directHome = \Apps\Studio\Services\StudioLandingContextService::homeCards();
    $check($normalize($directHome) === $normalize($homeCards), 'extracted service matches controller: homeCards');
}

echo sprintf("Studio landing context characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
