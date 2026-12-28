<?php

declare(strict_types=1);

/**
 * Characterization probe for GuiStudioService generated-runtime
 * reads (Pass 274): module definitions, module definition loading,
 * runtime data/contract, lifecycle entries, studio registry apps
 * and dashboard aggregation over isolated temp-root fixtures.
 *
 * Time-derived runtime enrichment values are asserted structurally;
 * deterministic outputs are hash-locked (absolute paths, timestamps
 * and volatile numeric fields normalized).
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = getenv('GENERATED_RUNTIME_PROBE_ROOT') ?: dirname(__DIR__, 3);
$probeRoot = getenv('GENERATED_RUNTIME_TMP') ?: (sys_get_temp_dir() . '/gui-runtime-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioGeneratedRuntimeReadService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioGeneratedRuntimeReadService.php';
}

use Apps\Studio\Services\GuiStudioGeneratedFileTemplateService;
use Apps\Studio\Services\GuiStudioService;

$_SESSION = [];

$bundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app', 'display_name' => '']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud', 'display_name' => ''],
        'fields' => [
            ['key' => 'title', 'type' => 'string', 'label' => 'Title'],
            ['key' => 'qty', 'type' => 'int', 'default' => '0'],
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
$compileId = (string)($plan['compile_meta']['compile_id'] ?? '');
$boundSnapshot = [
    'compile_id' => $compileId,
    'parent_compile_id' => null,
    'snapshot_id' => 'snap-runtime-1',
    'approval_id' => 'approval-1',
    'snapshot_hash' => 'snapshot:runtimehash',
    'generated_by' => 'erp_app_studio.first_apply.v1',
    'created_at' => '2026-12-28T00:00:00+00:00',
    'approval_valid' => true,
    'publish_approved' => true,
    'publish_gate_status' => 'PASSED',
    'publish_decision_id' => 'dec-1',
    'approved_by' => 'probe-admin',
    'approval_timestamp' => '2026-12-28T00:00:00+00:00',
    'approval_summary' => ['decision' => 'approved', 'blocked_count' => 0],
    'risk_summary' => ['low' => 1],
    'integrity' => ['artifact_count' => 1, 'hash_verified' => true],
    'artifacts' => [],
    'generated_context' => $context,
    'module_paths' => [
        'live_path' => (string)($context['relative_path'] ?? ''),
        'route_path' => (string)($context['route_path'] ?? ''),
        'manifest_path' => (string)($context['relative_path'] ?? '') . '/manifest.json',
        'module_path' => (string)($context['relative_path'] ?? '') . '/module.json',
        'routes_path' => (string)($context['relative_path'] ?? '') . '/routes.php',
        'navigation_path' => (string)($context['relative_path'] ?? '') . '/navigation.php',
        'view_path' => (string)($context['relative_path'] ?? '') . '/Views/index.php',
        'controller_path' => (string)($context['relative_path'] ?? '') . '/Controllers/GeneratedDemoAppOrdersController.php',
    ],
];

// Seed live module files + registry + stored snapshot + runtime rows.
foreach (GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $boundSnapshot) as $relativePath => $content) {
    $absolute = $probeRoot . '/' . $relativePath;
    if (!is_dir(dirname($absolute))) {
        mkdir(dirname($absolute), 0775, true);
    }
    file_put_contents($absolute, $content);
}
\Apps\Studio\Services\GuiStudioGeneratedApplyService::registerGeneratedAppVersion($context, $compileId, $boundSnapshot);
$persistMethod = new ReflectionMethod(GuiStudioService::class, 'persistGeneratedSnapshot');
$persistGenerated = $persistMethod->invoke(null, $boundSnapshot, $context);

$dataDir = $probeRoot . '/storage/appstudio/generated_data/demo_app';
mkdir($dataDir, 0775, true);
file_put_contents($dataDir . '/orders.json', (string)json_encode(['rows' => [
    [
        'id' => 'row-1', 'title' => 'Alpha', 'qty' => '5', 'status' => 'in_progress',
        'created_at' => '2020-01-01T00:00:00+00:00', 'updated_at' => '2020-01-01T00:00:00+00:00',
        'is_overdue' => true, 'is_delayed' => false,
        'time_in_state_seconds' => 9000, 'time_in_state_label' => '2h 30m', 'max_time_in_state_seconds' => 14400,
        'history' => [['from_status' => 'draft', 'to_status' => 'in_progress', 'role' => 'operator', 'timestamp' => '2020-01-02T00:00:00+00:00']],
    ],
    [
        'id' => 'row-2', 'title' => 'Beta', 'qty' => '9', 'status' => 'completed',
        'created_at' => '2020-02-01T00:00:00+00:00', 'updated_at' => '2020-02-01T00:00:00+00:00',
        'is_overdue' => false, 'is_delayed' => true,
        'time_in_state_seconds' => 100, 'time_in_state_label' => '1m 40s', 'max_time_in_state_seconds' => 7200,
        'history' => [['from_status' => 'in_progress', 'to_status' => 'completed', 'role' => 'admin', 'timestamp' => '2020-02-02T00:00:00+00:00']],
    ],
]]));

GuiStudioService::registerPackage(
    ['snapshot_id' => 'snap-runtime-1', 'artifact_count' => 2],
    'storage/appstudio/packages/package_snap-runtime-1.zip'
);

$definitionsEnabled = GuiStudioService::generatedModuleDefinitions(true);
$definitionsAll = GuiStudioService::generatedModuleDefinitions(false);
$definitionByKeys = GuiStudioService::generatedModuleDefinitionByKeys('demo_app', 'orders');
$definitionMissing = GuiStudioService::generatedModuleDefinitionByKeys('missing_app', 'orders');
$loadedDefinition = GuiStudioService::loadGeneratedModuleDefinition('demo_app', 'orders');
$loadedDefinitionMissing = GuiStudioService::loadGeneratedModuleDefinition('missing_app', 'orders');
$moduleForRuntime = is_array($definitionByKeys) ? $definitionByKeys : [];
$runtimeData = GuiStudioService::generatedModuleRuntimeData($moduleForRuntime, []);
$runtimeSearch = GuiStudioService::generatedModuleRuntimeData($moduleForRuntime, ['q' => 'alpha']);
$runtimeEdit = GuiStudioService::generatedModuleRuntimeData($moduleForRuntime, ['edit' => 'row-2']);
$_SESSION['generated_module_flash'] = ['route_path' => (string)($moduleForRuntime['route_path'] ?? ''), 'status' => 'ok', 'message' => 'saved'];
$runtimeFlash = GuiStudioService::generatedModuleRuntimeData($moduleForRuntime, []);
$flashConsumed = !isset($_SESSION['generated_module_flash']);
$runtimeContract = GuiStudioService::generatedRuntimeContract($moduleForRuntime, $runtimeData);
$lifecycleEntries = GuiStudioService::generatedAppLifecycleEntries();
$appsWithModules = GuiStudioService::listGeneratedAppsWithModules();
$studioApps = GuiStudioService::studioRegistryApps();
$dashboardOperator = GuiStudioService::generatedDashboardData('operator', ['id' => 7, 'email' => 'op@example.test']);
$dashboardQc = GuiStudioService::generatedDashboardData('qc', ['id' => 8, 'email' => 'qc@example.test']);
$dashboardAdmin = GuiStudioService::generatedDashboardData('admin', ['id' => 1, 'email' => 'admin@example.test']);
$runtimeRoleCases = [
    'platform_admin' => GuiStudioService::resolveGeneratedRuntimeRole(['authority_role' => 'platform_admin']),
    'qc' => GuiStudioService::resolveGeneratedRuntimeRole(['role' => 'QC Inspector']),
    'operator' => GuiStudioService::resolveGeneratedRuntimeRole(['authority_role' => 'app_user', 'role' => 'Operator']),
    'unknown' => GuiStudioService::resolveGeneratedRuntimeRole(['role' => 'Viewer']),
];
$transitionCases = [
    'operator_draft' => GuiStudioService::generatedRuntimeAllowedTransitions('operator', 'draft'),
    'operator_in_progress' => GuiStudioService::generatedRuntimeAllowedTransitions('operator', 'in_progress'),
    'qc_completed' => GuiStudioService::generatedRuntimeAllowedTransitions('qc', 'completed'),
    'dispatch_approved' => GuiStudioService::generatedRuntimeAllowedTransitions('dispatch', 'approved'),
    'can_edit_operator' => GuiStudioService::generatedRuntimeCanEdit('operator'),
    'can_edit_qc' => GuiStudioService::generatedRuntimeCanEdit('qc'),
    'role_map_admin' => GuiStudioService::mapUserRoleToDashboardType('platform_admin'),
    'role_map_unknown' => GuiStudioService::mapUserRoleToDashboardType('something-else'),
];
$studioEnabledBefore = GuiStudioService::isStudioAppEnabled('pkg_snap-runtime-1');
GuiStudioService::setStudioAppEnabled('pkg_snap-runtime-1', false);
$studioEnabledAfterDisable = GuiStudioService::isStudioAppEnabled('pkg_snap-runtime-1');
GuiStudioService::setStudioAppEnabled('pkg_snap-runtime-1', true);
$studioEnabledAfterEnable = GuiStudioService::isStudioAppEnabled('pkg_snap-runtime-1');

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
    'definitionsEnabled' => $definitionsEnabled,
    'definitionsAll' => $definitionsAll,
    'loadGeneratedModuleDefinition' => $loadedDefinition,
    'generatedRuntimeContract' => $runtimeContract,
    'generatedAppLifecycleEntries' => $lifecycleEntries,
    'listGeneratedAppsWithModules' => $appsWithModules,
    'studioRegistryApps' => $studioApps,
    'dashboardOperator' => $dashboardOperator,
    'dashboardQc' => $dashboardQc,
    'dashboardAdmin' => $dashboardAdmin,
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
    'definitionsEnabled' => '73d0e359ea72b5a407b77bef8f4ad46d556afed8428a1b0a66b753dc29ecda61',
    'definitionsAll' => '73d0e359ea72b5a407b77bef8f4ad46d556afed8428a1b0a66b753dc29ecda61',
    'loadGeneratedModuleDefinition' => 'c0f46677e15b1901b93348a13d0542b497f7d9a3cefe3dc29cee3baaf6f81ead',
    'generatedRuntimeContract' => 'd7618708cad24d953c5ac56990ac7970bbe61b8d0a2492e99fe9ccd533381d3f',
    'generatedAppLifecycleEntries' => '6e5191d797fe1f95afe380bc34475607887817b55f92303dd5d24eb4b4dd1c43',
    'listGeneratedAppsWithModules' => 'bd95f10d70014eb08a802ba4ccc43029617d6cfcf563c5a40d2c1753f327edec',
    'studioRegistryApps' => '5e01d6d04efb34f4ffb5c4ed200d45077bacf8fa636c50a83ad8110ab3689708',
    'dashboardOperator' => 'd416cad6a59718bf3aed0a68b84a7df5bcf4d578b218e3f0582ca45e0ac877e0',
    'dashboardQc' => 'a8d1171a99938357e3ded2a3d14f59031c86fcf2a48a7ff896086d8a9e67e728',
    'dashboardAdmin' => '03c26982a539e00284c5517127aef0b1c7bd464987041a7d4c064a22dac56402',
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

$check($persistGenerated === true, 'generated snapshot persists into isolated storage');
$check(count($definitionsEnabled) === 1 && ($definitionsEnabled[0]['app_key'] ?? '') === 'demo_app' && ($definitionsEnabled[0]['status'] ?? '') === 'enabled', 'enabled definitions include seeded module');
$check($definitionsAll === $definitionsEnabled && $definitionByKeys === ($definitionsEnabled[0] ?? null) && $definitionMissing === null, 'definition lookup by keys matches + missing is null');
$check($loadedDefinitionMissing === null && is_array($loadedDefinition) && ($loadedDefinition['metadata']['compile_id'] ?? '') === $compileId, 'loadGeneratedModuleDefinition resolves seeded module + missing null');
$runtimeIds = array_map(static fn (array $r): string => (string)($r['id'] ?? ''), (array)($runtimeData['rows'] ?? []));
$check($runtimeIds === ['row-1', 'row-2'], 'runtime data loads seeded rows');
$check(count((array)($runtimeSearch['rows'] ?? [])) === 1 && ($runtimeSearch['rows'][0]['id'] ?? '') === 'row-1', 'runtime data search filters rows');
$check(($runtimeEdit['edit_row']['id'] ?? '') === 'row-2', 'runtime data edit selection resolves row');
$check(($runtimeFlash['flash']['message'] ?? '') === 'saved' && $flashConsumed, 'runtime data surfaces + consumes route-matched flash');
$check($runtimeRoleCases === ['platform_admin' => 'admin', 'qc' => 'qc', 'operator' => 'operator', 'unknown' => 'read_only'], 'runtime role resolution cases');
$check($transitionCases === [
    'operator_draft' => ['in_progress'],
    'operator_in_progress' => [],
    'qc_completed' => ['approved'],
    'dispatch_approved' => ['dispatched'],
    'can_edit_operator' => true,
    'can_edit_qc' => false,
    'role_map_admin' => 'admin',
    'role_map_unknown' => 'operator',
], 'workflow transition + dashboard role mapping cases');
$check($studioEnabledBefore === true && $studioEnabledAfterDisable === false && $studioEnabledAfterEnable === true, 'studio registry enable/disable round-trips');
$opIds = array_map(static fn (array $t): string => (string)($t['id'] ?? ''), (array)($dashboardOperator['tasks'] ?? []));
$check(($dashboardOperator['kpis'] ?? null) === ['total_count' => 1, 'in_progress_count' => 1, 'overdue_count' => 1, 'near_sla_count' => 0, 'on_track_count' => 0] && $opIds === ['row-1'], 'operator dashboard shows overdue in-progress task');
$qcIds = array_map(static fn (array $t): string => (string)($t['id'] ?? ''), (array)($dashboardQc['tasks'] ?? []));
$check(($dashboardQc['kpis']['near_sla_count'] ?? null) === 1 && $qcIds === ['row-2'], 'qc dashboard shows near-breach completed task');
$adIds = array_map(static fn (array $t): string => (string)($t['id'] ?? ''), (array)($dashboardAdmin['tasks'] ?? []));
$check(count($adIds) === 2 && $adIds[0] === 'row-1', 'admin dashboard prioritizes overdue task first');

if (class_exists('Apps\\Studio\\Services\\GuiStudioGeneratedRuntimeReadService')) {
    $directDefinitions = \Apps\Studio\Services\GuiStudioGeneratedRuntimeReadService::generatedModuleDefinitions(true);
    $check($normalize($directDefinitions) === $normalize($definitionsEnabled), 'extracted service matches facade: generatedModuleDefinitions');
    $directDashboard = \Apps\Studio\Services\GuiStudioGeneratedRuntimeReadService::generatedDashboardData('operator', ['id' => 7, 'email' => 'op@example.test']);
    $normalizeDashboard = static function (mixed $value) use (&$normalize): mixed {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $item) {
                if (is_string($k) && preg_match('/(second|remaining|age|timestamp|_at$)/i', $k)) {
                    $out[$k] = '<volatile>';
                    continue;
                }
                $out[$k] = $normalize($item);
            }
            return $out;
        }
        return $value;
    };
    $check($normalizeDashboard($directDashboard) === $normalizeDashboard($dashboardOperator), 'extracted service matches facade: generatedDashboardData');
}

echo sprintf("Generated runtime reads characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
