<?php
declare(strict_types=1);

namespace Apps\Shell\Services;

require_once __DIR__ . '/OperatorLayerWidgetService.php';

/**
 * Filters operator mobile-tray actions through existing URL confinement and
 * route-access evidence.
 *
 * Missing, invalid, or failing evidence denies presentation; it never falls
 * back to an unrestricted list. This filter authorizes presentation only; the
 * destination routes keep their own server-side authorization.
 */
final class OperatorActionTrayFilter
{
    /**
     * @param array<int,mixed> $actions
     * @param callable(string):bool|null $canAccessRoute
     * @return array<int,array<string,mixed>>
     */
    public static function filter(array $actions, string $username, ?callable $canAccessRoute): array
    {
        if (trim($username) === '' || !is_callable($canAccessRoute)) {
            return [];
        }

        $allowed = [];
        foreach ($actions as $action) {
            if (!is_array($action)) {
                continue;
            }
            $href = trim((string)($action['href'] ?? ''));
            if ($href === '' || $href === '#'
                || !OperatorLayerWidgetService::isSafeOperatorUrl($href, $username)
            ) {
                continue;
            }
            $path = (string)(parse_url($href, PHP_URL_PATH) ?? '');
            if ($path === '') {
                continue;
            }
            try {
                if ($canAccessRoute($path) !== true) {
                    continue;
                }
            } catch (\Throwable) {
                continue;
            }
            $action['href'] = $href;
            $allowed[] = $action;
        }

        return $allowed;
    }
}
