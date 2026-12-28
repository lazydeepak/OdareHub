<?php

declare(strict_types=1);

/**
 * Characterization probe for GuiStudioService generated-module
 * submission/workflow writes (Pass 275): authorized row save and
 * workflow transitions, read-only/validation/transition denials
 * leaving no partial state, lifecycle status commands with audit
 * log evidence, rollback-lock uninstall denial and successful
 * uninstall.
 *
 * Runs against an isolated temp APP_ROOT with seeded generated
 * module files, registry and runtime rows (JSON data file path —
 * no provider class file is seeded, exercising the JSON row path).
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = getenv('SUBMISSION_PROBE_ROOT') ?: dirname(__DIR__, 3);
$probeRoot = getenv('SUBMISSION_TMP') ?: (sys_get_temp_dir() . '/gui-submission-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioGeneratedModuleSubmissionService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioGeneratedModuleSubmissionService.php';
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
$snapshot = [
    'compile_id' => $compileId,
    'snapshot_id' => 'snap-submission-1',
    'snapshot_hash' => 'snapshot:submissionhash',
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

$dataDir = $probeRoot . '/storage/appstudio/generated_data/demo_app';
mkdir($dataDir, 0775, true);
$rowsFile = $dataDir . '/orders.json';
file_put_contents($rowsFile, (string)json_encode(['rows' => [
    [
        'id' => '11111111-1111-5111-8111-111111111111', 'title' => 'Alpha', 'qty' => '5', 'status' => 'draft',
        'created_at' => '2020-01-01T00:00:00+00:00', 'updated_at' => '2020-01-01T00:00:00+00:00',
        'history' => [],
    ],
    [
        'id' => '22222222-2222-5222-8222-222222222222', 'title' => 'Beta', 'qty' => '9', 'status' => 'in_progress',
        'created_at' => '2020-02-01T00:00:00+00:00', 'updated_at' => '2020-02-01T00:00:00+00:00',
        'history' => [['from_status' => 'draft', 'to_status' => 'in_progress', 'role' => 'operator', 'timestamp' => '2020-02-02T00:00:00+00:00']],
    ],
    [
        'id' => '33333333-3333-5333-8333-333333333333', 'title' => 'Gamma', 'qty' => '1', 'status' => 'completed',
        'created_at' => '2020-03-01T00:00:00+00:00', 'updated_at' => '2020-03-01T00:00:00+00:00',
        'history' => [],
    ],
]]));
$rowsHash = static fn (): string => hash_file('sha256', $rowsFile) ?: '';

$module = [
    'app_key' => 'demo_app',
    'module_key' => 'orders',
    'route_path' => '/apps/demo-app/orders',
    'fields' => [
        ['key' => 'title', 'type' => 'string', 'required' => true],
        ['key' => 'qty', 'type' => 'integer'],
        ['key' => 'sku', 'type' => 'select', 'options' => ['a', 'b']],
    ],
];
$operatorCtx = ['runtime_role' => 'operator', 'runtime_actor' => 'operator@example.test'];
$qcCtx = ['runtime_role' => 'qc', 'runtime_actor' => 'qc@example.test'];
$readOnlyCtx = ['runtime_role' => 'read_only', 'runtime_actor' => 'viewer@example.test'];

$hashBeforeDenials = $rowsHash();
$notEditable = GuiStudioService::handleGeneratedModuleSubmission([], ['title' => 'X'], $operatorCtx);
$readOnlyDenied = GuiStudioService::handleGeneratedModuleSubmission($module, ['row_id' => '44444444-4444-5444-8444-444444444444', 'title' => 'Nope'], $readOnlyCtx);
$validationDenied = GuiStudioService::handleGeneratedModuleSubmission($module, ['row_id' => '44444444-4444-5444-8444-444444444444', 'qty' => '3'], $operatorCtx);
$hashAfterDenials = $rowsHash();

$created = GuiStudioService::handleGeneratedModuleSubmission($module, ['row_id' => '44444444-4444-5444-8444-444444444444', 'title' => 'New Row', 'qty' => '-5', 'sku' => 'zzz'], $operatorCtx);
$updated = GuiStudioService::handleGeneratedModuleSubmission($module, ['row_id' => '11111111-1111-5111-8111-111111111111', 'title' => 'Alpha Updated', 'qty' => '7', 'sku' => 'b'], $operatorCtx);

$invalidPayload = GuiStudioService::handleGeneratedModuleSubmission($module, ['runtime_action' => 'workflow_transition', 'row_id' => '11111111-1111-5111-8111-111111111111'], $operatorCtx);
$invalidTransition = GuiStudioService::handleGeneratedModuleSubmission($module, ['runtime_action' => 'workflow_transition', 'row_id' => '11111111-1111-5111-8111-111111111111', 'target_status' => 'completed'], $operatorCtx);
$unauthorizedTransition = GuiStudioService::handleGeneratedModuleSubmission($module, ['runtime_action' => 'workflow_transition', 'row_id' => '22222222-2222-5222-8222-222222222222', 'target_status' => 'completed'], $operatorCtx);
$transitionOk = GuiStudioService::handleGeneratedModuleSubmission($module, ['runtime_action' => 'workflow_transition', 'row_id' => '11111111-1111-5111-8111-111111111111', 'target_status' => 'in_progress'], $operatorCtx);
$qcApproveOk = GuiStudioService::handleGeneratedModuleSubmission($module, ['runtime_action' => 'workflow_transition', 'row_id' => '33333333-3333-5333-8333-333333333333', 'target_status' => 'approved'], $qcCtx);

$rowsAfter = json_decode((string)file_get_contents($rowsFile), true);
$rowsById = [];
foreach ((array)($rowsAfter['rows'] ?? []) as $row) {
    $rowsById[(string)($row['id'] ?? '')] = $row;
}
$lastHistory = array_values((array)($rowsById['11111111-1111-5111-8111-111111111111']['history'] ?? []));
$lastHistoryEntry = $lastHistory[count($lastHistory) - 1] ?? [];

$lifecycleInvalid = GuiStudioService::setGeneratedAppLifecycleStatus('demo_app', 'bogus');
$lifecycleMissing = GuiStudioService::setGeneratedAppLifecycleStatus('missing_app', 'enabled');
$lifecycleDisabled = GuiStudioService::setGeneratedAppLifecycleStatus('demo_app', 'disabled');
$registryAfterDisable = GuiStudioService::loadGeneratedAppRegistry();
$lifecycleEnabled = GuiStudioService::setGeneratedAppLifecycleStatus('demo_app', 'enabled');
@unlink($probeRoot . '/apps/Generated/demo_app/orders/module.json');
$lifecycleEnableMissingFiles = GuiStudioService::setGeneratedAppLifecycleStatus('demo_app', 'enabled');
file_put_contents($probeRoot . '/apps/Generated/demo_app/orders/module.json', (string)json_encode(['schema_version' => 'studio.generated-module-contract.v1']));

$rollbackLockPath = $probeRoot . '/storage/appstudio/.generated_rollback.lock';
if (!is_dir(dirname($rollbackLockPath))) {
    mkdir(dirname($rollbackLockPath), 0775, true);
}
file_put_contents($rollbackLockPath, (string)getmypid());
$uninstallLocked = GuiStudioService::uninstallGeneratedApp('demo_app');
@unlink($rollbackLockPath);
$uninstallResult = GuiStudioService::uninstallGeneratedApp('demo_app');
$registryAfterUninstall = GuiStudioService::loadGeneratedAppRegistry();
$liveGoneAfterUninstall = !is_dir($probeRoot . '/apps/Generated/demo_app/orders');

$applyLog = (string)@file_get_contents($probeRoot . '/storage/appstudio/apply_log.ndjson');
$logEvents = [];
foreach (array_filter(explode("\n", trim($applyLog))) as $line) {
    $entry = json_decode($line, true);
    if (is_array($entry)) {
        $logEvents[] = (string)($entry['event'] ?? '');
    }
}

$normalize = static function (mixed $value) use (&$normalize): mixed {
    if (is_string($value)) {
        return str_replace(APP_ROOT, '<root>', $value);
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        if (is_string($key) && preg_match('/(^|_)(at|time|date|updated|created|timestamp|seconds|duration|label)(_|$)/i', $key)) {
            $out[$key] = '<volatile>';
            continue;
        }
        $out[$key] = $normalize($item);
    }
    return $out;
};

$outputs = [
    'notEditable' => $notEditable,
    'readOnlyDenied' => $readOnlyDenied,
    'validationDenied' => $validationDenied,
    'created' => $created,
    'updated' => $updated,
    'invalidPayload' => $invalidPayload,
    'invalidTransition' => $invalidTransition,
    'unauthorizedTransition' => $unauthorizedTransition,
    'transitionOk' => $transitionOk,
    'qcApproveOk' => $qcApproveOk,
    'lifecycleInvalid' => $lifecycleInvalid,
    'lifecycleMissing' => $lifecycleMissing,
    'lifecycleDisabled' => $lifecycleDisabled,
    'lifecycleEnabled' => $lifecycleEnabled,
    'lifecycleEnableMissingFiles' => $lifecycleEnableMissingFiles,
    'uninstallLocked' => $uninstallLocked,
    'uninstallResult' => $uninstallResult,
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
    'notEditable' => 'd4298852c52715499ab0770c85ad9dca16f98918ca6990504a454b99f723c8c5',
    'readOnlyDenied' => 'c18d54bb1b83d2dcca68545a00d3986dcd152e3af17fa1166b9c875232e09131',
    'validationDenied' => '6ce67d108529ab86822a9a4b44a326170c2aac2b7035ee85f147808b08f2cf0e',
    'created' => 'aafdf38fe8a14eaa05d65e31c8795c4591d39096cb2db4886601dd762e1561b9',
    'updated' => '3076321d603932e3b86c95ce7484083fdf80d934a81b47b67d5d25f15787d5e5',
    'invalidPayload' => '9ebd0f42a478f5b09fa6fafa78c51119f1d610fb4d99872b294101181f221529',
    'invalidTransition' => '9ebd0f42a478f5b09fa6fafa78c51119f1d610fb4d99872b294101181f221529',
    'unauthorizedTransition' => 'd9877fe1f97278d0fd1a56c3c0e4907e1c1a153863afc13d94b25ae1cb334ffa',
    'transitionOk' => '5fd3663b8b612ced2af588c9ff5b7732f8f7e40b7d89c1414d970537eb026288',
    'qcApproveOk' => '923f15ecbdd5514876a519f32dad8ede453a9c70cabbb60d61c2489c632e4ca1',
    'lifecycleInvalid' => '0edffd9fde395ae25d7295de489269b0e2734ebbdb56c4c8db8bc22512b6ebcd',
    'lifecycleMissing' => '13d6cf4191bfcaf3d8ec1a7211303c7a855346934884310956706b7b828771cc',
    'lifecycleDisabled' => '987b5c15822d92c7873f3d20f4799274909986ca7bd60354657d7d11c63b8c12',
    'lifecycleEnabled' => 'eff5f84bb8dacd20733a5ad83ed8daaa5b6ad8b3eb73f37128091313e9222ead',
    'lifecycleEnableMissingFiles' => 'ccbb6d933998adc1d4ec40a71e32545258b11b20b3f3a48604d2bedaff99f879',
    'uninstallLocked' => '0b43ff67aa248a069a08943a674661c205cd0e47552af5f73c962064d83a8f1e',
    'uninstallResult' => 'eb3a86bf0b0cd8f702a559469d1cfe96ba0c742085cfefaedc0dcb0718a5381f',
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

$check(($notEditable['message'] ?? '') === 'generated_module_not_editable' && ($readOnlyDenied['message'] ?? '') === 'runtime_read_only', 'submission denials for uneditable module and read-only role');
$check(($validationDenied['message'] ?? '') === 'missing_title', 'submission validation reports missing required field');
$check($hashBeforeDenials === $hashAfterDenials, 'denied submissions leave rows file byte-identical');
$check(($created['ok'] ?? null) === true && ($created['row_id'] ?? '') === '44444444-4444-5444-8444-444444444444' && ($rowsById['44444444-4444-5444-8444-444444444444']['qty'] ?? null) === '0' && ($rowsById['44444444-4444-5444-8444-444444444444']['sku'] ?? null) === 'a' && ($rowsById['44444444-4444-5444-8444-444444444444']['status'] ?? '') === 'draft', 'authorized create coerces integer/select values and persists draft row');
$check(($updated['ok'] ?? null) === true && ($rowsById['11111111-1111-5111-8111-111111111111']['title'] ?? '') === 'Alpha Updated' && ($rowsById['11111111-1111-5111-8111-111111111111']['created_at'] ?? '') === '2020-01-01T00:00:00+00:00', 'authorized update preserves created_at');
$check(($invalidPayload['message'] ?? '') === 'generated_workflow_transition_invalid', 'workflow transition without target normalizes to draft and is denied');
$check(($invalidTransition['message'] ?? '') === 'generated_workflow_transition_invalid', 'workflow transition denies illegal target');
$check(($unauthorizedTransition['message'] ?? '') === 'generated_workflow_transition_unauthorized', 'workflow transition denies unauthorized role');
$check(($transitionOk['ok'] ?? null) === true && ($rowsById['11111111-1111-5111-8111-111111111111']['status'] ?? '') === 'in_progress', 'operator workflow transition draft->in_progress persists');
$check(($lastHistoryEntry['from_status'] ?? '') === 'draft' && ($lastHistoryEntry['to_status'] ?? '') === 'in_progress' && ($lastHistoryEntry['role'] ?? '') === 'operator' && ($lastHistoryEntry['actor'] ?? '') === 'operator@example.test', 'workflow history records actor + transition');
$check(($qcApproveOk['ok'] ?? null) === true && ($rowsById['33333333-3333-5333-8333-333333333333']['status'] ?? '') === 'approved', 'qc workflow transition completed->approved persists');
$check(($lifecycleInvalid['message'] ?? '') === 'invalid_lifecycle_request' && ($lifecycleMissing['message'] ?? '') === 'app_not_found', 'lifecycle status denies invalid request and missing app');
$check(($lifecycleDisabled['ok'] ?? null) === true && (($registryAfterDisable['demo_app']['status'] ?? '') === 'disabled'), 'lifecycle disable persists registry status');
$check(($lifecycleEnabled['ok'] ?? null) === true, 'lifecycle enable succeeds with files present');
$check(($lifecycleEnableMissingFiles['message'] ?? '') === 'module_files_missing', 'lifecycle enable denied when module files missing');
$check(($uninstallLocked['message'] ?? '') === 'rollback_in_progress', 'uninstall denied while rollback lock held');
$check(($uninstallResult['status'] ?? '') === 'REMOVED' && ($uninstallResult['ok'] ?? null) === true && $liveGoneAfterUninstall && !isset($registryAfterUninstall['demo_app']), 'uninstall removes live tree and registry entry');
$check(in_array('lifecycle_disabled', $logEvents, true) && in_array('lifecycle_enabled', $logEvents, true) && in_array('lifecycle_removed', $logEvents, true), 'lifecycle commands append audit history events');

if (class_exists('Apps\\Studio\\Services\\GuiStudioGeneratedModuleSubmissionService')) {
    $directDenied = \Apps\Studio\Services\GuiStudioGeneratedModuleSubmissionService::handleGeneratedModuleSubmission($module, ['row_id' => '44444444-4444-5444-8444-444444444444', 'qty' => '3'], $operatorCtx);
    $check($normalize($directDenied) === $normalize($validationDenied), 'extracted service matches facade: validation denial');
    $directLifecycle = \Apps\Studio\Services\GuiStudioGeneratedModuleSubmissionService::setGeneratedAppLifecycleStatus('missing_app', 'enabled');
    $check($normalize($directLifecycle) === $normalize($lifecycleMissing), 'extracted service matches facade: lifecycle missing app');
}

echo sprintf("Module submission characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
