<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService approval/snapshot
 * planning slice (Pass 264): approval payload construction and
 * validation denials, snapshot integrity hash, execution simulation
 * actions (core-blocked / unsupported / unmanaged / precondition
 * failures) and publish-gate preconditions.
 *
 * Locks current outputs behind the GuiStudioService facade, then
 * asserts the extracted GuiStudioApprovalSnapshotService produces
 * identical outputs. Volatile values (random preview UUIDs and
 * gmdate created_at) are normalized before hashing; the snapshot
 * integrity hash itself is content-derived and asserted exactly.
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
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
require_once $root . '/apps/Studio/Services/GuiStudioService.php';
if (is_file($root . '/apps/Studio/Services/GuiStudioApprovalSnapshotService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioApprovalSnapshotService.php';
}

use Apps\Studio\Services\GuiStudioService;

$artifactCreate = [
    'artifact_id' => 'art-create',
    'artifact_type' => 'service',
    'owning_app' => 'demo',
    'owning_module' => 'orders',
    'target_path' => 'apps/Demo/Service.php',
    'change_type' => 'create',
    'risk_level' => 'low',
    'content_hash' => 'h-create',
    'human_diff_summary' => 'Create service',
];
$artifactHigh = [
    'artifact_id' => 'art-update-high',
    'artifact_type' => 'view',
    'owning_app' => 'demo',
    'owning_module' => 'orders',
    'target_path' => 'apps/Demo/view.php',
    'change_type' => 'update',
    'risk_level' => 'HIGH',
    'content_hash' => 'h-update',
    'risk_meta' => ['dominant_reason' => 'schema drift'],
    'human_diff_summary' => 'Update view',
];
$artifactCoreBlocked = [
    'artifact_id' => 'art-core-blocked',
    'artifact_type' => 'service',
    'owning_app' => 'core',
    'target_path' => 'app/Core/Thing.php',
    'change_type' => 'create',
    'risk_level' => 'BLOCKED',
    'content_hash' => 'h-core',
];
$artifactUnsupported = [
    'artifact_id' => 'art-unsupported',
    'artifact_type' => 'mystery_type',
    'owning_app' => 'demo',
    'target_path' => 'apps/Demo/x.php',
    'change_type' => 'update',
    'risk_level' => 'low',
    'content_hash' => 'h-unsupported',
];
$artifactUnmanaged = [
    'artifact_id' => 'art-unmanaged',
    'artifact_type' => 'service',
    'owning_app' => 'demo',
    'target_path' => 'apps/Demo/y.php',
    'change_type' => 'update',
    'risk_level' => 'low',
    'drift_status' => 'unmanaged',
    'content_hash' => 'h-unmanaged',
];

$compilePlan = [
    'compile_meta' => ['compile_id' => 'compile-test-1'],
    'artifacts' => [$artifactCreate, $artifactHigh, $artifactCoreBlocked, $artifactUnsupported, $artifactUnmanaged],
];
$changeIntelligence = [
    'changes' => [
        ['type' => 'field_removed', 'path' => 'module.fields.qty'],
        ['type' => 'field_added', 'path' => 'module.fields.sku'],
    ],
];

$approvalInput = [
    'decision' => 'approved',
    'reason' => 'looks good',
    'risk_acknowledged' => true,
    'approved_by' => 'probe-admin',
    'approved_at' => '2026-12-28T00:00:00+00:00',
];

$approvalPayload = GuiStudioService::buildApprovalPayload($compilePlan, $approvalInput, $changeIntelligence);
$approvalValidationBlocked = GuiStudioService::validateApproval($approvalPayload);
$approvalSummary = GuiStudioService::summarizeApproval($approvalPayload);

$validateNoAck = GuiStudioService::validateApproval([
    'decision' => 'approved',
    'high_risk_items' => [['artifact_id' => 'x']],
    'blocked_items' => [],
    'risk_acknowledged' => false,
    'reason' => '',
]);
$validateBadDecision = GuiStudioService::validateApproval(['decision' => 'bogus']);

$payloadForSnapshot = $approvalPayload;
$payloadForSnapshot['publish_approved'] = true;
$payloadForSnapshot['publish_gate_status'] = 'PASSED';
$payloadForSnapshot['publish_decision_id'] = 'dec-test-1';
$payloadForSnapshot['approval_timestamp'] = '2026-12-28T00:00:00+00:00';
$snapshot = GuiStudioService::buildSnapshot($compilePlan, $payloadForSnapshot);
$snapshotSummary = GuiStudioService::summarizeSnapshot($snapshot);
$executionBlocked = GuiStudioService::simulateExecution($snapshot);

$cleanCompilePlan = [
    'compile_meta' => ['compile_id' => 'compile-test-2'],
    'artifacts' => [$artifactCreate, $artifactHigh, $artifactUnsupported, $artifactUnmanaged],
];
$cleanPayload = GuiStudioService::buildApprovalPayload($cleanCompilePlan, $approvalInput);
$cleanValidation = GuiStudioService::validateApproval($cleanPayload);
$cleanPayloadForSnapshot = $cleanPayload;
$cleanPayloadForSnapshot['publish_approved'] = true;
$cleanPayloadForSnapshot['publish_gate_status'] = 'PASSED';
$cleanPayloadForSnapshot['publish_decision_id'] = 'dec-test-2';
$cleanPayloadForSnapshot['approval_timestamp'] = '2026-12-28T00:00:00+00:00';
$cleanSnapshot = GuiStudioService::buildSnapshot($cleanCompilePlan, $cleanPayloadForSnapshot);
$cleanExecution = GuiStudioService::simulateExecution($cleanSnapshot);

$gateEmptyFn = static function (): array {
    $m = new ReflectionMethod(GuiStudioService::class, 'publishGatePreconditionFailures');
    return $m->invoke(null, []);
};
$gateFullFn = static function (): array {
    $m = new ReflectionMethod(GuiStudioService::class, 'publishGatePreconditionFailures');
    return $m->invoke(null, [
        'publish_approved' => true,
        'publish_gate_status' => 'PASSED',
        'publish_decision_id' => 'dec-1',
        'approved_by' => 'admin',
        'approval_timestamp' => '2026-12-28T00:00:00+00:00',
    ]);
};
$gateFailuresEmpty = $gateEmptyFn();
$gateFailuresFull = $gateFullFn();

$normalizeVolatile = static function (mixed $value) use (&$normalizeVolatile): mixed {
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = in_array($key, ['snapshot_id', 'execution_id', 'created_at'], true)
            ? '<volatile>'
            : $normalizeVolatile($item);
    }
    return $out;
};

