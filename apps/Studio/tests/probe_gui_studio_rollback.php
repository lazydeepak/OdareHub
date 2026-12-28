<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService rollback slice
 * (Pass 266): rollback planning (action determination, backup
 * capture, reversible flags), governed rollback execution
 * (reverse-order steps, safe-path preflight denial, non-reversible
 * skips, delete/restore outcomes, stop-on-failure), apply binding
 * and safe-path classification.
 *
 * Runs against an isolated temp APP_ROOT with seeded fixture files.
 * Volatile values (random preview UUIDs, timestamps) are normalized
 * before hashing. Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
$probeRoot = getenv('ROLLBACK_PROBE_ROOT') ?: (sys_get_temp_dir() . '/gui-rollback-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioRollbackService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioRollbackService.php';
}

use Apps\Studio\Services\GuiStudioService;

$seedFixtures = static function () use ($probeRoot): void {
    $demoDir = $probeRoot . '/apps/Demo';
    if (!is_dir($demoDir)) {
        mkdir($demoDir, 0775, true);
    }
    file_put_contents($demoDir . '/existing.php', 'original-content');
    file_put_contents($demoDir . '/created.php', 'created-content');
};
$seedFixtures();

$snapshot = [
    'snapshot_id' => 'snap-rollback-1',
    'artifacts' => [
        ['artifact_id' => 'art-update', 'target_path' => 'apps/Demo/existing.php', 'change_type' => 'update', 'ownership_scope' => 'managed'],
        ['artifact_id' => 'art-create', 'target_path' => 'apps/Demo/created.php', 'change_type' => 'create', 'ownership_scope' => 'managed'],
        ['artifact_id' => 'art-unknown', 'target_path' => 'apps/Demo/u.php', 'change_type' => 'unknown', 'ownership_scope' => 'managed'],
        ['artifact_id' => 'art-unmanaged', 'target_path' => 'apps/Demo/existing.php', 'change_type' => 'update', 'ownership_scope' => 'unmanaged'],
    ],
];

$plan = GuiStudioService::buildRollbackPlan($snapshot);
$planSummary = GuiStudioService::summarizeRollback($plan);

$bindMethod = new ReflectionMethod(GuiStudioService::class, 'bindRollbackToApply');
$boundApply = $bindMethod->invoke(null, ['apply_id' => 'apply-1', 'snapshot_id' => 'snap-rollback-1'], $plan);

$safeMethod = new ReflectionMethod(GuiStudioService::class, 'isSafePath');
$safePathCases = [
    'apps/Demo/x.php' => $safeMethod->invoke(null, 'apps/Demo/x.php'),
    '/plugins/x.php' => $safeMethod->invoke(null, '/plugins/x.php'),
    'storage/appstudio/x.json' => $safeMethod->invoke(null, 'storage/appstudio/x.json'),
    'app/Core/x.php' => $safeMethod->invoke(null, 'app/Core/x.php'),
    '../etc/passwd' => $safeMethod->invoke(null, '../etc/passwd'),
    'public/index.php' => $safeMethod->invoke(null, 'public/index.php'),
];

$emptyApplyResult = GuiStudioService::executeRollback(['snapshot_id' => 'snap-rollback-1']);
$noBindingResult = GuiStudioService::executeRollback(['apply_id' => 'apply-1', 'snapshot_id' => 'snap-rollback-1']);
$unsafeResult = GuiStudioService::executeRollback([
    'apply_id' => 'apply-unsafe',
    'snapshot_id' => 'snap-rollback-1',
    'rollback_binding' => ['artifacts' => [
        ['artifact' => 'evil', 'target_path' => '../evil.php', 'rollback_action' => 'delete', 'reversible' => true],
    ]],
]);

