<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Catalog/bootstrap.php';

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$assert(function_exists('catalog_user_has_access'), 'bool predicate exists as the single Catalog admission policy');
$assert(catalog_user_has_access(['authority_role' => 'platform_admin'], 'view', 'products') === true, 'platform_admin passes view');
$assert(catalog_user_has_access(['authority_role' => 'platform_admin'], 'export', 'products') === true, 'platform_admin passes export');
$assert(catalog_user_has_access(['role' => 'admin'], 'view', 'products') === true, 'admin role slug passes view');
$assert(catalog_user_has_access(['authority_role' => 'tv_display'], 'view', 'products') === false, 'tv_display is jailed out (view denied)');
$assert(catalog_user_has_access(['authority_role' => 'tv_display'], 'export', 'products') === false, 'tv_display is jailed out (export denied)');
$assert(catalog_user_has_access(['role' => 'operator', 'authority_role' => 'app_user'], 'view', 'products') === false, 'unassigned plain user denied view without ACL/assignment evidence');
$assert(catalog_user_has_access(['role' => 'operator', 'authority_role' => 'app_user'], 'export', 'products') === false, 'unassigned plain user denied export');
$assert(catalog_user_has_access(null, 'view', 'products') === false, 'null user denied fail-closed');

echo "\nCatalog access predicate probe: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
