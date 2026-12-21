<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-STUDIO-REPORT-LIBRARY-NAV-01.
 *
 * Asserts that Manufacturing navigation exposes a localized Report Library
 * entry through a Platform-owned /ops entry, that Manufacturing carries no
 * Studio path, and that the Platform entry redirects only while Studio is
 * enabled and otherwise returns an explicit unavailable response. Visibility
 * is not authorization: per-report authority remains in the runtime.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
if (!defined('APP_NAME')) {
    define('APP_NAME', 'OdareHub');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '0.5.0');
}
require_once $root . '/app/Core/AclPolicy.php';

use App\Core\AclPolicy;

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

$navigation = (string)file_get_contents($root . '/apps/Manufacturing/navigation.php');
$check(str_contains($navigation, "'source_key' => 'apps.manufacturing.report_library'")
    && str_contains($navigation, "'url' => '/ops/reports'")
    && str_contains($navigation, "'label_key' => 'nav.report_library'"),
    'Manufacturing navigation exposes the Report Library entry');
$check(str_contains($navigation, "'visible_if' => 'role_ops'")
    && str_contains($navigation, "'nav_visible' => true"),
    'the entry targets business users through the existing visibility contract');
$check(!str_contains($navigation, '/apps/studio'),
    'Manufacturing navigation carries no Studio path');

$check(AclPolicy::allowsVisibilityRule('role_ops', ['role' => 'app_user', 'authority_role' => 'app_user']) === true,
    'an ordinary business user satisfies the role_ops visibility rule');
$check(AclPolicy::allowsVisibilityRule('role_ops', ['role' => 'qc_leader', 'authority_role' => 'qc_leader']) === true,
    'a QC leader satisfies the role_ops visibility rule');
$check(AclPolicy::allowsVisibilityRule('role_ops', ['role' => 'anonymous', 'authority_role' => '']) === false,
    'an anonymous user does not satisfy the visibility rule');

$fragment = (string)file_get_contents($root . '/apps/Platform/Routes/10_generated_modules_runtime.php');
$entryStart = strpos($fragment, "\$router->get('/ops/reports'");
$entry = substr($fragment, (int)$entryStart, 260);
$check($entryStart !== false && str_contains($entry, "Auth::requireAppAccess('manufacturing'"),
    'the Platform entry keeps the Manufacturing app-access gate');
$check(str_contains($entry, "\$platformStudioEntry('/apps/studio/reports')"),
    'the Platform entry delegates to the conditional Studio entry helper');

$helperStart = strpos($fragment, '$platformStudioEntry = function');
$helperEnd = strpos($fragment, '$router->get(\'/ops/reports\'', (int)$helperStart);
$helper = substr($fragment, (int)$helperStart, (int)$helperEnd - (int)$helperStart);
$disabledPos = strpos($helper, 'if (!$platformStudioRuntimeEnabled)');
$redirectPos = strpos($helper, "header('Location: ' . \$studioPath");
$check($disabledPos !== false && $redirectPos !== false && $disabledPos < $redirectPos,
    'disabled Studio returns before any redirect');
$check(str_contains($helper, 'http_response_code(503)')
    && str_contains($helper, "t('ops.analytics.studio_unavailable')"),
    'disabled Studio yields an explicit localized unavailable response');
$check(!str_contains($helper, 'Apps\\Studio') && !str_contains($helper, 'GuiStudioService'),
    'the Platform entry references no Studio class');

foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $check(trim((string)($labels['nav.report_library'] ?? '')) !== '',
        $locale . ' defines the Report Library navigation label');
}

echo sprintf("Report library navigation: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
