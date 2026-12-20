<?php
declare(strict_types=1);

/**
 * Database-free characterization for AdminSurfaceNavigationService (Batch 3D-04).
 * Route runtime authority is seeded deterministically; no bootstrap or DB.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/app/Core/RouteRuntimeAuthority.php';
require_once $root . '/plugins/Base/Services/AdminSurfaceNavigationService.php';
require_once $root . '/plugins/Base/Controllers/RoleDashboardsController.php';

use App\Core\RouteRuntimeAuthority;
use Plugins\Base\Services\AdminSurfaceNavigationService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$noop = static fn(): null => null;
RouteRuntimeAuthority::seed([
    'GET' => [
        '/admin/settings' => $noop,
        '/admin/users' => $noop,
        '/admin/not-loaded' => $noop,
        '/ops/access-control' => $noop,
        '/ops/user-control' => $noop,
        '/ops/navigation-tree' => $noop,
    ],
]);

$fixtureRoot = sys_get_temp_dir() . '/admin-surface-' . bin2hex(random_bytes(4));
mkdir($fixtureRoot, 0775, true);
$write = static function (string $name, string $content) use ($fixtureRoot): string {
    $path = $fixtureRoot . '/' . $name;
    file_put_contents($path, $content);
    return $path;
};

$fixtures = [
    'missing' => $fixtureRoot . '/missing.json',
    'empty' => $write('empty.json', ''),
    'malformed' => $write('malformed.json', '{not-json'),
    'non_array' => $write('scalar.json', '"just-a-string"'),
    'no_surfaces' => $write('none.json', '{"admin_parent_surfaces": []}'),
    'malformed_entries' => $write('entries.json', '{"admin_parent_surfaces": ["x", null, {"url": ""}, {"url": "relative/path"}]}'),
    'denied_prefixes' => $write('denied.json', '{"admin_parent_surfaces": [{"url": "/ops/access-control/x"}, {"url": "/ops/user-control/y"}, {"url": "/ops/navigation-tree/z"}]}'),
    'unloaded_route' => $write('unloaded.json', '{"admin_parent_surfaces": [{"url": "/admin/not-loaded"}]}'),
    'valid_ordering' => $write('valid.json', '{"admin_parent_surfaces": [{"url": "/admin/users", "label": "", "priority": 2}, {"url": "/admin/settings", "label": "Settings", "priority": 1}, {"url": "/admin/settings", "label": "Duplicate", "priority": 0}]}'),
];

$out = [];
foreach ($fixtures as $label => $path) {
    $out[$label] = AdminSurfaceNavigationService::platformAdminParentSurfaces($path);
}

$check($out['missing'] === [] && $out['empty'] === [] && $out['malformed'] === [] && $out['non_array'] === [], 'unreadable, empty or malformed manifests return no links');
$check($out['no_surfaces'] === [] && $out['malformed_entries'] === [], 'absent or malformed surface entries return no links');
$check($out['denied_prefixes'] === [], 'operational and access-control prefixes are excluded');
$check($out['unloaded_route'] === [], 'routes not loaded in the runtime authority are excluded');
$check($out['valid_ordering'] === [], 'diagnostics-dependent surface URLs are filtered deterministically when app route diagnostics are unavailable');
$check(!str_contains(json_encode($out), '_priority'), 'internal priority key never leaks into output');

$delegate = new ReflectionMethod(Plugins\Base\Controllers\RoleDashboardsController::class, 'platformAdminParentSurfaces');
$check($delegate->invoke(null) === AdminSurfaceNavigationService::platformAdminParentSurfaces(), 'controller delegate matches the service for the default manifest');
$check(hash('sha256', json_encode($out)) === 'bf50a3d719be91a9b4e3001470fd3d6a31e3c833056bc28545266889f8bec2e5', 'fixture output matches the pinned characterization hash');

echo "\nAdmin surface navigation characterization: {$passed} passed, {$failed} failed\n";
echo 'OUTPUT_HASH=' . hash('sha256', json_encode($out)) . "\n";
exit($failed === 0 ? 0 : 1);
