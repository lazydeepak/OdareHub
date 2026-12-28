<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService governed apply
 * execution engine (Pass 267): simulation-mode publish-gate denial,
 * transaction precondition denials (approval invalid, stale/tampered
 * snapshot hash, concurrent lock), partial-failure stop with
 * persisted failed apply record, successful apply with
 * post-publish verification, duplicate-apply idempotency, and the
 * apply -> rollback chain.
 *
 * Runs against an isolated temp APP_ROOT with seeded fixture files.
 * Snapshot/apply/rollback IDs (random preview UUIDs) and timestamps
 * are normalized before hashing. Set SLICE_DUMP=1 to re-print hashes.
 */

$root = dirname(__DIR__, 3);
$probeRoot = getenv('APPLY_PROBE_ROOT') ?: (sys_get_temp_dir() . '/gui-apply-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioApplyExecutionService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioApplyExecutionService.php';
}

use Apps\Studio\Services\GuiStudioService;

$demoDir = $probeRoot . '/apps/Demo';
mkdir($demoDir, 0775, true);
file_put_contents($demoDir . '/existing.php', 'original-content');
file_put_contents($demoDir . '/new.php', 'created-content');

$artifactUpdate = [
    'artifact_id' => 'upd-existing',
    'artifact_type' => 'service',
    'owning_app' => 'demo',
    'owning_module' => 'orders',
    'target_path' => 'apps/Demo/existing.php',
    'change_type' => 'update',
    'risk_level' => 'low',
    'ownership_scope' => 'managed',
    'content_hash' => 'h-upd',
];
$artifactCreate = [
    'artifact_id' => 'create-new',
    'artifact_type' => 'service',
    'owning_app' => 'demo',
    'owning_module' => 'orders',
    'target_path' => 'apps/Demo/new.php',
    'change_type' => 'create',
    'risk_level' => 'low',
    'ownership_scope' => 'managed',
    'content_hash' => 'h-create',
];
$artifactBlocked = [
    // Passes approval preconditions (not BLOCKED risk) but fails at
    // step execution (unmanaged ownership), exercising partial failure.
    'artifact_id' => 'z-unmanaged-create',
    'artifact_type' => 'service',
    'owning_app' => 'demo',
    'owning_module' => 'orders',
    'target_path' => 'apps/Demo/blocked.php',
    'change_type' => 'create',
    'risk_level' => 'low',
    'ownership_scope' => 'unmanaged',
    'content_hash' => 'h-blocked',
];

$approvalInput = [
    'decision' => 'approved',
    'reason' => 'probe apply',
    'risk_acknowledged' => true,
    'approved_by' => 'probe-admin',
    'approved_at' => '2026-12-28T00:00:00+00:00',
];

$buildSnapshotFor = static function (array $artifacts, string $compileId, bool $withPublishFields) use ($approvalInput): array {
    $compilePlan = [
        'compile_meta' => ['compile_id' => $compileId],
        'artifacts' => $artifacts,
    ];
    $payload = GuiStudioService::buildApprovalPayload($compilePlan, $approvalInput);
    if ($withPublishFields) {
        $payload['publish_approved'] = true;
        $payload['publish_gate_status'] = 'PASSED';
        $payload['publish_decision_id'] = 'dec-1';
        $payload['approval_timestamp'] = '2026-12-28T00:00:00+00:00';
    }
    return GuiStudioService::buildSnapshot($compilePlan, $payload);
};

$successSnapshot = $buildSnapshotFor([$artifactUpdate, $artifactCreate], 'compile-apply-success', true);
$noPublishSnapshot = $buildSnapshotFor([$artifactUpdate, $artifactCreate], 'compile-apply-success', false);
$partialSnapshot = $buildSnapshotFor([$artifactUpdate, $artifactBlocked], 'compile-apply-partial', true);

$simulationBlocked = GuiStudioService::applySnapshot($noPublishSnapshot);

$approvalInvalidSnapshot = $successSnapshot;
$approvalInvalidSnapshot['approval_valid'] = false;
$approvalInvalidResult = GuiStudioService::applyWithTransaction($approvalInvalidSnapshot);

$staleSnapshot = $successSnapshot;
$staleSnapshot['snapshot_hash'] = 'snapshot:tampered';
$staleHashResult = GuiStudioService::applyWithTransaction($staleSnapshot);

$safeSnapshotId = preg_replace('/[^a-zA-Z0-9\-_]/', '_', (string)$successSnapshot['snapshot_id']);
$lockPath = $probeRoot . '/storage/appstudio/.apply_lock_' . $safeSnapshotId . '.lock';
if (!is_dir(dirname($lockPath))) {
    mkdir(dirname($lockPath), 0775, true);
}
file_put_contents($lockPath, (string)getmypid());
$lockDeniedResult = GuiStudioService::applyWithTransaction($successSnapshot);
@unlink($lockPath);

$partialResult = GuiStudioService::applyWithTransaction($partialSnapshot);
$partialLoaded = GuiStudioService::loadApplyRecord((string)$partialResult['apply_id']);

$successResult = GuiStudioService::applyWithTransaction($successSnapshot);
$existingAfterApply = @file_get_contents($demoDir . '/existing.php');
$newAfterApply = @file_get_contents($demoDir . '/new.php');

$duplicateResult = GuiStudioService::applyWithTransaction($successSnapshot);

$rollbackResult = GuiStudioService::executeRollback($successResult);
$existingAfterRollback = @file_get_contents($demoDir . '/existing.php');
$newAfterRollbackExists = is_file($demoDir . '/new.php');