$happyApply = [
    'apply_id' => 'apply-happy',
    'snapshot_id' => 'snap-rollback-1',
    'rollback_binding' => ['artifacts' => [
        ['artifact' => 'art-create', 'target_path' => 'apps/Demo/created.php', 'rollback_action' => 'delete', 'reversible' => true],
        ['artifact' => 'art-update', 'target_path' => 'apps/Demo/existing.php', 'rollback_action' => 'restore', 'reversible' => true, 'backup' => ['path' => 'apps/Demo/existing.php', 'content' => 'restored-content']],
        ['artifact' => 'art-noop', 'target_path' => 'apps/Demo/n.php', 'rollback_action' => 'noop', 'reversible' => false],
    ]],
];
$happyResult = GuiStudioService::executeRollback($happyApply);
$existingAfterRollback = @file_get_contents($probeRoot . '/apps/Demo/existing.php');
$createdAfterRollback = is_file($probeRoot . '/apps/Demo/created.php');

$failureResult = GuiStudioService::executeRollback([
    'apply_id' => 'apply-failure',
    'snapshot_id' => 'snap-rollback-1',
    'rollback_binding' => ['artifacts' => [
        ['artifact' => 'art-missing', 'target_path' => 'apps/Demo/missing.php', 'rollback_action' => 'delete', 'reversible' => true],
    ]],
]);

$noBackupResult = GuiStudioService::executeRollback([
    'apply_id' => 'apply-nobackup',
    'snapshot_id' => 'snap-rollback-1',
    'rollback_binding' => ['artifacts' => [
        ['artifact' => 'art-restore-nobackup', 'target_path' => 'apps/Demo/existing.php', 'rollback_action' => 'restore', 'reversible' => true, 'backup' => []],
    ]],
]);

$normalizeVolatile = static function (mixed $value) use (&$normalizeVolatile): mixed {
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = in_array($key, ['rollback_id', 'started_at', 'completed_at', 'bound_at', 'captured_at'], true)
            ? '<volatile>'
            : $normalizeVolatile($item);
    }
    return $out;
};

