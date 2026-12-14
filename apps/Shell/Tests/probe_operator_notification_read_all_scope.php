<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-SHELL-OPERATOR-TASK-01.
 *
 * Exercises the pure read-all query builder: recipient predicate grouping,
 * surface event filters, parameter order, default compatibility, and invalid
 * filter rejection. No database connection or SQL execution occurs.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/plugins/Base/Services/NotificationService.php';

use Plugins\Base\Services\NotificationService as Notifications;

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

$user = ['id' => 7, 'role' => 'app_user'];
$default = Notifications::buildMarkAllReadQuery($user);
$check(is_array($default), 'default query is built');
$check(str_contains($default['sql'], 'WHERE status = ? AND (recipient_role = ? OR recipient_user_id = ? OR user_id = ?)'),
    'default keeps the grouped recipient predicate');
$check(!str_contains($default['sql'], 'event_type'), 'default applies no event filter');
$check($default['params'] === ['read', 'new', 'app_user', 7, 7], 'default parameters are unchanged');
$check(str_contains($default['sql'], 'SET status = ?') && $default['params'][0] === 'read' && $default['params'][1] === 'new',
    'new-to-read status semantics are preserved');

$messages = Notifications::buildMarkAllReadQuery($user, Notifications::messageEventTypes());
$check(str_contains($messages['sql'], 'AND event_type IN (?,?)'), 'messages filter is an inclusion predicate');
$check($messages['params'] === ['read', 'new', 'app_user', 7, 7, 'admin_message', 'admin_guide'],
    'messages parameters follow the recipient predicate');
$check(Notifications::messageEventTypes() === ['admin_message', 'admin_guide'], 'message surface classification is canonical');

$alerts = Notifications::buildMarkAllReadQuery($user, Notifications::messageEventTypes(), true);
$check(str_contains($alerts['sql'], 'AND (event_type IS NULL OR event_type NOT IN (?,?))'),
    'notifications exclusion keeps NULL and legacy event types operational');
$check($alerts['params'] === ['read', 'new', 'app_user', 7, 7, 'admin_message', 'admin_guide'],
    'notifications parameters follow the recipient predicate');
$check(Notifications::buildMarkAllReadQuery($user, null, true) == $default, 'exclusion without types is the legacy default');

$check(Notifications::buildMarkAllReadQuery($user, []) === null, 'an empty explicit filter cannot become an unrestricted mutation');
$check(Notifications::buildMarkAllReadQuery($user, ['']) === null, 'blank event types are rejected');
$check(Notifications::buildMarkAllReadQuery($user, [123]) === null, 'non-string event types are rejected');
$check(Notifications::buildMarkAllReadQuery($user, ['admin_message', ['x']]) === null, 'mixed malformed filters are rejected');

$userOnly = Notifications::buildMarkAllReadQuery(['id' => 7]);
$check(str_contains($userOnly['sql'], 'AND (recipient_user_id = ? OR user_id = ?)') && $userOnly['params'] === ['read', 'new', 7, 7],
    'user-only recipients keep their predicate');
$roleOnly = Notifications::buildMarkAllReadQuery(['role' => 'app_user']);
$check(str_contains($roleOnly['sql'], 'AND recipient_role = ?') && $roleOnly['params'] === ['read', 'new', 'app_user'],
    'role-only recipients keep their predicate');
$check(Notifications::buildMarkAllReadQuery([]) === null, 'no recipient evidence builds no query');

// --- Consumer wiring ---
$shellRoutes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$baseRoutes = (string)file_get_contents($root . '/plugins/Base/routes.php');
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/OperatorSurfaceComposer.php');

$check(str_contains($shellRoutes, 'markAllRead($operatorRoute[\'user\'], NotificationService::messageEventTypes(), true)'),
    'the notifications surface excludes message events');
$check(substr_count($shellRoutes, 'markAllRead($operatorRoute[\'user\'], NotificationService::messageEventTypes())') === 1,
    'the messages surface includes only message events');
$check(substr_count($baseRoutes, 'markAllRead(Auth::user())') === 1, 'the Base administrative caller keeps its all-notifications behavior');
$check(str_contains($composer, 'NotificationService::EVENT_ADMIN_MESSAGE')
    && str_contains($composer, 'NotificationService::EVENT_ADMIN_GUIDE'),
    'the surface classification reuses the owner event constants');
$check(!str_contains($shellRoutes, 'UPDATE workflow_notifications') && !str_contains($shellRoutes, 'INSERT INTO workflow_notifications'),
    'Shell performs no direct notification-table writes');

echo sprintf("Notification read-all scope: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
