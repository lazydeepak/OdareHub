<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService generated file
 * templates (Pass 268): module file set assembly (manifest/module
 * contracts, routes, navigation, styles with preserved user block,
 * controller, provider, view, locales) under an isolated temp
 * APP_ROOT with a seeded live styles file.
 *
 * Locks current template outputs behind the facade (created_at
 * normalized), then asserts the extracted
 * GuiStudioGeneratedFileTemplateService matches exactly.
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
$probeRoot = getenv('TEMPLATES_PROBE_ROOT') ?: (sys_get_temp_dir() . '/gui-templates-probe-' . bin2hex(random_bytes(4)));
if (!is_dir($probeRoot)) {
    mkdir($probeRoot, 0775, true);
}
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $probeRoot);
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
require_once $root . '/apps/Studio/Services/GuiStudioService.php';
if (is_file($root . '/apps/Studio/Services/GuiStudioGeneratedFileTemplateService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioGeneratedFileTemplateService.php';
}

use Apps\Studio\Services\GuiStudioService;

$liveModuleDir = $probeRoot . '/apps/Generated/demo_app/orders';
mkdir($liveModuleDir, 0775, true);
file_put_contents(
    $liveModuleDir . '/styles.css',
    "/* studio:generated-start */\n.old {}\n/* studio:generated-end */\n"
    . "/* studio:user-start */\n.custom-user-rule { color: red; }\n/* studio:user-end */\n"
);

$bundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app', 'display_name' => '']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud', 'display_name' => ''],
        'fields' => [
            ['key' => 'title', 'type' => 'string', 'label' => 'Title'],
            ['key' => 'qty', 'type' => 'int', 'default' => '0'],
            ['key' => 'sku', 'type' => 'select', 'default' => ''],
        ],
    ],
    'view_definition' => [
        'view' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'view_key' => 'index', 'view_kind' => 'table', 'route_path' => '/apps/demo-app/orders'],
        'fields' => [],
    ],
    'navigation_definition' => [
        'navigation' => ['url' => '/apps/demo-app/orders', 'label' => 'Orders'],
    ],
];

$plan = GuiStudioService::buildGeneratedApplyPlan($bundle);
$context = (array)($plan['generated_context'] ?? []);
$snapshot = [
    'compile_id' => 'compile-test-1',
    'snapshot_id' => 'snap-test-1',
    'snapshot_hash' => 'snapshot:testhash',
];

$call = static function (string $method, array $args): mixed {
    $m = new ReflectionMethod(GuiStudioService::class, $method);
    return $m->invoke(null, ...$args);
};

$moduleFiles = $call('generatedModuleFiles', [$context, $snapshot]);
$extractedUserBlock = $call('extractUserStylesBlock', [$liveModuleDir . '/styles.css']);
$extractedMissingBlock = $call('extractUserStylesBlock', [$liveModuleDir . '/missing.css']);

$normalizeVolatile = static function (mixed $value) use (&$normalizeVolatile): mixed {
    if (is_string($value)) {
        return preg_replace('/"created_at": "[^"]*"/', '"created_at": "<volatile>"', $value) ?? $value;
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = $normalizeVolatile($item);
    }
    return $out;
};

$outputs = [
    'generatedModuleFiles' => $moduleFiles,
    'generatedRoutesFile' => $call('generatedRoutesFile', [$context]),
    'generatedModuleStylesFile' => $call('generatedModuleStylesFile', [$context]),
    'generatedAppStylesFile' => $call('generatedAppStylesFile', ['demo_app']),
    'generatedAppManifestFile' => $call('generatedAppManifestFile', ['demo_app', 'Demo App']),
    'generatedNavigationFile' => $call('generatedNavigationFile', [$context]),
    'generatedControllerFile' => $call('generatedControllerFile', [$context]),
    'generatedProviderFile' => $call('generatedProviderFile', [$context]),
    'generatedViewFile' => $call('generatedViewFile', [$context]),
    'generatedLocaleFile_en' => $call('generatedLocaleFile', [$context, 'en']),
    'generatedLocaleFile_ja' => $call('generatedLocaleFile', [$context, 'ja']),
    'generatedLocaleFile_ne' => $call('generatedLocaleFile', [$context, 'ne']),
    'extractUserStylesBlock' => $extractedUserBlock,
    'extractUserStylesBlock_missing' => $extractedMissingBlock,
];