$outputs = [
    'buildApprovalPayload' => $approvalPayload,
    'validateApproval_blocked' => $approvalValidationBlocked,
    'validateApproval_no_ack' => $validateNoAck,
    'validateApproval_bad_decision' => $validateBadDecision,
    'summarizeApproval' => $approvalSummary,
    'buildSnapshot' => $snapshot,
    'summarizeSnapshot' => $snapshotSummary,
    'simulateExecution_blocked' => $executionBlocked,
    'cleanValidation' => $cleanValidation,
    'cleanSnapshot' => $cleanSnapshot,
    'cleanExecution' => $cleanExecution,
    'gateFailuresEmpty' => $gateFailuresEmpty,
    'gateFailuresFull' => $gateFailuresFull,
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
    'buildApprovalPayload' => '218402d82078c4e3af9debfa19917eceb580074377cad862ed97e42728f45ce2',
    'validateApproval_blocked' => '7d89b3cebdd53f18b4dee64118ff47efcc0e70a375ea70c29cf1f115dcec4b38',
    'validateApproval_no_ack' => 'aa22a1a9fc024e0e988a5af284b791fe759075909423737b297aa62f476f1b71',
    'validateApproval_bad_decision' => '354eff9cabe87fc9d1584674770575da72004ac11f8be09f770a909d1571586d',
    'summarizeApproval' => '3cc209eef5009488aa5685f67d75677f2341865dc2e7f56a8bd5f5884ee4e5df',
    'buildSnapshot' => '7808531fafafb0a8c1523baee9862da1873f49afbb66c28a466078a2abf18a95',
    'summarizeSnapshot' => '21fd621aadd4356f77da34dd59a04e2bab4665a93f7c6e5647d00e0a8d98dac9',
    'simulateExecution_blocked' => 'de60a4e3699657afe9c45b4099cd0c2744f30178b2f6ad50d72977203852afef',
    'cleanValidation' => 'd23ce2e0b8a12bc7fd6fc75c2c3a73a2eaeddc8976f068c0290dfc3d8761fa28',
    'cleanSnapshot' => '8d4566b55c360ad277a7684f1ad957718b6c2298ef6bdef6622277e7e50d1f00',
    'cleanExecution' => '67840a0ca883ae29932cbe5526057fbde1c1318919217270d949fa765a0a3c95',
    'gateFailuresEmpty' => '6739ae8dce943ab3b7de660bf1234d6e88d9ce6975b40e8bd9ee17cca98a3b0c',
    'gateFailuresFull' => '4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945',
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

$check(($approvalSummary['blocked_count'] ?? null) === 1 && ($approvalSummary['high_risk_count'] ?? null) === 2, 'approval summary counts high/blocked items');
$check(($approvalValidationBlocked['valid'] ?? null) === false && ($approvalValidationBlocked['errors'] ?? []) === ['ops.gui_studio.approval.error.blocked_present'], 'approval validation denies blocked items');
$expectedSnapshotHash = 'snapshot:' . hash('sha256', implode('|', [
    'compile-test-1',
    (string)($approvalPayload['approval_id'] ?? ''),
    'h-core', 'h-create', 'h-unmanaged', 'h-unsupported', 'h-update',
]));
$check(($snapshot['snapshot_hash'] ?? '') === $expectedSnapshotHash, 'snapshot integrity hash is content-derived');
$check((($snapshot['integrity']['hash_verified'] ?? null) === true), 'snapshot integrity hash verifies');
$check(($executionBlocked['status'] ?? '') === 'BLOCKED' && ($executionBlocked['can_execute'] ?? null) === false, 'execution simulation blocks when approval has blocked items');
$check(($cleanValidation['valid'] ?? null) === true, 'clean approval validates');
$check(($cleanExecution['status'] ?? '') === 'SIMULATED' && ($cleanExecution['can_execute'] ?? null) === true, 'clean execution simulates as executable');
$check(($cleanExecution['summary'] ?? null) === ['total' => 4, 'ok' => 2, 'skipped' => 2, 'blocked' => 0], 'clean execution summary counts actions');
$cleanResultsByArtifact = [];
foreach ((array)($cleanExecution['results'] ?? []) as $row) {
    $cleanResultsByArtifact[(string)($row['artifact'] ?? '')] = $row;
}
$check(($cleanResultsByArtifact['art-create']['reason'] ?? '') === 'simulation_create_only' && ($cleanResultsByArtifact['art-unsupported']['reason'] ?? '') === 'unsupported_artifact_type_skipped' && ($cleanResultsByArtifact['art-unmanaged']['reason'] ?? '') === 'unmanaged_drift_skipped', 'execution simulation reasons for create/unsupported/unmanaged');
$check($gateFailuresEmpty === ['publish_not_approved', 'publish_gate_not_passed', 'publish_decision_missing', 'approved_by_missing', 'approval_timestamp_missing'], 'publish gate preconditions list all failures for empty snapshot');
$check($gateFailuresFull === [], 'publish gate preconditions pass for complete snapshot');

if (class_exists('Apps\\Studio\\Services\\GuiStudioApprovalSnapshotService')) {
    $direct = \Apps\Studio\Services\GuiStudioApprovalSnapshotService::buildApprovalPayload($compilePlan, $approvalInput, $changeIntelligence);
    $check($normalizeVolatile($direct) === $normalizeVolatile($approvalPayload), 'extracted service matches facade: buildApprovalPayload');
    $directSnapshot = \Apps\Studio\Services\GuiStudioApprovalSnapshotService::buildSnapshot($compilePlan, $payloadForSnapshot);
    $check($normalizeVolatile($directSnapshot) === $normalizeVolatile($snapshot), 'extracted service matches facade: buildSnapshot');
    $directExecution = \Apps\Studio\Services\GuiStudioApprovalSnapshotService::simulateExecution($cleanSnapshot);
    $check($normalizeVolatile($directExecution) === $normalizeVolatile($cleanExecution), 'extracted service matches facade: simulateExecution');
    $directGate = \Apps\Studio\Services\GuiStudioApprovalSnapshotService::publishGatePreconditionFailures([]);
    $check($directGate === $gateFailuresEmpty, 'extracted service matches facade: publishGatePreconditionFailures');
}

echo sprintf("Approval/snapshot planning characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