$outputs = [
    'buildRollbackPlan' => $plan,
    'summarizeRollback' => $planSummary,
    'bindRollbackToApply' => $boundApply,
    'safePathCases' => $safePathCases,
    'executeRollback_empty_apply' => $emptyApplyResult,
    'executeRollback_no_binding' => $noBindingResult,
    'executeRollback_unsafe_path' => $unsafeResult,
    'executeRollback_happy' => $happyResult,
    'executeRollback_failure' => $failureResult,
    'executeRollback_no_backup' => $noBackupResult,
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
    'buildRollbackPlan' => 'cb3b0ac49b7c7143e6b0b0bc08750a6fb6814f4cdf554e2bd659c322a9ee1295',
    'summarizeRollback' => '615a9adfd5a29942104476f4350fcb7197b55a68238bb012768338bfd07843d1',
    'bindRollbackToApply' => 'e87e84ea4f0c8d522a6c2a28783d2d9042dd61a9282e3ab354f3fce2756d3bc5',
    'safePathCases' => 'a79d364b56624bc8a151f64a16009657f8319ba78bf3445423754f8ab0989310',
    'executeRollback_empty_apply' => 'f50142547043d3fe1e71dc58d4679fd56ca4a355387388789d45151e4e974f83',
    'executeRollback_no_binding' => 'b4ddd5c2090578f10448c7287f6fa8f00d78f9d906662c5cfbf0df92857b133f',
    'executeRollback_unsafe_path' => '58dd201e70930801c983eee3724920089dcefe9d79f6a81a984301ebb973d644',
    'executeRollback_happy' => '289d8aba21be69d6aae4077353742f5dddf837e0f77c0aa830601b1b2f101656',
    'executeRollback_failure' => 'e209a5980cbd401063803d1c3c01a862d2b7f71232f53a882304d5ee33230f2b',
    'executeRollback_no_backup' => '0754760a99378506c5ab09df520c650c650ff1019fc9801fc02030dbe7ea5f3b',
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

$planArtifactsById = [];
foreach ((array)($plan['artifacts'] ?? []) as $row) {
    $planArtifactsById[(string)($row['artifact'] ?? '')] = $row;
}
$check(($planArtifactsById['art-update']['rollback_action'] ?? '') === 'restore' && ($planArtifactsById['art-update']['backup']['content'] ?? '') === 'original-content', 'rollback plan captures restore backup content');
$check(($planArtifactsById['art-create']['rollback_action'] ?? '') === 'delete' && ($planArtifactsById['art-create']['reversible'] ?? null) === true, 'rollback plan maps create to delete');
$check(($planArtifactsById['art-unknown']['rollback_action'] ?? '') === 'noop' && ($planArtifactsById['art-unknown']['reversible'] ?? null) === false, 'rollback plan marks unknown change non-reversible');
$check(($planArtifactsById['art-unmanaged']['reversible'] ?? null) === false, 'rollback plan marks unmanaged scope non-reversible');
$check($planSummary === ['total' => 4, 'reversible' => 2, 'non_reversible' => 2], 'rollback plan summary counts');
$check($safePathCases === [
    'apps/Demo/x.php' => true,
    '/plugins/x.php' => true,
    'storage/appstudio/x.json' => true,
    'app/Core/x.php' => false,
    '../etc/passwd' => false,
    'public/index.php' => false,
], 'safe path classification allows only app/plugin/storage prefixes');
$check(($emptyApplyResult['message'] ?? '') === 'invalid_apply_record' && ($emptyApplyResult['status'] ?? '') === 'FAILED', 'rollback execution denies empty apply id');
$check(($noBindingResult['message'] ?? '') === 'no_rollback_binding' && ($noBindingResult['status'] ?? '') === 'FAILED', 'rollback execution denies missing binding');
$check(($unsafeResult['message'] ?? '') === 'unsafe_path_detected' && ($unsafeResult['steps'] ?? null) === [], 'rollback execution denies unsafe binding paths before any step');
$check(($happyResult['status'] ?? '') === 'COMPLETED' && ($happyResult['summary'] ?? null) === ['total' => 3, 'done' => 3, 'failed' => 0, 'skipped' => 0], 'rollback execution completes reversed steps');
$happyStepArtifacts = array_map(static fn (array $s): string => (string)($s['artifact'] ?? ''), (array)($happyResult['steps'] ?? []));
$check($happyStepArtifacts === ['art-noop', 'art-update', 'art-create'], 'rollback execution runs steps in reverse order');
$check($existingAfterRollback === 'restored-content' && $createdAfterRollback === false, 'rollback execution restores backup content and deletes created file');
$check(($failureResult['status'] ?? '') === 'FAILED' && ($failureResult['message'] ?? '') === 'rollback_failed' && ($failureResult['summary'] ?? null) === ['total' => 1, 'done' => 0, 'failed' => 1, 'skipped' => 0], 'rollback execution stops and reports failure');
$check(($noBackupResult['status'] ?? '') === 'COMPLETED' && (($noBackupResult['steps'][0]['message'] ?? '') === 'no_backup_non_reversible'), 'rollback execution skips restore without backup');
$check(($boundApply['rollback_binding']['status'] ?? '') === 'bound_not_executed' && ($boundApply['rollback_binding']['rollback_id'] ?? '') === (string)($plan['rollback_id'] ?? ''), 'rollback binding records plan identity without executing');

if (class_exists('Apps\\Studio\\Services\\GuiStudioRollbackService')) {
    $seedFixtures();
    $directPlan = \Apps\Studio\Services\GuiStudioRollbackService::buildRollbackPlan($snapshot);
    $check($normalizeVolatile($directPlan) === $normalizeVolatile($plan), 'extracted service matches facade: buildRollbackPlan');
    $seedFixtures();
    $directHappy = \Apps\Studio\Services\GuiStudioRollbackService::executeRollback($happyApply);
    $check(
        $normalizeVolatile($directHappy) === $normalizeVolatile($happyResult)
        && @file_get_contents($probeRoot . '/apps/Demo/existing.php') === 'restored-content'
        && !is_file($probeRoot . '/apps/Demo/created.php'),
        'extracted service matches facade: executeRollback (reseeded)'
    );
}

echo sprintf("Rollback characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
