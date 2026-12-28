<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService generated
 * apply-plan builder (Pass 265): context validation denials
 * (invalid/reserved app keys, unsafe routes), field normalization,
 * deterministic artifact set/hashes and compile identity.
 *
 * Runs against an isolated temp APP_ROOT so parent-compile and
 * target-exists lookups are deterministic. Locks current outputs
 * behind the facade, then asserts the extracted
 * GuiStudioGeneratedApplyPlanService matches exactly.
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
$probeRoot = getenv('APPLY_PLAN_PROBE_ROOT') ?: (sys_get_temp_dir() . '/gui-applyplan-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioGeneratedApplyPlanService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioGeneratedApplyPlanService.php';
}

use Apps\Studio\Services\GuiStudioService;

$validBundle = [
    'app_manifest' => ['app' => ['app_key' => 'demo_app', 'display_name' => '']],
    'module_manifest' => [
        'module' => ['app_key' => 'demo_app', 'module_key' => 'orders', 'module_type' => 'crud', 'display_name' => ''],
        'fields' => [
            ['key' => 'title', 'type' => 'string', 'label' => 'Title'],
            ['key' => 'qty', 'type' => 'int', 'default' => '0'],
            ['key' => 'sku', 'type' => 'select', 'default' => ''],
            ['key' => 'legacy', 'type' => 'banana'],
            ['key' => 'title', 'type' => 'string', 'label' => 'Duplicate Title'],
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

$validPlan = GuiStudioService::buildGeneratedApplyPlan($validBundle);

$invalidAppBundle = $validBundle;
$invalidAppBundle['app_manifest']['app']['app_key'] = 'Bad Key!';
$invalidAppPlan = GuiStudioService::buildGeneratedApplyPlan($invalidAppBundle);

$reservedBundle = $validBundle;
$reservedBundle['app_manifest']['app']['app_key'] = 'tmp';
$reservedPlan = GuiStudioService::buildGeneratedApplyPlan($reservedBundle);

$unsafeRouteBundle = $validBundle;
$unsafeRouteBundle['view_definition']['view']['route_path'] = '/ops/../evil';
$unsafeRoutePlan = GuiStudioService::buildGeneratedApplyPlan($unsafeRouteBundle);

$approvalPayload = GuiStudioService::buildApprovalPayload($validPlan, [
    'decision' => 'approved',
    'reason' => 'probe',
    'risk_acknowledged' => true,
    'approved_by' => 'probe-admin',
    'approved_at' => '2026-12-28T00:00:00+00:00',
]);

$outputs = [
    'validPlan' => $validPlan,
    'invalidAppPlan' => $invalidAppPlan,
    'reservedPlan' => $reservedPlan,
    'unsafeRoutePlan' => $unsafeRoutePlan,
    'approvalFromValidPlan' => $approvalPayload,
];

$hashOf = static function (mixed $value): string {
    return hash('sha256', (string)json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
};

if (getenv('SLICE_DUMP') === '1') {
    foreach ($outputs as $name => $output) {
        echo $name . ' => ' . $hashOf($output) . "\n";
    }
    exit(0);
}

$expectedHashes = [
    'validPlan' => '99356c6f4a53e112f8b40efc7b2d0e74b6f651188dadec9e241273080318267b',
    'invalidAppPlan' => 'd52b37d0e52c47b750e92faf29e160ec00a5dcbcd1b9104744336471dc683a7a',
    'reservedPlan' => 'd78b0c6b5c88a94a5cf845b2163eec62444ae63cb4ef531b4bb94db596b0c94c',
    'unsafeRoutePlan' => '388297a3dbf0b4925d16ecc5213c977e1b66ca64ce5154cd2053960380c8e1ec',
    'approvalFromValidPlan' => '16c9705bfb3ce3423fb70428333e6ba85952cdb61a34b1b6ea0cbd35cacc444d',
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

$context = is_array($validPlan['generated_context'] ?? null) ? $validPlan['generated_context'] : [];
$check(($context['errors'] ?? null) === [] && ($context['app_key'] ?? '') === 'demo_app' && ($context['module_key'] ?? '') === 'orders', 'generated context resolves valid bundle keys');
$check(($context['relative_path'] ?? '') === 'apps/Generated/demo_app/orders' && ($context['controller_class'] ?? '') === 'GeneratedDemoAppOrdersController' && ($context['provider_class'] ?? '') === 'OrdersProvider', 'generated context derives paths/classes');
$check(($context['route_path'] ?? '') === '/apps/demo-app/orders' && (($context['navigation']['order'] ?? null) === 50) && (($context['navigation']['priority'] ?? null) === 80), 'generated context keeps safe route + navigation defaults');

$fieldsByKey = [];
foreach ((array)($context['fields'] ?? []) as $field) {
    $fieldsByKey[(string)($field['key'] ?? '')] = $field;
}
$check(isset($fieldsByKey['title'], $fieldsByKey['qty'], $fieldsByKey['sku'], $fieldsByKey['legacy']) && count($fieldsByKey) === 4, 'generated fields dedupe by key');
$check(($fieldsByKey['qty']['type'] ?? '') === 'integer' && ($fieldsByKey['qty']['default'] ?? null) === '0', 'generated fields normalize int to integer');
$check(($fieldsByKey['sku']['options'] ?? null) === ['active', 'inactive'], 'generated fields default select options');
$check(($fieldsByKey['legacy']['type'] ?? '') === 'string', 'generated fields coerce unknown types to string');

$artifactTypes = array_map(static fn (array $a): string => (string)($a['artifact_type'] ?? ''), (array)($validPlan['artifacts'] ?? []));
$artifactRisks = array_map(static fn (array $a): string => (string)($a['risk_level'] ?? ''), (array)($validPlan['artifacts'] ?? []));
$check($artifactTypes === ['app', 'module', 'route', 'controller', 'service', 'view', 'navigation'], 'generated plan artifact types in order');
$check($artifactRisks === ['MEDIUM', 'MEDIUM', 'HIGH', 'HIGH', 'HIGH', 'MEDIUM', 'LOW'], 'generated plan artifact risk levels in order');
$check(str_starts_with((string)($validPlan['compile_meta']['compile_id'] ?? ''), 'compile:generated:') && str_starts_with((string)($validPlan['compile_meta']['bundle_hash'] ?? ''), 'generated:first-apply:'), 'generated plan compile identity derives from bundle hash');
$check(($validPlan['compile_meta']['parent_compile_id'] ?? null) === null, 'generated plan has no parent compile in isolated root');
$check(($validPlan['studio_project_id'] ?? '') === 'studio_project:generated:demo_app' && ($validPlan['studio_draft_id'] ?? '') === 'studio_draft:generated:demo_app:orders', 'generated plan project/draft ids derive from keys');

$check(in_array('invalid_generated_app_key', (array)($invalidAppPlan['generated_context']['errors'] ?? []), true) && ($invalidAppPlan['artifacts'] ?? null) === [] && ($invalidAppPlan['compile_meta']['compile_id'] ?? '') === 'compile:generated:first-apply:invalid', 'generated plan denies invalid app key with stub plan');
$check(in_array('reserved_generated_app_key', (array)($reservedPlan['generated_context']['errors'] ?? []), true) && ($reservedPlan['artifacts'] ?? null) === [], 'generated plan denies reserved app key');
$check(in_array('unsafe_generated_route_path', (array)($unsafeRoutePlan['generated_context']['errors'] ?? []), true) && ($unsafeRoutePlan['artifacts'] ?? null) === [], 'generated plan denies unsafe route path');
$check(($approvalPayload['total_artifacts'] ?? null) === 7 && ($approvalPayload['compile_id'] ?? '') === (string)($validPlan['compile_meta']['compile_id'] ?? ''), 'approval payload chains from generated plan');

if (class_exists('Apps\\Studio\\Services\\GuiStudioGeneratedApplyPlanService')) {
    $direct = \Apps\Studio\Services\GuiStudioGeneratedApplyPlanService::buildGeneratedApplyPlan($validBundle);
    $check($direct === $validPlan, 'extracted service matches facade: buildGeneratedApplyPlan');
    $directInvalid = \Apps\Studio\Services\GuiStudioGeneratedApplyPlanService::buildGeneratedApplyPlan($invalidAppBundle);
    $check($directInvalid === $invalidAppPlan, 'extracted service matches facade: invalid bundle denial');
}

echo sprintf("Generated apply-plan characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
