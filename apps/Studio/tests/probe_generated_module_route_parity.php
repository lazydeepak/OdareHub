<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-ARCH-STUDIO-GENERATED-ROUTES-01.
 *
 * Asserts that generated-module route registration now lives in Studio with
 * the same six registration signatures, while the Platform fragment keeps no
 * generated-module registration. Studio enablement gates loading, so a
 * disabled Studio registers nothing. Authorization markers from the moved
 * block are preserved. No database is contacted; dynamic route parity needs
 * the live generated definitions and remains deferred.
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

$studioRoutes = (string)file_get_contents($root . '/apps/Studio/routes.php');
$studioRegistration = (string)file_get_contents($root . '/apps/Studio/Routes/generated_module_routes.php');
$platformFragment = (string)file_get_contents($root . '/apps/Platform/Routes/10_generated_modules_runtime.php');

// --- Registration ownership ---
$check(str_contains($studioRoutes, "generated_module_routes.php")
    && str_contains($studioRoutes, 'StudioGeneratedModuleRoutes::register($router, $view)'),
    'Studio routes register the generated-module routes');
$check(substr_count($studioRoutes, 'generated_module_routes.php') === 1,
    'generated-module registration is required exactly once');
$check(!str_contains($platformFragment, 'generatedModuleDefinitions')
    && !str_contains($platformFragment, 'handleGeneratedModuleSubmission'),
    'Platform fragment keeps no generated-module registration');
$check(!str_contains($studioRegistration, '$platformStudioRuntimeEnabled'),
    'Studio registration needs no Platform enablement variable');

// --- Route method/path parity (source-level) ---
$signatures = [
    '$router->post($routePath,',
    '$router->get($runtimePath,',
    '$router->post($runtimePath,',
    "\$router->post('/apps/' . \$appKey . '/action',",
];
foreach ($signatures as $signature) {
    $check(substr_count($studioRegistration, $signature) === 1,
        'Studio keeps registration signature: ' . $signature);
}
$check(substr_count($studioRegistration, '$router->get($routePath,') === 2,
    'both generated GET route families are preserved');
$check(!str_contains($platformFragment, '$router->get($routePath,')
    && !str_contains($platformFragment, '$router->post($runtimePath,'),
    'Platform registers none of the generated routes');

// --- Authorization markers preserved ---
$check(substr_count($studioRegistration, 'AdminToolsAccessService::requireAdminToolsAccess()') === 4,
    'admin tools authorization calls are preserved');
$check(str_contains($studioRegistration, '$runtimeCanEdit = GuiStudioService::generatedRuntimeCanEdit($runtimeRole)')
    && str_contains($studioRegistration, '!$runtimeCanEdit'),
    'generated runtime edit authorization is preserved');

// --- Enablement ---
$check(str_contains($platformFragment, "if (\$platformStudioRuntimeEnabled && class_exists(GuiStudioService::class)) {"),
    'Platform enablement guard remains for its transitional /ops contributions');
$check(!str_contains($platformFragment, "require_once APP_ROOT . '/apps/Studio/Services/StudioRuntimeBindingService.php'"),
    'Platform no longer carries the migrated runtime binding dependency');

echo sprintf("Generated module route parity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