$normalizeVolatile = static function (mixed $value) use (&$normalizeVolatile): mixed {
    if (is_string($value)) {
        return preg_replace('/[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}/', '<uuid>', $value) ?? $value;
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = in_array($key, ['apply_id', 'snapshot_id', 'rollback_id', 'started_at', 'completed_at', 'verified_at', 'bound_at', 'captured_at', 'duplicate_of_apply_id'], true)
            ? '<volatile>'
            : $normalizeVolatile($item);
    }
    return $out;
};

$outputs = [
    'simulationBlocked' => $simulationBlocked,
    'approvalInvalid' => $approvalInvalidResult,
    'staleHash' => $staleHashResult,
    'lockDenied' => $lockDeniedResult,
    'partialFailure' => $partialResult,
    'partialLoadedSubset' => [
        'status' => $partialLoaded['status'] ?? null,
        'snapshot_id' => $partialLoaded['snapshot_id'] ?? null,
        'step_results' => array_map(static fn (array $s): array => [$s['artifact'] ?? null, $s['result'] ?? null, $s['message'] ?? null], (array)($partialLoaded['steps'] ?? [])),
    ],
    'successApply' => $successResult,
    'duplicateApply' => $duplicateResult,
    'rollbackAfterApply' => $rollbackResult,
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
    'simulationBlocked' => '5432a904c1cf1f4d8dad9405bc18516c571059b1ef21f0a2374ab6354aa2aaf9',
    'approvalInvalid' => '3797aad8a31a9fed8ad735e1819a1c371bb2ed5ed5feae78f3e7cb3a9d12d747',
    'staleHash' => 'caab009404f7089e5b6c64d4fc58a5eedd9847479be5ed3e459c4d8fadfae4fc',
    'lockDenied' => '069bcec511f0ed697f1a23f11d69b9eb8be3f42dfdf07c5c09ce5ac5df7d3014',
    'partialFailure' => '36b174f515fe08a341ce34950d4f376063ec6e7b0b89cd5c2c73e38f572faec2',
    'partialLoadedSubset' => 'a84f6df2807e6dc160b51099fec6c0ce96d11a1b7b75ca2c44edb238e227c40d',
    'successApply' => '8d7821be243ac731081c21860228930a6cdfb4eadf3eca3bf0db242ff67ed133',
    'duplicateApply' => '84663065c6378ed3f62db4c05297a99627ae20d29a35579317db54d24ff98398',
    'rollbackAfterApply' => '02ed40ffd2dc36923095eb16cd6a963d14675e0fa90b4e37e6ac80921063d673',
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

$check(($simulationBlocked['status'] ?? '') === 'BLOCKED' && ($simulationBlocked['can_apply'] ?? null) === false, 'simulation apply denies missing publish gate');
$check(($approvalInvalidResult['status'] ?? '') === 'FAILED' && ($approvalInvalidResult['precondition_failures'] ?? null) === ['approval_invalid'], 'apply transaction denies invalid approval');
$check(($staleHashResult['status'] ?? '') === 'FAILED' && ($staleHashResult['precondition_failures'] ?? null) === ['snapshot_hash_mismatch'] && (($staleHashResult['integrity']['verified'] ?? null) === false), 'apply transaction denies stale snapshot hash');
$check(($lockDeniedResult['status'] ?? '') === 'FAILED' && ($lockDeniedResult['precondition_failures'] ?? null) === ['concurrent_apply_in_progress'], 'apply transaction denies concurrent apply lock');
$check(($partialResult['status'] ?? '') === 'FAILED' && count((array)($partialResult['steps'] ?? [])) === 2 && (($partialResult['steps'][1]['message'] ?? '') === 'unsafe_ownership_blocked') && !isset($partialResult['post_publish_verification']), 'partial apply stops at unmanaged artifact without verification');
$check(($partialLoaded['status'] ?? '') === 'FAILED', 'failed apply record persists for audit history');
$check(($successResult['status'] ?? '') === 'APPLIED' && ($successResult['rollback_binding']['status'] ?? '') === 'bound_not_executed', 'successful apply binds rollback plan');
$check($existingAfterApply === 'original-content' && $newAfterApply === 'created-content', 'apply engine records steps without writing live files');
$verification = is_array($successResult['post_publish_verification'] ?? null) ? $successResult['post_publish_verification'] : [];
$check(($verification['summary'] ?? null) === ['total' => 5, 'passed' => 4, 'failed' => 1], 'post-publish verification reports missing decision record in isolated root');
$check(($duplicateResult['status'] ?? '') === 'FAILED' && ($duplicateResult['precondition_failures'] ?? null) === ['snapshot_already_applied'] && ($duplicateResult['duplicate_of_apply_id'] ?? null) === ($successResult['apply_id'] ?? null), 'duplicate apply is idempotently denied');
$check(($rollbackResult['status'] ?? '') === 'COMPLETED' && $existingAfterRollback === 'original-content' && $newAfterRollbackExists === false, 'apply rollback chain restores update and deletes create');

if (class_exists('Apps\\Studio\\Services\\GuiStudioApplyExecutionService')) {
    $directStale = \Apps\Studio\Services\GuiStudioApplyExecutionService::applyWithTransaction($staleSnapshot);
    $check($normalizeVolatile($directStale) === $normalizeVolatile($staleHashResult), 'extracted service matches facade: stale-hash denial');
}

echo sprintf("Governed apply execution characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
