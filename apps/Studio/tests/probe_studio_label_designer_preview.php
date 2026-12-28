<?php
declare(strict_types=1);

/**
 * Characterization probe for the StudioController label-designer
 * preview model builder (Pass 272): workspace alias resolution,
 * session-flash consumption, discovery/readiness/dry-run
 * composition and CSRF token presence.
 *
 * Runs in-process against the repo tree (discovery services scan
 * shipped label resources deterministically). Absolute APP_ROOT
 * paths, CSRF tokens and timestamp-like values are normalized
 * before hashing. Set SLICE_DUMP=1 to re-print the hashes.
 */

$root = getenv('STUDIO_LABEL_PROBE_ROOT') ?: dirname(__DIR__, 3);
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
if (is_file($root . '/apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewModelService.php')) {
    require_once $root . '/apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewModelService.php';
}

use Apps\Studio\Controllers\StudioController;

$_SESSION = [];
\App\Core\Auth::bootSession();

$buildModel = static function (): array {
    $m = new ReflectionMethod(StudioController::class, 'buildLabelDesignerPreviewModel');
    return $m->invoke(null);
};

$_GET = [];
$_SESSION['studio_label_designer_flash'] = [];
$_SESSION['studio_label_designer_preview'] = [];
$defaultModel = $buildModel();

$_GET = ['workspace' => 'contexts'];
$_SESSION['studio_label_designer_flash'] = ['message' => 'probe-flash'];
$_SESSION['studio_label_designer_preview'] = ['rule_count' => 3, 'resolved_fields' => [['key' => 'sku']]];
$aliasModel = $buildModel();
$flashConsumed = !isset($_SESSION['studio_label_designer_flash']) && !isset($_SESSION['studio_label_designer_preview']);

$_GET = ['workspace' => 'bogus-workspace'];
$_SESSION['studio_label_designer_flash'] = [];
$invalidModel = $buildModel();

$normalize = static function (mixed $value) use (&$normalize): mixed {
    if (is_string($value)) {
        $value = str_replace(APP_ROOT, '<root>', $value);
        return preg_replace('/\b[0-9a-f]{32}\b/', '<csrf>', $value) ?? $value;
    }
    if (!is_array($value)) {
        return $value;
    }
    $out = [];
    foreach ($value as $key => $item) {
        if (is_string($key) && preg_match('/(_at|_time|timestamp|generated_at)$/i', $key)) {
            $out[$key] = '<volatile>';
            continue;
        }
        $out[$key] = $normalize($item);
    }
    return $out;
};

$outputs = [
    'defaultModel' => $defaultModel,
    'aliasModel' => $aliasModel,
    'invalidWorkspaceModel' => $invalidModel,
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
    'defaultModel' => 'deafc3bbc0d3be3d88d3b4e0a3eb8883340eeb7596064b265b84a72c1b6562e5',
    'aliasModel' => '0d489a0ebc94e24083c28b5a9a196d1273e2c2407a83965f1764f1ffed3c745a',
    'invalidWorkspaceModel' => 'deafc3bbc0d3be3d88d3b4e0a3eb8883340eeb7596064b265b84a72c1b6562e5',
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

$check(($defaultModel['label_active_workspace'] ?? '') === 'overview', 'default workspace resolves overview');
$check(($aliasModel['label_active_workspace'] ?? '') === 'build', 'contexts alias resolves to build workspace');
$check(($invalidModel['label_active_workspace'] ?? '') === 'overview', 'invalid workspace falls back to overview');
$check(($aliasModel['label_designer_flash']['message'] ?? '') === 'probe-flash' && $flashConsumed, 'session flash is surfaced once and consumed');
$check(($aliasModel['label_preview_rule_count'] ?? null) === 3, 'session preview result surfaces rule count');
$check(($defaultModel['defaults']['copies'] ?? null) === 8 && ($defaultModel['print_route'] ?? '') === '/qr/product/label', 'reference implementation defaults preserved');
$check(is_string($defaultModel['csrf'] ?? null) && strlen((string)$defaultModel['csrf']) === 32, 'model carries csrf token');
$check(is_array($defaultModel['label_resource_discovery'] ?? null) && is_array($defaultModel['label_existing_contexts'] ?? null), 'model carries discovery + existing resources');

if (class_exists('Apps\\Studio\\Tools\\LabelDesigner\\Services\\LabelDesignerPreviewModelService')) {
    $_GET = [];
    $_SESSION['studio_label_designer_flash'] = [];
    $_SESSION['studio_label_designer_preview'] = [];
    $direct = \Apps\Studio\Tools\LabelDesigner\Services\LabelDesignerPreviewModelService::buildLabelDesignerPreviewModel();
    $check($normalize($direct) === $normalize($defaultModel), 'extracted service matches controller: buildLabelDesignerPreviewModel');
}

echo sprintf("Label-designer preview characterization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
