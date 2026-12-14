<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-SHELL-OPERATOR-NAV-01 mobile action tray integrity.
 *
 * Exercises the pure filter and the rendered tray with an empty assignment set
 * (the contribution registry returns before any database lookup). No database
 * connection, schema initialization, or mutation occurs.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Shell/Services/OperatorActionTrayFilter.php';
require_once $root . '/apps/Shell/Services/LayerWrapperComposer.php';
require_once $root . '/apps/Shell/Services/OperatorLayerWrapperComposer.php';

use Apps\Shell\Services\OperatorActionTrayFilter;
use Apps\Shell\Services\OperatorLayerWrapperComposer;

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

// --- Pure filter ---
$actions = [
    ['href' => '/u/alice/work-entry', 'label' => 'Work', 'icon' => 'work_entry'],
    ['href' => '/u/alice/work-entry?action=update', 'label' => 'Log', 'icon' => 'work_entry'],
    ['href' => '/u/alice/fulfillment?tab=dispatch', 'label' => 'Dispatch', 'icon' => 'dispatch'],
    ['href' => '/u/alice/processing', 'label' => 'Processing', 'icon' => 'processing'],
    ['href' => '#', 'label' => 'Dead'],
    ['href' => '', 'label' => 'Empty'],
    ['href' => '/u/bob/machines', 'label' => 'Cross user'],
    ['href' => 'https://evil.example/u/alice/machines', 'label' => 'External'],
    ['href' => '//evil.example/u/alice/machines', 'label' => 'Scheme relative'],
    ['href' => '/u/alice/%2e%2e/admin', 'label' => 'Traversal'],
    ['href' => '/apps/manufacturing', 'label' => 'Non operator'],
    'not-an-array',
];
$seenPaths = [];
$filtered = OperatorActionTrayFilter::filter(
    $actions,
    'alice',
    static function (string $path) use (&$seenPaths): bool {
        $seenPaths[] = $path;
        return in_array($path, ['/u/alice/work-entry', '/u/alice/fulfillment'], true);
    }
);
$check(array_column($filtered, 'label') === ['Work', 'Log', 'Dispatch'], 'authorized actions remain in their original order');
$check(array_column($filtered, 'icon') === ['work_entry', 'work_entry', 'dispatch'], 'labels and icons are preserved');
$check($seenPaths === ['/u/alice/work-entry', '/u/alice/work-entry', '/u/alice/fulfillment', '/u/alice/processing'],
    'route authorization receives the normalized path without query strings');
$check(OperatorActionTrayFilter::filter($actions, 'alice', null) === [], 'missing resolver evidence denies presentation');
$check(OperatorActionTrayFilter::filter($actions, '', static fn(string $p): bool => true) === [], 'missing username denies presentation');

$throwing = OperatorActionTrayFilter::filter(
    [['href' => '/u/alice/account'], ['href' => '/u/alice/work-entry']],
    'alice',
    static function (string $path): bool {
        if ($path === '/u/alice/account') {
            throw new RuntimeException('resolver failure');
        }
        return true;
    }
);
$check(count($throwing) === 1 && $throwing[0]['href'] === '/u/alice/work-entry', 'a failing resolver drops only the failing action');

$check(\Apps\Shell\Services\OperatorLayerWidgetService::isSafeOperatorUrl('/u/alice/work-entry?action=update', 'alice') === true,
    'the established work-entry action query passes URL safety');
$check(\Apps\Shell\Services\OperatorLayerWidgetService::isSafeOperatorUrl('/u/alice/work-entry?redirect=//evil', 'alice') === false,
    'unknown query parameters remain rejected');

// --- Rendered tray (empty assignment set: no database lookup) ---
$baseContext = [
    'username' => 'alice',
    'operator_username' => 'alice',
    'current_focus' => 'dashboard',
    'active_assigned_apps' => [],
];
$renderTray = static function (callable $resolver) use ($baseContext): string {
    $context = $baseContext;
    $context['operator_route_access_resolver'] = $resolver;
    return (new OperatorLayerWrapperComposer($context))->renderBottomNav();
};
$actionList = static function (string $html): string {
    return preg_match('/<div class="mobile-action-list">(.*?)<\/div>/s', $html, $match) === 1 ? $match[1] : '';
};

$partial = $renderTray(static fn(string $path): bool => $path === '/u/alice/work-entry');
$partialActions = $actionList($partial);
$check(str_contains($partial, 'id="mobileActionBtn"') && str_contains($partial, 'id="mobileActionPanel"'), 'the tray renders when an action is authorized');
$check(str_contains($partialActions, '/u/alice/work-entry?action=update'), 'the authorized work-entry action is rendered');
$check(!str_contains($partialActions, '/u/alice/account'), 'the unauthorized account action is absent from the tray');

$none = $renderTray(static fn(string $path): bool => false);
$check(!str_contains($none, 'id="mobileActionBtn"') && !str_contains($none, 'id="mobileActionPanel"') && !str_contains($none, 'id="actionPanelBackdrop"'),
    'nothing authorized renders no tray and no misleading button');
$check(str_contains($none, 'u-bottom-nav'), 'fixed bottom navigation remains rendered without the tray');

$accountOnly = $actionList($renderTray(static fn(string $path): bool => $path === '/u/alice/account'));
$check(str_contains($accountOnly, '/u/alice/account') && !str_contains($accountOnly, '/u/alice/work-entry'), 'the tray follows the resolver exactly');

$noResolver = (new OperatorLayerWrapperComposer($baseContext))->renderBottomNav();
$check(!str_contains($noResolver, 'id="mobileActionBtn"'), 'missing resolver evidence renders no tray');

// --- Composer source boundary ---
$composerSource = (string)file_get_contents($root . '/apps/Shell/Services/OperatorLayerWrapperComposer.php');
$check(str_contains($composerSource, 'OperatorActionTrayFilter::filter($prepareActions($resolveActions($currentFocus))'),
    'the focused action set is filtered before rendering');
$check(str_contains($composerSource, "if (\$quickActions === [])")
    && str_contains($composerSource, "OperatorActionTrayFilter::filter(\$prepareActions(\$resolveActions('default'))"),
    'the default fallback is independently filtered');
$check(!str_contains($composerSource, "\$action['href'] = str_replace('{user}', \$u, (string)(\$action['href'] ?? '#'));"),
    'the unfiltered href fallback is gone');

echo sprintf("Operator action tray integrity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
