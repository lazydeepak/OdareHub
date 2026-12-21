<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-DEMAND-GENERATOR-GET-FIX-01.
 *
 * Asserts that the demand debug GET endpoint is strictly read-only:
 * no query parameter reaches the dry-run argument, the controller never
 * reads `apply`, the generator's dry-run path cannot call ensureSchema()
 * or any write/upsert branch, and route authorization is preserved.
 * No database is contacted; runtime qualification remains deferred.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);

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

// --- Route: GET preserved, authorization kept, no mutation endpoint ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/Routes/demands.php');
$routeNeedle = "\$router->get('/manufacturing/demands/debug-generate-work-executions'";
$routeStart = strpos($routes, $routeNeedle);
$check($routeStart !== false, 'read-only inspection route is registered as GET');
$routeBody = $routeStart === false ? '' : substr($routes, $routeStart, 300);
$check(str_contains($routeBody, "Auth::requireRouteAccess('/manufacturing/demands')"),
    'route authorization is preserved');
$check(!str_contains($routes, "\$router->post('/manufacturing/demands/debug-generate-work-executions'"),
    'no new mutation endpoint was added');

// --- Controller: no GET-controlled apply path ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/DemandController.php');
$methodStart = (int)strpos($controller, 'public static function debugGenerateWorkExecutions');
$methodEnd = (int)strpos($controller, 'public static function debugGenerateUpstreamSupply', $methodStart);
$method = substr($controller, $methodStart, $methodEnd - $methodStart);
$check(!str_contains($method, 'apply'), 'controller never reads an apply parameter');
$check(!str_contains($method, '$_GET[\'apply\']'), 'GET cannot reach the dry-run argument');
$check(preg_match('/DemandWorkExecutionGeneratorService::generate\([^;]*,\s*true\s*\);/s', $method) === 1,
    'generator is always invoked with dry-run true');
$check(str_contains($method, "'applied' => false") && str_contains($method, "'read_only' => true"),
    'response keeps its shape and states the read-only result');
$check(str_contains($method, 'Demand inspection failed without changes'),
    'schema/unavailable error is clear and non-mutating');
$check(!str_contains($method, '!$apply'), 'no remaining negated apply argument in this endpoint');

// --- Generator: dry-run performs no DDL and no writes ---
$generator = (string)file_get_contents($root . '/apps/Manufacturing/Services/DemandWorkExecutionGeneratorService.php');
$generateStart = (int)strpos($generator, 'public static function generate(');
$generateEnd = (int)strpos($generator, 'public static function ensureSchema', $generateStart);
$generateBody = substr($generator, $generateStart, $generateEnd - $generateStart);
$check(substr_count($generateBody, 'self::ensureSchema()') === 1
    && preg_match('/if \(!\$dryRun\) \{\s*self::ensureSchema\(\);/s', $generateBody) === 1,
    'schema setup runs only for an applied run');

$guardBefore = static function (string $body, int $position): string {
    $dry = strrpos(substr($body, 0, $position), 'if ($dryRun)');
    $notDry = strrpos(substr($body, 0, $position), 'if (!$dryRun)');
    if ($dry === false && $notDry === false) {
        return 'none';
    }
    return ($dry !== false && ($notDry === false || $dry > $notDry)) ? 'dry' : 'not_dry';
};
foreach (['syncAssembly', 'syncQc', 'syncProcessing', 'syncDispatch'] as $syncMethod) {
    $start = (int)strpos($generator, 'private static function ' . $syncMethod . '(');
    $next = strpos($generator, 'private static function ', $start + 10);
    $body = substr($generator, $start, $next === false ? null : $next - $start);

    $insertGuards = [];
    $offset = 0;
    while (($pos = strpos($body, 'INSERT INTO', $offset)) !== false) {
        $insertGuards[] = $guardBefore($body, $pos);
        $offset = $pos + 1;
    }
    $updateGuards = [];
    $offset = 0;
    while (($pos = strpos($body, 'UPDATE ', $offset)) !== false) {
        $updateGuards[] = $guardBefore($body, $pos);
        $offset = $pos + 1;
    }
    $linkGuards = [];
    $offset = 0;
    while (($pos = strpos($body, 'upsertLink(', $offset)) !== false) {
        $linkGuards[] = $guardBefore($body, $pos);
        $offset = $pos + 1;
    }
    $check($insertGuards !== [] && array_unique($insertGuards) === ['dry'],
        $syncMethod . ': inserts are unreachable in dry-run');
    $check($updateGuards === [] || array_unique($updateGuards) === ['not_dry'],
        $syncMethod . ': updates run only in an applied run');
    $check($linkGuards !== [] && !in_array('none', $linkGuards, true),
        $syncMethod . ': every work-link upsert sits in a guarded branch');
}

echo sprintf("Demand generator GET read-only: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
