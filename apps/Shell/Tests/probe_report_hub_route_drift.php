<?php

declare(strict_types=1);

/**
 * Report Hub route-map drift check (Slice D, Pass 416).
 *
 * Executes the actual owner route-registration code (app + module
 * routes.php files) into the real App\Core\Router, then verifies every
 * action advertised by ReportHubService::ROUTES maps to a registered
 * GET route. This is runtime registration evidence — not string
 * matching against source text. A deliberately invalid mapping can be
 * injected for negative verification:
 *
 *   php apps/Shell/Tests/probe_report_hub_route_drift.php --inject-invalid
 *   (expected: FAIL on the synthetic path, exit 1)
 *
 * Parameter assumption rule: advertised hub actions must be bare paths
 * (no query string); destinations that require parameters (e.g.
 * Procurement export ?category=) must not be advertised as bare actions.
 */

$root = dirname(__DIR__, 3);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}

require_once APP_ROOT . '/vendor/autoload.php';
require_once APP_ROOT . '/apps/Shell/Services/ReportHubService.php';

use App\Core\Router;
use App\Core\View;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$router = new Router();
$view = new View(APP_ROOT . '/public/views');

$routeFiles = [
    '/apps/Manufacturing/routes.php',
    '/apps/Platform/routes.php',
    '/apps/SBAIO/routes.php',
    '/apps/Procurement/routes.php',
    '/apps/Hr/routes.php',
];
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/*/routes.php') ?: [] as $file) {
    $routeFiles[] = substr($file, strlen(APP_ROOT));
}
foreach ([
    '/apps/Platform/modules/Organization/routes.php',
    '/apps/Platform/modules/QRCode/routes.php',
    '/apps/SBAIO/modules/Customers/routes.php',
    '/apps/SBAIO/modules/Expenses/routes.php',
    '/apps/SBAIO/modules/Notices/routes.php',
    '/apps/SBAIO/modules/Payroll/routes.php',
    '/apps/SBAIO/modules/Sales/routes.php',
    '/apps/SBAIO/modules/Tasks/routes.php',
    '/apps/SBAIO/modules/Timecards/routes.php',
    '/apps/Hr/modules/Attendance/routes.php',
    '/apps/Hr/modules/Leave/routes.php',
    '/apps/Hr/modules/Schedules/routes.php',
    '/apps/Hr/modules/Staff/routes.php',
] as $relative) {
    $routeFiles[] = $relative;
}

$loadFailures = [];
foreach (array_unique($routeFiles) as $relative) {
    $file = APP_ROOT . $relative;
    if (!is_file($file)) {
        $loadFailures[] = $relative . ' (missing)';
        continue;
    }
    try {
        require $file;
    } catch (\Throwable $e) {
        $loadFailures[] = $relative . ' (' . get_class($e) . ': ' . $e->getMessage() . ')';
    }
}
foreach ($loadFailures as $failure) {
    $assert(false, 'route file loads in probe: ' . $failure);
}

$registered = $router->listRoutes()['GET'] ?? [];
$assert($registered !== [], 'router collected GET registrations from owner route files (' . count($registered) . ' GET routes)');

$routesConst = (new ReflectionClass(\Apps\Shell\Services\ReportHubService::class))
    ->getReflectionConstant('ROUTES');
$routeMap = $routesConst ? (array)$routesConst->getValue() : [];

if (in_array('--inject-invalid', $argv ?? [], true)) {
    $routeMap['manufacturing.bogus_drift_check'] = ['view' => '/apps/manufacturing/bogus-drift-check/report'];
    echo "NOTE: --inject-invalid active; the synthetic mapping MUST fail below.\n";
}

$checkedActions = 0;
foreach ($routeMap as $reportKey => $actions) {
    foreach ((array)$actions as $action => $path) {
        $checkedActions++;
        $pathText = (string)$path;
        $bare = str_starts_with($pathText, '/') && !str_contains($pathText, '?') && !str_contains($pathText, '#');
        $normalized = '/' . ltrim($pathText, '/');
        $normalized = rtrim($normalized, '/') ?: '/';
        $assert(
            $bare && isset($registered[$normalized]),
            $reportKey . ' ' . $action . ' -> ' . $pathText . ' is a registered GET route'
        );
    }
}
$assert($checkedActions > 0, 'hub route map advertises actions (' . $checkedActions . ' checked)');

$procurement = \Apps\Shell\Services\ReportHubService::routesFor('procurement.report.overview');
$assert(is_array($procurement) && isset($procurement['view']) && !isset($procurement['export']), 'procurement category-dependent export is not advertised as a bare CSV action');

$assert(isset($registered['/machines/report']) && isset($registered['/machines/export']), 'legacy machines report/export routes remain registered (Slice A)');

echo "\nReport hub route drift probe: {$passed} passed, {$failed} failed ({$checkedActions} actions checked)\n";
exit($failed > 0 ? 1 : 0);
