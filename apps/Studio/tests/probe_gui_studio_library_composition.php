<?php

declare(strict_types=1);

/**
 * Characterization probe for the remaining GuiStudioService facade
 * logic (Pass 276): artifact-kind resolution, library-kinda
 * mapping, loadable-kind gating, manager app merging and admin
 * sidebar composition over isolated temp-root registry fixtures.
 *
 * Set SLICE_DUMP=1 to re-print the composition hashes.
 */

$root = getenv('LIBRARY_PROBE_ROOT') ?: dirname(__DIR__, 3);
$probeRoot = getenv('LIBRARY_COMPOSITION_TMP') ?: (sys_get_temp_dir() . '/gui-library-probe-' . bin2hex(random_bytes(4)));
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
require_once $root . '/vendor/autoload.php';
require_once $root . '/apps/Studio/Services/GuiStudioService.php';
if (is_file($root . '/apps/Studio/Services/GuiStudioLibraryCompositionService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioLibraryCompositionService.php';
}

use Apps\Studio\Services\GuiStudioGeneratedFileTemplateService;
use Apps\Studio\Services\GuiStudioService;

$_SESSION = [];

// Seed generated module (live files + registry version) for sidebar composition.
$bundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app', 'display_name' => '']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud', 'display_name' => ''],
        'fields' => [['key' => 'title', 'type' => 'string', 'label' => 'Title']],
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
$compileId = (string)($plan['compile_meta']['compile_id'] ?? '');
$snapshot = [
    'compile_id' => $compileId,
    'snapshot_id' => 'snap-compose-1',
    'snapshot_hash' => 'snapshot:composehash',
    'publish_approved' => true,
    'publish_gate_status' => 'PASSED',
    'publish_decision_id' => 'dec-1',
    'approved_by' => 'probe-admin',
    'approval_timestamp' => '2026-12-28T00:00:00+00:00',
];
foreach (GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $snapshot) as $relativePath => $content) {
    $absolute = $probeRoot . '/' . $relativePath;
    if (!is_dir(dirname($absolute))) {
        mkdir(dirname($absolute), 0775, true);
    }
    file_put_contents($absolute, $content);
}
\Apps\Studio\Services\GuiStudioGeneratedApplyService::registerGeneratedAppVersion($context, $compileId, $snapshot);

// Seed package registry: one enabled studio app + one disabled.
GuiStudioService::registerPackage(['snapshot_id' => 'snap-compose-1', 'artifact_count' => 2], 'storage/appstudio/packages/package_snap-compose-1.zip');
GuiStudioService::registerPackage(['snapshot_id' => 'snap-compose-2', 'artifact_count' => 1], 'storage/appstudio/packages/package_snap-compose-2.zip');
GuiStudioService::setStudioAppEnabled('pkg_snap-compose-2', false);

$kindCases = [];
foreach ([
    ['type' => 'dashboard'],
    ['id' => 'dashboard:main'],
    ['id' => 'nav:main'],
    ['type' => 'navigation'],
    ['id' => 'route:/apps/demo-app/orders'],
    ['type' => 'route_file'],
    ['id' => 'module:orders'],
    ['type' => 'module'],
    ['id' => 'app:demo'],
    ['type' => 'app'],
    ['id' => 'view:index'],
    [],
    ['id' => 'route:module:orders'],
] as $node) {
    $kindCases[] = GuiStudioService::resolveArtifactKindFromNode($node);
}

$libraryKindCases = [
    GuiStudioService::resolveLibraryKind('route'),
    GuiStudioService::resolveLibraryKind('nav'),
    GuiStudioService::resolveLibraryKind('view', '/apps/studio/x'),
    GuiStudioService::resolveLibraryKind('module'),
    GuiStudioService::resolveLibraryKind('view'),
    GuiStudioService::resolveLibraryKind('dashboard'),
];
$loadableCases = [
    GuiStudioService::isArtifactKindLoadable('app'),
    GuiStudioService::isArtifactKindLoadable('view'),
    GuiStudioService::isArtifactKindLoadable('route'),
    GuiStudioService::isArtifactKindLoadable('unknown'),
];
$artifactTypes = GuiStudioService::artifactTypes();