$hashOf = static function (mixed $value) use ($normalizeVolatile): string {
    return hash('sha256', (string)json_encode($normalizeVolatile($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};

if (getenv('SLICE_DUMP') === '1') {
    foreach ($outputs as $name => $output) {
        echo $name . ' => ' . $hashOf($output) . "\n";
    }
    exit(0);
}

$expectedHashes = [
    'generatedModuleFiles' => '5a36b6e86eb066bee4387b2ce2ada2346fb1af7b2de49857fc873157a286b6a8',
    'generatedRoutesFile' => 'c52008f91065b4857890d21d5f51ab17a7cebc2798019f72d26db420fd806f6a',
    'generatedModuleStylesFile' => '1f503e3b30d89f465b92a7cddeca6efdc2caa356d230d3d2d201c9c46e10eec2',
    'generatedAppStylesFile' => 'e7db541a7025aa278cad62f9e7053a9dcc8233b3d264d583770a6c4f77c5f86a',
    'generatedAppManifestFile' => 'fef67da4121f35365e88c92daff8291b6e75f7b5a9d0081141029c48c0c198da',
    'generatedNavigationFile' => '37724bc4ba42fee13b79d5e9494cb31aa887cb965cc78b471883acf6e30a3782',
    'generatedControllerFile' => 'b048d028bd5fa96a2e35786e8af34a9364c579ce6a65c056f496574e372fdf1e',
    'generatedProviderFile' => '81d57be943d7d73797efa254f7621bd8e842571c4b609c872a670218d0a4b146',
    'generatedViewFile' => '4b4245fbfbc5e1477954872207074fcbdc5f2c754ac0c1c1ba0c66d213f70b60',
    'generatedLocaleFile_en' => 'c595d81827ba3ce057539ff663b3097dc3275c9d5e6258290d1f3e9e5916a374',
    'generatedLocaleFile_ja' => 'c595d81827ba3ce057539ff663b3097dc3275c9d5e6258290d1f3e9e5916a374',
    'generatedLocaleFile_ne' => 'c595d81827ba3ce057539ff663b3097dc3275c9d5e6258290d1f3e9e5916a374',
    'extractUserStylesBlock' => 'f85d6dd2a871d8eb37be0c834f0cdea2ade8bba2fa3594a7c490fa40ad0ce414',
    'extractUserStylesBlock_missing' => 'ef4580298350753f22b8793c750915f8fea444583ba630b89ffbde265f5c3c1a',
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

$expectedFileKeys = [
    'apps/Generated/demo_app/orders/manifest.json',
    'apps/Generated/demo_app/orders/module.json',
    'apps/Generated/demo_app/orders/routes.php',
    'apps/Generated/demo_app/orders/navigation.php',
    'apps/Generated/demo_app/orders/styles.css',
    'apps/Generated/demo_app/orders/Controllers/GeneratedDemoAppOrdersController.php',
    'apps/Generated/demo_app/orders/Providers/OrdersProvider.php',
    'apps/Generated/demo_app/orders/Views/index.php',
    'apps/Generated/demo_app/orders/lang/en.php',
    'apps/Generated/demo_app/orders/lang/ja.php',
    'apps/Generated/demo_app/orders/lang/ne.php',
];
$check(array_keys((array)$moduleFiles) === $expectedFileKeys, 'generated module files key set and order');

$manifest = json_decode((string)($moduleFiles['apps/Generated/demo_app/orders/manifest.json'] ?? ''), true);
$check(is_array($manifest) && ($manifest['generator_id'] ?? '') === 'erp_app_studio.first_apply.v1' && ($manifest['compile_id'] ?? '') === 'compile-test-1', 'generated manifest identity');
$check(($manifest['safety']['raw_php_injection_allowed'] ?? null) === false && ($manifest['safety']['db_schema_execution_allowed'] ?? null) === false, 'generated manifest safety flags deny raw php/db execution');
$check(str_contains((string)($moduleFiles['apps/Generated/demo_app/orders/styles.css'] ?? ''), '.custom-user-rule'), 'generated styles preserve seeded user block');
$check(str_contains($extractedUserBlock, '.custom-user-rule'), 'extracted user styles block returns preserved block');
$check(str_contains($extractedMissingBlock, 'studio:user-start'), 'missing styles file falls back to default user block');
$check(str_contains((string)$outputs['generatedProviderFile'], "namespace Generated\\DemoApp\\Providers;") && str_contains((string)$outputs['generatedProviderFile'], "'qty'"), 'generated provider carries namespace and fields');
$check(str_contains((string)$outputs['generatedControllerFile'], 'final class GeneratedDemoAppOrdersController'), 'generated controller class name derives from context');
$check(str_contains((string)$outputs['generatedRoutesFile'], "'/apps/demo-app/orders'"), 'generated routes carry context route path');

if (class_exists('Apps\\Studio\\Services\\GuiStudioGeneratedFileTemplateService')) {
    $directFiles = \Apps\Studio\Services\GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $snapshot);
    $check($normalizeVolatile($directFiles) === $normalizeVolatile($moduleFiles), 'extracted service matches facade: generatedModuleFiles');
    $directProvider = \Apps\Studio\Services\GuiStudioGeneratedFileTemplateService::generatedProviderFile($context);
    $check($directProvider === $outputs['generatedProviderFile'], 'extracted service matches facade: generatedProviderFile');
}

echo sprintf("Generated file templates characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
