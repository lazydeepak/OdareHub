<?php

declare(strict_types=1);

/**
 * Characterization probe for the GuiStudioService first-apply
 * orchestration (Pass 269): upgrade-required and stale-hash /
 * approval precondition denials, successful temp-tree staging and
 * live commit with snapshot persistence + registry versioning +
 * post-publish verification, duplicate-apply denial, generated
 * rollback restoration (with lock denial and missing-snapshot
 * denial), and temp-tree cleanup.
 *
 * Runs against an isolated temp APP_ROOT. Random preview UUIDs and
 * timestamps are normalized before hashing; file-state assertions
 * cover live/tmp/registry/storage outcomes.
 * Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = dirname(__DIR__, 3);
$probeRoot = getenv('GENERATED_APPLY_PROBE_ROOT') ?: (sys_get_temp_dir() . '/gui-generated-apply-probe-' . bin2hex(random_bytes(4)));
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
if (is_file($root . '/apps/Studio/Services/GuiStudioGeneratedApplyService.php')) {
    require_once $root . '/apps/Studio/Services/GuiStudioGeneratedApplyService.php';
}

use Apps\Studio\Services\GuiStudioService;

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

$compilePlan = GuiStudioService::buildGeneratedApplyPlan($bundle);
$compileId = (string)($compilePlan['compile_meta']['compile_id'] ?? '');

$buildSnapshot = static function (array $inputOverrides = [], array $mutate = []) use ($compilePlan): array {
    $input = array_merge([
        'decision' => 'approved',
        'reason' => 'probe first apply',
        'risk_acknowledged' => true,
        'approved_by' => 'probe-admin',
        'approved_at' => '2026-12-28T00:00:00+00:00',
    ], $inputOverrides);
    $payload = GuiStudioService::buildApprovalPayload($compilePlan, $input);
    $payload['publish_approved'] = true;
    $payload['publish_gate_status'] = 'PASSED';
    $payload['publish_decision_id'] = 'dec-1';
    $payload['approval_timestamp'] = '2026-12-28T00:00:00+00:00';
    $snapshot = GuiStudioService::buildSnapshot($compilePlan, $payload);
    foreach ($mutate as $key => $value) {
        $snapshot[$key] = $value;
    }
    return $snapshot;
};

$removeTree = static function (string $path): void {
    if (!is_dir($path)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($path);
};

$liveRel = 'apps/Generated/demo_app/orders';
$liveAbs = $probeRoot . '/' . $liveRel;
$safeCompileId = trim((string)preg_replace('/[^a-zA-Z0-9_\-]/', '_', $compileId), '_-');
$tmpRel = 'apps/Generated/tmp/' . $safeCompileId;

// --- Upgrade-required denial: foreign live tree present ---
mkdir($liveAbs, 0775, true);
file_put_contents($liveAbs . '/manifest.json', (string)json_encode(['generator_id' => 'foreign', 'app_key' => 'demo_app', 'module_key' => 'orders']));
file_put_contents($liveAbs . '/keep.txt', 'keep-me');
$upgradeDenied = GuiStudioService::applyGeneratedSnapshot($buildSnapshot(), $bundle);
$foreignKeepAfterDenial = @file_get_contents($liveAbs . '/keep.txt');
$removeTree($liveAbs);

// --- Stale-hash denial (live absent) ---
$staleDenied = GuiStudioService::applyGeneratedSnapshot($buildSnapshot([], ['snapshot_hash' => 'snapshot:tampered']), $bundle);

// --- Approval denial (decision rejected) ---
$approvalDenied = GuiStudioService::applyGeneratedSnapshot($buildSnapshot(['decision' => 'rejected']), $bundle);
$liveAbsentAfterDenials = !is_dir($liveAbs) && !is_dir($probeRoot . '/' . $tmpRel);

// --- Successful first apply ---
$successSnapshot = $buildSnapshot();
$successResult = GuiStudioService::applyGeneratedSnapshot($successSnapshot, $bundle);
$liveManifest = json_decode((string)@file_get_contents($liveAbs . '/manifest.json'), true);
$liveRoutesBeforeTamper = (string)@file_get_contents($liveAbs . '/routes.php');
$liveFileCount = 0;
foreach (glob($liveAbs . '/*') ?: [] as $entry) {
    $liveFileCount++;
}
$appManifestExists = is_file($probeRoot . '/apps/Generated/demo_app/manifest.json');
$appStylesExists = is_file($probeRoot . '/apps/Generated/demo_app/styles.css');
$tmpGoneAfterCommit = !is_dir($probeRoot . '/' . $tmpRel);
$registryData = json_decode((string)@file_get_contents($probeRoot . '/storage/appstudio/apps_registry.json'), true);
$registryEntry = is_array($registryData['demo_app'] ?? null) ? $registryData['demo_app'] : [];
$loadedApply = GuiStudioService::loadApplyRecord((string)$successResult['apply_id']);

// --- Duplicate denial ---
$duplicateDenied = GuiStudioService::applyGeneratedSnapshot($successSnapshot, $bundle);

// --- Rollback lock denial ---
$rollbackLockPath = $probeRoot . '/storage/appstudio/.generated_rollback.lock';
if (!is_dir(dirname($rollbackLockPath))) {
    mkdir(dirname($rollbackLockPath), 0775, true);
}
file_put_contents($rollbackLockPath, (string)getmypid());
$rollbackLocked = GuiStudioService::rollbackGeneratedSnapshot($compileId);
@unlink($rollbackLockPath);

// --- Tamper live tree, then generated rollback restores it ---
file_put_contents($liveAbs . '/routes.php', 'tampered');
@unlink($liveAbs . '/lang/ne.php');
$rollbackResult = GuiStudioService::rollbackGeneratedSnapshot($compileId);
$liveRoutesAfterRollback = (string)@file_get_contents($liveAbs . '/routes.php');
$liveNeAfterRollback = is_file($liveAbs . '/lang/ne.php');
$restoreTmpRel = 'apps/Generated/tmp/rollback_restore_' . $safeCompileId;
$backupTmpRel = 'apps/Generated/tmp/rollback_backup_' . $safeCompileId;
$rollbackTempCleaned = !is_dir($probeRoot . '/' . $restoreTmpRel) && !is_dir($probeRoot . '/' . $backupTmpRel);

// --- Missing snapshot rollback denial ---
$rollbackMissing = GuiStudioService::rollbackGeneratedSnapshot('compile:generated:missing');

$normalizeVolatile = static function (mixed $value) use (&$normalizeVolatile): mixed {
    if (is_string($value)) {
        return preg_replace('/[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}/', '<uuid>', $value) ?? $value;
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        $out[$key] = in_array($key, ['apply_id', 'snapshot_id', 'rollback_id', 'started_at', 'completed_at', 'verified_at'], true)
            ? '<volatile>'
            : $normalizeVolatile($item);
    }
    return $out;
};

$outputs = [
    'upgradeDenied' => $upgradeDenied,
    'staleDenied' => $staleDenied,
    'approvalDenied' => $approvalDenied,
    'successApply' => $successResult,
    'duplicateDenied' => $duplicateDenied,
    'rollbackLocked' => $rollbackLocked,
    'rollbackResult' => $rollbackResult,
    'rollbackMissing' => $rollbackMissing,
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
    'upgradeDenied' => '33ff0328466661d0d80443bcd8efabeede0983419609fdfb90f38bffa75fc49f',
    'staleDenied' => '6c6413b0f236faf1b23b7ed77b45872088cd06dba3fb51bb547b9c427e9cc914',
    'approvalDenied' => 'bcefae9c176059742ba3b153bec405ea39e6909ccf41866bbb4ae1fa2b21130c',
    'successApply' => '182c8f8e5d65fe3bd3fac85ff510d5efd3c0960b30fe758e466ac637ce074625',
    'duplicateDenied' => 'ebc301aa64f62ae1bc23d13f2c419bcfc9b746c63a8b994d4014ee3f10a81b5a',
    'rollbackLocked' => '3b4f6f70162894c1c7e07049ee21fb7102383ae8d106b8d364f38f8f6a5aa84a',
    'rollbackResult' => '88c3606a68c584f84db304d32c8c063d0b1472572c6ba13d5ad0c4b306472ec1',
    'rollbackMissing' => '3bd996d7436e88fa42e1b4b0649984af2950a5dbfa9086a2e523b77e539f747c',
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

$check(($upgradeDenied['status'] ?? '') === 'FAILED' && ($upgradeDenied['precondition_failures'] ?? null) === ['upgrade_required'] && $foreignKeepAfterDenial === 'keep-me', 'first apply denies foreign live tree as upgrade-required');
$check(($staleDenied['precondition_failures'] ?? null) === ['snapshot_hash_mismatch'], 'first apply denies stale snapshot hash');
$check(($approvalDenied['precondition_failures'] ?? null) === ['decision_not_approved'], 'first apply denies rejected decision');
$check($liveAbsentAfterDenials === true, 'denied first applies leave no live or temp tree');
$check(($successResult['status'] ?? '') === 'APPLIED' && ($successResult['snapshot_persisted'] ?? null) === true && ($successResult['registry_updated'] ?? null) === true, 'first apply commits and persists snapshot + registry');
$check(count((array)($successResult['steps'] ?? [])) === 13, 'first apply stages 11 files + commit + persist steps');
$check(($liveManifest['compile_id'] ?? '') === $compileId && ($liveManifest['generator_id'] ?? '') === 'erp_app_studio.first_apply.v1', 'live manifest carries compile identity');
$check($appManifestExists && $appStylesExists && $tmpGoneAfterCommit, 'first apply writes app files and consumes temp tree');
$check(($registryEntry['current_version'] ?? '') === $compileId && ($registryEntry['publish_decision_id'] ?? '') === 'dec-1', 'registry version records compile + publish decision');
$check(($loadedApply['status'] ?? '') === 'APPLIED', 'successful apply record persists for history');
$verification = is_array($successResult['post_publish_verification'] ?? null) ? $successResult['post_publish_verification'] : [];
$check(($verification['scope'] ?? '') === 'generated' && ($verification['summary']['failed'] ?? null) === 1, 'generated verification fails only on missing publish decision record');
$check(($duplicateDenied['precondition_failures'] ?? null) === ['snapshot_already_applied'], 'duplicate first apply denied by live compile identity');
$check(($rollbackLocked['status'] ?? '') === 'FAILED' && ($rollbackLocked['precondition_failures'] ?? null) === ['rollback_in_progress'], 'generated rollback denied while rollback lock held');
$check(($rollbackResult['status'] ?? '') === 'COMPLETED' && ($rollbackResult['message'] ?? '') === 'rollback_completed', 'generated rollback completes restoration');
$check($liveRoutesAfterRollback === $liveRoutesBeforeTamper && $liveRoutesBeforeTamper !== '' && $liveRoutesAfterRollback !== 'tampered', 'generated rollback restores tampered live file content');
$check($liveNeAfterRollback === true && $rollbackTempCleaned === true, 'generated rollback restores deleted file and cleans temp trees');
$check(($rollbackMissing['status'] ?? '') === 'FAILED' && ($rollbackMissing['precondition_failures'] ?? null) === ['snapshot_not_found', 'invalid_snapshot_context', 'unsafe_live_path', 'unsafe_route_path'], 'generated rollback denies missing snapshot with full precondition list');

if (class_exists('Apps\\Studio\\Services\\GuiStudioGeneratedApplyService')) {
    $directDuplicate = \Apps\Studio\Services\GuiStudioGeneratedApplyService::applyGeneratedSnapshot($successSnapshot, $bundle);
    $check($normalizeVolatile($directDuplicate) === $normalizeVolatile($duplicateDenied), 'extracted service matches facade: duplicate denial');
}

echo sprintf("Generated first-apply characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