$mergedWithDup = GuiStudioService::mergeAppsForManager([
    ['app_key' => 'pkg_snap-compose-1', 'display_name' => 'Core Duplicate'],
    ['app_key' => 'manufacturing', 'display_name' => 'Manufacturing'],
    ['bad' => 1],
    'not-an-array',
]);
$mergedStudioOnly = GuiStudioService::mergeAppsForManager([]);
$sidebarEntries = GuiStudioService::adminSidebarStudioEntries();

$normalize = static function (mixed $value) use (&$normalize): mixed {
    if (is_string($value)) {
        return str_replace(APP_ROOT, '<root>', $value);
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        if (is_string($key) && preg_match('/(^|_)(at|time|date|updated|created|timestamp)(_|$)/i', $key)) {
            $out[$key] = '<volatile>';
            continue;
        }
        $out[$key] = $normalize($item);
    }
    return $out;
};

$outputs = [
    'mergedWithDup' => $mergedWithDup,
    'mergedStudioOnly' => $mergedStudioOnly,
    'sidebarEntries' => $sidebarEntries,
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
    'mergedWithDup' => '7afe703b01fbd3ee050924c525eda10a413ed0e6807d3755c542525879592234',
    'mergedStudioOnly' => 'e033777f6896a2d12747ee14f8759d16823e255a5f3a8a0eec9cb8cf57fae07d',
    'sidebarEntries' => 'f7728ab9e3017940dce5e45cc242fdee5cf19051ccb207c7637fc29c85f1fe1a',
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

$check($kindCases === ['dashboard', 'dashboard', 'nav', 'nav', 'route', 'route', 'module', 'module', 'app', 'app', 'view', 'view', 'route'], 'artifact kind resolution precedence', json_encode($kindCases));
$check($libraryKindCases === ['routes', 'routes', 'routes', 'modules', 'views', 'views'], 'library kind mapping cases');
$check($loadableCases === [true, true, false, false], 'artifact kind loadability gating');
$check($artifactTypes === \Apps\Studio\Services\StudioMetadataService::ARTIFACT_TYPES, 'artifact types mirror metadata service list');
$mergedKeys = array_map(static fn (array $a): string => (string)($a['app_key'] ?? ''), array_filter($mergedWithDup, 'is_array'));
$check($mergedKeys === ['pkg_snap-compose-1', 'manufacturing', 'pkg_snap-compose-2'], 'manager merge deduplicates studio app behind core entry (disabled studio apps still merge)', json_encode($mergedKeys));
$check(($mergedWithDup[0]['source'] ?? '') === 'core' && ($mergedWithDup[0]['display_name'] ?? '') === 'Core Duplicate', 'manager merge keeps core entry precedence');
$sidebarKeys = array_map(static fn (array $e): string => (string)($e['key'] ?? ''), $sidebarEntries);
$check($sidebarKeys === ['demo_app.orders', 'pkg_snap-compose-1'], 'sidebar entries list generated module + enabled studio app only', json_encode($sidebarKeys));

if (class_exists('Apps\\Studio\\Services\\GuiStudioLibraryCompositionService')) {
    $directMerged = \Apps\Studio\Services\GuiStudioLibraryCompositionService::mergeAppsForManager([]);
    $check($normalize($directMerged) === $normalize($mergedStudioOnly), 'extracted service matches facade: mergeAppsForManager');
    $directSidebar = \Apps\Studio\Services\GuiStudioLibraryCompositionService::adminSidebarStudioEntries();
    $check($normalize($directSidebar) === $normalize($sidebarEntries), 'extracted service matches facade: adminSidebarStudioEntries');
    $directKind = \Apps\Studio\Services\GuiStudioLibraryCompositionService::resolveArtifactKindFromNode(['id' => 'route:module:orders']);
    $check($directKind === 'route', 'extracted service matches facade: resolveArtifactKindFromNode precedence');
}

echo sprintf("Library composition characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
